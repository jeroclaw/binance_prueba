# Binance Live Dashboard

Aplicación Laravel 12 orientada a desarrolladores que necesitan monitorear en tiempo real el precio BTC/USDT y consultar el balance de una cuenta Binance mediante endpoints firmados. El panel está protegido por autenticación (Laravel Breeze) y combina un widget WebSocket con solicitudes REST servidas desde el backend.

## Características

- Dashboard autenticado (`/binance`) con componentes Blade y Tailwind.
- Precio en vivo BTC/USDT vía WebSocket oficial de Binance, con reconexión automática y feedback visual.
- Consulta de balances firmados desde la API REST de Binance, filtrando activos con saldo distinto de cero.
- Cadena de handlers que asegura configuración, sincroniza el reloj local con Binance y firma cada petición.
- Logs estructurados para errores y reintentos, incluida la gestión del error `-1021` (server time out of sync).
- Scripts de desarrollo para levantar servidor HTTP, colas, logs en vivo y Vite en paralelo.

## Arquitectura Destacada

- `app/Service/V1/BinanceService.php`: orquesta la cadena de handlers y devuelve balances normalizados.
- `app/Handlers/V1/EnsureConfigHandler.php`, `SyncTimeHandler.php`, `SignedGetHandler.php`, `GetDataBinanceHadler.php`: implementan el patrón *chain of responsibility* para validar credenciales, sincronizar tiempo, firmar requests y mapear respuestas.
- `resources/views/binance/dashboard.blade.php`: layout con el widget WebSocket y tabla de balances usando Tailwind + JavaScript vanilla.
- `routes/web.php`: define rutas protegidas por middleware `auth`.
- `config/services.php`: centraliza claves `BINANCE_API_KEY` y `BINANCE_API_SECRET`.

## Stack Tecnológico

- PHP 8.2+
- Laravel 12.x
- MySQL, PostgreSQL o SQLite (vía Eloquent)
- Vite 7, Tailwind CSS, Alpine.js
- Binance Connector PHP ^2.0 y cURL para llamadas firmadas
- Laravel Breeze, Laravel Queue y Laravel Pail para utilidades de desarrollo

## Requisitos Previos

- PHP 8.2 con extensiones `curl`, `openssl`, `mbstring`, `pdo` y `json`
- Composer 2.x
- Node.js 18+ y npm
- Motor de base de datos soportado por Laravel
- Claves API de Binance (live o testnet)

## Configuración de Entorno

Crea tu archivo `.env` y ajusta (además de las variables estándar de Laravel):

BINANCE_API_KEY=tu_clave
BINANCE_API_SECRET=tu_secreto
BINANCE_USE_TESTNET=false # true para testnet (usa https://testnet.binance.vision)

Si usas SQLite, recuerda crear `database/database.sqlite`. Para otros motores, ajusta los valores `DB_*`.

## Puesta en Marcha

1. `composer install`
2. Copia `.env.example` a `.env` y ajusta credenciales.
3. `php artisan key:generate`
4. `php artisan migrate`
5. `npm install`
6. `npm run dev` (desarrollo) o `npm run build` (producción)
7. `php artisan serve` para exponer la aplicación (o utiliza Valet/Homestead).
8. Registra un usuario (Breeze) y accede a `/binance`.

> Consejo: `composer setup` ejecuta instalación, migraciones, instalación de dependencias front y build en una sola pasada.

## Scripts Útiles

- `composer dev`: lanza servidor HTTP, listener de colas, Pail y Vite en paralelo (requiere `npx concurrently`).
- `composer test`: limpia cachés de configuración y corre la suite de tests.
- `npm run dev`: Vite en modo watch.
- `npm run build`: compilación optimizada para producción.

## Endpoints Expuestos

| Método | Ruta              | Descripción                                 | Middleware |
|--------|-------------------|---------------------------------------------|------------|
| GET    | `/binance`        | Renderiza dashboard con widget WebSocket    | `auth`     |
| GET    | `/binance/balance`| Devuelve balances firmados (JSON)           | `auth`     |

El endpoint de balance es consumido vía `fetch` desde el dashboard y responde con `{ ok, balances[] }` o `{ ok: false, error }`.


## Notas

- El handler de sincronización de tiempo fuerza resync automático si Binance devuelve error `-1021`, minimizando drift entre servidor y API.
- Puedes ampliar la cadena agregando nuevos handlers (por ejemplo, caching) sin tocar `BinanceService`.
- Ajusta `BINANCE_USE_TESTNET` para alternar entre entorno de pruebas y producción.
- El proyecto hereda licencia MIT del esqueleto Laravel.

## Licencia

MIT. Consulta `LICENSE` o la licencia definida por Laravel para más detalles.
