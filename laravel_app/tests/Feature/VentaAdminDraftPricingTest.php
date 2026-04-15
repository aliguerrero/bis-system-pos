<?php

namespace Tests\Feature;

use App\Http\Controllers\Ventas\VentaAdminController;
use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Models\User;
use App\Support\PosEquipoRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VentaAdminDraftPricingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach ([
            'ventas_detalle',
            'ventas',
            'servicios',
            'productos',
            'tasas_cambio',
            'clientes',
            'pos_equipos',
            'sucursales',
            'user_roles',
            'roles',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 100)->unique();
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('last_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('nombre', 60)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('role_id');
            $table->dateTime('assigned_at')->nullable();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
        });

        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('rif', 40)->nullable();
            $table->string('razon_social', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 80)->nullable();
            $table->string('nombre', 180);
            $table->decimal('precio_base', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->unsignedBigInteger('impuesto_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('servicios', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 80)->nullable();
            $table->string('nombre', 180);
            $table->decimal('tarifa', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->unsignedBigInteger('impuesto_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->id();
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6);
            $table->date('fecha')->nullable();
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->string('estado', 20)->default('borrador');
            $table->string('documento_numero', 40)->nullable();
            $table->string('tipo_documento', 20)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->decimal('subtotal', 18, 2)->nullable();
            $table->decimal('subtotal_usd', 18, 2)->default(0);
            $table->decimal('iva', 18, 2)->nullable();
            $table->decimal('iva_usd', 18, 2)->default(0);
            $table->decimal('igtf', 18, 2)->nullable();
            $table->decimal('igtf_usd', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->timestamps();
        });

        Schema::create('ventas_detalle', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id');
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->unsignedBigInteger('servicio_id')->nullable();
            $table->string('sku', 80)->nullable();
            $table->string('descripcion', 180)->nullable();
            $table->decimal('cantidad', 18, 4)->default(0);
            $table->decimal('precio_unitario', 18, 4)->default(0);
            $table->decimal('precio_unitario_base', 18, 4)->default(0);
            $table->string('moneda_base', 10)->default('VES');
            $table->decimal('precio_unitario_usd', 18, 4)->default(0);
            $table->decimal('descuento', 18, 2)->default(0);
            $table->decimal('descuento_usd', 18, 2)->default(0);
            $table->unsignedBigInteger('impuesto_id')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->timestamps();
        });

        DB::table('roles')->insert([
            'id' => 1,
            'nombre' => 'admin',
            'descripcion' => 'Administrador',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'SUC-01',
            'nombre' => 'Sucursal principal',
        ]);

        DB::table('pos_equipos')->insert([
            'id' => 5,
            'sucursal_id' => 1,
            'codigo' => 'CAJA-05',
            'nombre' => 'Caja actual',
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('clientes')->insert([
            'id' => 1,
            'rif' => 'V12345678',
            'razon_social' => 'Cliente Demo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('productos')->insert([
            'id' => 1,
            'sku' => 'USD-001',
            'nombre' => 'Producto dolarizado',
            'precio_base' => 10.00,
            'moneda' => 'USD',
            'impuesto_id' => null,
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('productos')->insert([
            'id' => 2,
            'sku' => 'EUR-001',
            'nombre' => 'Producto en euros',
            'precio_base' => 10.00,
            'moneda' => 'EUR',
            'impuesto_id' => null,
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tasas_cambio')->insert([
            [
                'id' => 1,
                'moneda_origen' => 'USD',
                'moneda_destino' => 'VES',
                'valor' => 70.00,
                'fecha' => now()->subDay()->toDateString(),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
            [
                'id' => 2,
                'moneda_origen' => 'USD',
                'moneda_destino' => 'VES',
                'valor' => 80.00,
                'fecha' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'moneda_origen' => 'EUR',
                'moneda_destino' => 'VES',
                'valor' => 100.00,
                'fecha' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('ventas')->insert([
            'id' => 10,
            'sucursal_id' => 1,
            'cliente_id' => 1,
            'usuario_id' => 1,
            'equipo_id' => 5,
            'estado' => 'borrador',
            'documento_numero' => 'BORR-10',
            'tipo_documento' => 'ticket',
            'fecha' => now(),
            'subtotal' => 700.00,
            'subtotal_usd' => 10.00,
            'iva' => 0,
            'iva_usd' => 0,
            'igtf' => 0,
            'igtf_usd' => 0,
            'total' => 700.00,
            'total_usd' => 10.00,
            'moneda' => 'VES',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ventas_detalle')->insert([
            'id' => 100,
            'venta_id' => 10,
            'producto_id' => 1,
            'servicio_id' => null,
            'sku' => 'USD-001',
            'descripcion' => 'Producto dolarizado',
            'cantidad' => 1,
            'precio_unitario' => 700.00,
            'precio_unitario_base' => 10.00,
            'moneda_base' => 'USD',
            'precio_unitario_usd' => 10.00,
            'descuento' => 0,
            'descuento_usd' => 0,
            'impuesto_id' => null,
            'total' => 700.00,
            'total_usd' => 10.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ventas')->insert([
            'id' => 11,
            'sucursal_id' => 1,
            'cliente_id' => 1,
            'usuario_id' => 1,
            'equipo_id' => 5,
            'estado' => 'borrador',
            'documento_numero' => 'BORR-11',
            'tipo_documento' => 'ticket',
            'fecha' => now(),
            'subtotal' => 950.00,
            'subtotal_usd' => 12.00,
            'iva' => 0,
            'iva_usd' => 0,
            'igtf' => 0,
            'igtf_usd' => 0,
            'total' => 950.00,
            'total_usd' => 12.00,
            'moneda' => 'VES',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ventas_detalle')->insert([
            'id' => 101,
            'venta_id' => 11,
            'producto_id' => 2,
            'servicio_id' => null,
            'sku' => 'EUR-001',
            'descripcion' => 'Producto en euros',
            'cantidad' => 1,
            'precio_unitario' => 950.00,
            'precio_unitario_base' => 10.00,
            'moneda_base' => 'EUR',
            'precio_unitario_usd' => 12.00,
            'descuento' => 0,
            'descuento_usd' => 0,
            'impuesto_id' => null,
            'total' => 950.00,
            'total_usd' => 12.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withoutMiddleware(EnsureDeviceIsRegistered::class);

        $registry = $this->createStub(PosEquipoRegistry::class);
        $registry->method('resolve')->willReturn([
            'id' => 5,
            'codigo' => 'CAJA-05',
            'nombre' => 'Caja actual',
            'sucursal_id' => 1,
        ]);
        $this->app->instance(PosEquipoRegistry::class, $registry);
    }

    public function test_draft_list_and_detail_recalculate_today_totals_using_current_rate(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $controller = $this->app->make(VentaAdminController::class);

        $listResponse = $controller->draftList($this->makeRequest('GET', '/ventas/administracion/borradores/lista', [], $admin));
        $this->assertSame(200, $listResponse->getStatusCode());

        $listBody = json_decode((string) $listResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $draftRow = collect($listBody['rows'] ?? [])->firstWhere('id', 10);
        $this->assertEquals(80.0, $listBody['meta']['tasa_hoy_usd_ves'] ?? null);
        $this->assertIsArray($draftRow);
        $this->assertSame('800.00', $draftRow['total_hoy'] ?? null);
        $this->assertSame('10.00', $draftRow['total_hoy_usd'] ?? null);

        $showResponse = $controller->draftShow($this->makeRequest('GET', '/ventas/administracion/borradores/10', [], $admin), 10);
        $this->assertSame(200, $showResponse->getStatusCode());

        $showBody = json_decode((string) $showResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('800.00', $showBody['data']['subtotal_hoy'] ?? null);
        $this->assertSame('800.00', $showBody['data']['total_hoy'] ?? null);
        $this->assertSame('80.00', $showBody['data']['tasa_hoy_usd_ves'] ?? null);
        $this->assertSame('800.0000', $showBody['data']['items'][0]['precio_unitario_hoy'] ?? null);
        $this->assertSame('10.00', $showBody['data']['items'][0]['precio_unitario_hoy_usd'] ?? null);
        $this->assertSame('800.00', $showBody['data']['items'][0]['total_hoy'] ?? null);
    }

    public function test_draft_detail_keeps_stored_usd_when_cross_rate_changes(): void
    {
        $admin = $this->createUserWithRole('admin02', 'admin02@example.test', 'AdminSegura123', 1);
        $controller = $this->app->make(VentaAdminController::class);

        $showResponse = $controller->draftShow($this->makeRequest('GET', '/ventas/administracion/borradores/11', [], $admin), 11);
        $this->assertSame(200, $showResponse->getStatusCode());

        $showBody = json_decode((string) $showResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('1000.00', $showBody['data']['total_hoy'] ?? null);
        $this->assertSame('12.00', $showBody['data']['total_hoy_usd'] ?? null);
        $this->assertSame('1000.0000', $showBody['data']['items'][0]['precio_unitario_hoy'] ?? null);
        $this->assertSame('12.00', $showBody['data']['items'][0]['precio_unitario_hoy_usd'] ?? null);
        $this->assertSame('12.00', $showBody['data']['items'][0]['total_hoy_usd'] ?? null);
    }

    private function createUserWithRole(string $username, string $email, string $password, int $roleId): User
    {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make($password),
            'first_name' => ucfirst($username),
            'last_name' => 'Operativo',
            'sucursal_id' => 1,
            'status' => 'active',
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login' => null,
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'assigned_at' => now(),
        ]);

        /** @var User $user */
        $user = User::query()->findOrFail($userId);

        return $user;
    }

    private function makeRequest(string $method, string $uri, array $payload, User $user): Request
    {
        $request = Request::create($uri, strtoupper($method), $payload, [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $request->setUserResolver(static fn (): User => $user);

        return $request;
    }
}
