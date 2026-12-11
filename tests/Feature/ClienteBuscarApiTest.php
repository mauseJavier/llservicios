<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteBuscarApiTest extends TestCase
{
    use RefreshDatabase;

    private function crearEmpresa(string $nombre = 'Empresa Test', string $cuit = '20111111112'): Empresa
    {
        return Empresa::create([
            'nombre' => $nombre,
            'cuit' => $cuit,
            'correo' => strtolower(str_replace(' ', '', $nombre)).'@test.com',
        ]);
    }

    private function crearCliente(int $dni, array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'nombre' => 'Cliente '.$dni,
            'correo' => 'cliente'.$dni.'@test.com',
            'telefono' => '2990000000',
            'dni' => $dni,
            'domicilio' => 'Calle 1',
        ], $extra));
    }

    private function vincular(Empresa $empresa, Cliente $cliente): void
    {
        $empresa->clientes()->attach($cliente->id);
    }

    public function test_documento_inexistente_corto_no_devuelve_un_cliente_arbitrario(): void
    {
        $empresa = $this->crearEmpresa();
        $this->vincular($empresa, $this->crearCliente(35833716));

        $this->getJson('/api/cliente/buscar?dni=123&empresa_id='.$empresa->id)
            ->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Cliente no encontrado',
            ])
            ->assertJsonMissingPath('data');
    }

    public function test_documento_corto_con_coincidencia_exacta_devuelve_el_cliente(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(123);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=123&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_busca_por_dni_guardado_como_dni(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(35833716);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=35833716&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_busca_por_cuit_ingresado_contra_cliente_guardado_con_dni(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(35833716);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=20358337164&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_busca_por_dni_ingresado_contra_cliente_guardado_con_cuit(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(20358337164);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=35833716&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_busca_por_cuit_completo_guardado_como_cuit(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(20358337164);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=20358337164&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_acepta_documento_con_guiones_y_puntos(): void
    {
        $empresa = $this->crearEmpresa();
        $cliente = $this->crearCliente(35833716);
        $this->vincular($empresa, $cliente);

        $this->getJson('/api/cliente/buscar?dni=20-35833716-4&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);

        $this->getJson('/api/cliente/buscar?dni=20.35833716.4&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id);
    }

    public function test_un_cuit_no_confunde_otro_dni_con_su_prefijo(): void
    {
        $empresa = $this->crearEmpresa();

        $clienteCuit = $this->crearCliente(20358337164);
        $clienteDni = $this->crearCliente(20358337);
        $this->vincular($empresa, $clienteCuit);
        $this->vincular($empresa, $clienteDni);

        $this->getJson('/api/cliente/buscar?dni=20358337&empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $clienteDni->id);
    }

    public function test_cliente_de_otra_empresa_devuelve_403_sin_datos(): void
    {
        $empresa = $this->crearEmpresa();
        $otraEmpresa = $this->crearEmpresa('Otra Empresa', '20222222223');
        $this->vincular($empresa, $this->crearCliente(35833716));

        $this->getJson('/api/cliente/buscar?dni=35833716&empresa_id='.$otraEmpresa->id)
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'El cliente no está vinculado a la empresa especificada',
            ])
            ->assertJsonMissingPath('data');
    }

    public function test_sin_parametros_de_busqueda_devuelve_400(): void
    {
        $this->getJson('/api/cliente/buscar')
            ->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    public function test_guardar_cliente_sin_dni_crea_uno_nuevo_y_no_reutiliza_otro(): void
    {
        $empresa = $this->crearEmpresa();
        $this->vincular($empresa, $this->crearCliente(35833716));

        $this->postJson('/api/cliente/guardar', [
            'nombre' => 'Cliente Nuevo',
            'correo' => 'nuevo@test.com',
            'empresa_id' => $empresa->id,
        ])
            ->assertStatus(201)
            ->assertJsonPath('cliente_existente', false)
            ->assertJsonPath('data.cliente.nombre', 'Cliente Nuevo');

        $this->assertDatabaseCount('clientes', 2);
    }

    public function test_guardar_cliente_con_cuit_encuentra_cliente_guardado_con_dni(): void
    {
        $empresa = $this->crearEmpresa();
        $otraEmpresa = $this->crearEmpresa('Otra Empresa', '20222222223');
        $existente = $this->crearCliente(35833716);
        $this->vincular($empresa, $existente);

        $this->postJson('/api/cliente/guardar', [
            'nombre' => 'Cliente Existente',
            'dni' => '20-35833716-4',
            'empresa_id' => $otraEmpresa->id,
        ])
            ->assertOk()
            ->assertJsonPath('cliente_existente', true)
            ->assertJsonPath('data.cliente.id', $existente->id);

        $this->assertDatabaseHas('cliente_empresa', [
            'cliente_id' => $existente->id,
            'empresa_id' => $otraEmpresa->id,
        ]);
    }

    public function test_guardar_cliente_con_documento_invalido_devuelve_422(): void
    {
        $empresa = $this->crearEmpresa();

        $this->postJson('/api/cliente/guardar', [
            'nombre' => 'Cliente Inválido',
            'dni' => 'abc',
            'empresa_id' => $empresa->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
