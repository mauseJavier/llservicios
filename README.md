# LL Servicios

Sistema de gestión de servicios, clientes y facturación (Laravel 13 / PHP 8.4).

## Ramas

> **La rama de producción es `devmause`.**
> Todo cambio que deba ir a producción se integra en `devmause` y se despliega desde ahí.
> `master` quedó como rama legacy (Laravel 10): **no se despliega**.

| Rama | Rol | Estado |
| --- | --- | --- |
| **`devmause`** | **Producción** | Rama activa. Laravel 13, PHP 8.4. |
| `feat/clientes-menu` | Feature | Misma punta que `devmause` (mismo commit). |
| `feature/upgrade-laravel` | Histórica | Ancestro de `devmause` (actualización Laravel 10 → 13). |
| `master` | Legacy | Laravel 10, 25 commits atrás. Solo referencia. |

## Desarrollo local

```bash
# Requiere el .env (no versionado) y la red externa redPrincipal
docker compose -f docker-compose.dev.yml up -d --build
```

- App: http://localhost:1234
- El compose de desarrollo monta el código (`app`, `routes`, `config`, `resources`, `public`, `database`) y `.env` como bind mount de solo lectura.
- Base de datos: servicio externo `mariadb` en la red `redPrincipal` (administrado por el proyecto de `llfactura`).

## Despliegue (producción)

```bash
git checkout devmause
git pull origin devmause
docker compose -f docker-compose.yml up -d --build
```

El compose de producción usa `env_file: .env`, `MIGRATE=true` y la imagen `llservicios-v2:prod`.

## Checks

```bash
scripts/test.sh      # suite + Pint + route:list + config/route cache
scripts/smoke.sh     # smoke HTTP contra el contenedor de desarrollo
```

CI (`.github/workflows/tests.yml`) corre en `devmause`, `master` y `feature/upgrade-laravel`.
