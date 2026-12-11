<?php

namespace Tests\Unit;

use App\Helpers\DniHelper;
use PHPUnit\Framework\TestCase;

class DniHelperTest extends TestCase
{
    public function test_normaliza_documentos_con_guiones_puntos_y_espacios(): void
    {
        $this->assertSame('20358337164', DniHelper::normalizarDocumento('20-35833716-4'));
        $this->assertSame('20358337164', DniHelper::normalizarDocumento('20.35833716.4'));
        $this->assertSame('20358337164', DniHelper::normalizarDocumento(' 20 35833716 4 '));
        $this->assertSame('35833716', DniHelper::normalizarDocumento(35833716));
    }

    public function test_normalizar_documento_devuelve_null_para_valores_invalidos(): void
    {
        $this->assertNull(DniHelper::normalizarDocumento(null));
        $this->assertNull(DniHelper::normalizarDocumento(''));
        $this->assertNull(DniHelper::normalizarDocumento('abc'));
        $this->assertNull(DniHelper::normalizarDocumento('123abc'));
        $this->assertNull(DniHelper::normalizarDocumento([]));
    }

    public function test_dni_desde_documento_extrae_el_central_de_un_cuit(): void
    {
        $this->assertSame('35833716', DniHelper::dniDesdeDocumento('20358337164'));
        $this->assertSame('35833716', DniHelper::dniDesdeDocumento('27358337164'));
    }

    public function test_dni_desde_documento_completa_con_cero_un_dni_de_siete_digitos(): void
    {
        $this->assertSame('01234567', DniHelper::dniDesdeDocumento('1234567'));
        $this->assertSame('12345678', DniHelper::dniDesdeDocumento('12345678'));
    }

    public function test_dni_desde_documento_devuelve_null_para_largos_no_soportados(): void
    {
        $this->assertNull(DniHelper::dniDesdeDocumento('123'));
        $this->assertNull(DniHelper::dniDesdeDocumento('123456789'));
        $this->assertNull(DniHelper::dniDesdeDocumento('123456789012'));
    }
}
