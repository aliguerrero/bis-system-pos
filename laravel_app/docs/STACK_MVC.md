# Nuevo esquema MVC (Laravel + React)

## Estructura principal
- `app/Models`: modelos Eloquent (ejemplo: `User.php`).
- `app/Http/Controllers`: controladores HTTP.
- `app/Http/Requests`: validaciones de entrada (server-side).
- `app/Http/Middleware`: seguridad transversal (headers, etc.).
- `routes/web.php`: rutas web del sistema.
- `resources/views`: vistas Blade.
- `resources/js`: componentes y scripts React.
- `database/migrations`: estructura y cambios de BD.
- `database/seeders`: carga inicial (ejemplo: admin).

## Flujo de login implementado
- `GET /login` muestra vista de acceso.
- `POST /login` valida, aplica rate limit y bloqueo temporal.
- `POST /logout` invalida sesion y rota token CSRF.
- `GET /` requiere `auth` y muestra dashboard.

## Seguridad aplicada
- Validacion estricta en backend (`LoginRequest`).
- Credenciales hasheadas (`Hash::make`).
- Control de intentos y bloqueo temporal por usuario.
- Regeneracion de sesion al autenticar.
- Middleware global con headers de seguridad.
- Cookies de sesion `HttpOnly`, `SameSite`, y cifrado de sesion habilitado.

## Comandos de arranque
```bash
# Dependencias PHP (ya instaladas en esta migracion)
php ../tools/composer.phar install --no-dev --optimize-autoloader

# Dependencias frontend
../tools/node/npm.cmd install
../tools/node/npm.cmd run build

# Clave de aplicacion
php artisan key:generate

# Migraciones + admin inicial
php artisan migrate:fresh --seed

# Ejecutar servidor local
php artisan serve
```

## Credenciales iniciales (seed)
- Usuario: `admin@app.local`
- Contrasena: `ChangeMe123!`

> Cambia la contrasena inmediatamente via `.env` (`ADMIN_PASSWORD`) y vuelve a ejecutar `php artisan db:seed`.
