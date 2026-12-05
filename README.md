# sms-reservas — Mesas y Reservas (Restaurante XYZ)

Puerto: `http://127.0.0.1:8002` — Base propia: `db_restaurante_reservas` + lectura `db_restaurante_auth`.

Stack: PHP 8+ • Slim 4 • Eloquent • Composer • phpdotenv.

## Instalación

```bat
cd sms-reservas
composer install --no-interaction
composer dump-autoload
```

> Si `composer` no está en el PATH, usa `C:\xampp\php\composer.bat`.

Importar `database/schema.sql` en phpMyAdmin (crea `db_restaurante_reservas` con `mesas`, `reservas` y semillas MESA-1..4 + 1 reserva).

## Variables .env

```
DB_DATABASE=db_restaurante_reservas
AUTH_DB_DATABASE=db_restaurante_auth
```

`vendor/`, `composer.lock` y `.env` están en `.gitignore`.

## Encendido

```bat
php -S 127.0.0.1:8002 -t public
```

> Si `php` no está en el PATH, usa `C:\xampp\php\php.exe`.

Todas las rutas exigen `Authorization: Bearer <token>` (token de `sms-auth :8001`).

## Endpoints Mesas

- `GET /mesas?estado=disponible|reservada|ocupada|fuera_servicio&capacidad_min=4` (ambos roles)
- `GET /mesas/{id}` (ambos roles)
- `POST /mesas` solo admin `201/400/403/409` — `{"numero":"MESA-5","capacidad":4,"estado":"disponible"}`
- `PUT /mesas/{id}` solo admin — edita numero/capacidad/estado
- `PATCH /mesas/{id}/estado` ambos roles, pero `fuera_servicio` solo admin (`403` desde el servicio)

Validaciones: `numero` único (`409`), `capacidad > 0` (`400`).

## Endpoints Reservas

- `GET /reservas?fecha=YYYY-MM-DD&cliente=Carlos&estado=pendiente|confirmada|cancelada|finalizada&mesa_id=2` (ambos roles, con `mesa` incluida)
- `GET /reservas/{id}` (ambos roles, con `mesa`)
- `POST /reservas` `201/400/404/409` — `{"nombre_cliente":"Laura","telefono_cliente":"3105551234","cantidad_personas":4,"fecha":"2026-12-10","hora":"19:30","mesa_id":2,"observaciones":"..."}` (hora `HH:MM` o `HH:MM:SS`)
- `PUT /reservas/{id}` — edita fecha/hora/mesa/cantidad/observaciones; bloquea `cancelada/finalizada` (`409`)
- `PATCH /reservas/{id}/estado` — `{"estado":"confirmada"}` (permite históricos)
- `PATCH /reservas/{id}/cancelar` — pasa a `cancelada`; `409` si ya cerró

Validaciones crear/editar: no pasado vs `America/Bogota` (`400`), mesa existe (`404`), no `fuera_servicio` (`409`), `cantidad <= capacidad` (`400`), no doble misma mesa+fecha+hora en `pendiente/confirmada` (`409`).

## Estructura

```
sms-reservas/
├── composer.json, .env.example, database/schema.sql
├── public/index.php (LIFO)
└── app/
    ├── Config/database.php (default + auth) + cors.php
    ├── Routes/api.php (RoleMiddleware solo en POST/PUT mesas)
    ├── Middleware/AuthMiddleware.php (conexion auth) + RoleMiddleware.php (403)
    ├── Contracts/MesaServiceInterface + ReservaServiceInterface
    ├── Controllers/MesaController + ReservaController
    ├── Services/MesaService + ReservaService
    ├── Models/Mesa + Reserva (belongsTo)
    └── Support/JsonResponse + ErrorHandler
```
