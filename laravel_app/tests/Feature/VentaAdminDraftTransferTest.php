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

class VentaAdminDraftTransferTest extends TestCase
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

        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('sucursales');
        Schema::dropIfExists('pos_equipos');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('ventas');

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
            $table->decimal('iva', 18, 2)->nullable();
            $table->decimal('igtf', 18, 2)->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->timestamps();
        });

        DB::table('roles')->insert([
            [
                'id' => 1,
                'nombre' => 'admin',
                'descripcion' => 'Administrador',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'nombre' => 'cajero',
                'descripcion' => 'Caja',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'SUC-01',
            'nombre' => 'Sucursal principal',
        ]);

        DB::table('pos_equipos')->insert([
            [
                'id' => 5,
                'sucursal_id' => 1,
                'codigo' => 'CAJA-05',
                'nombre' => 'Caja actual',
                'activo' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'sucursal_id' => 1,
                'codigo' => 'CAJA-06',
                'nombre' => 'Caja auxiliar',
                'activo' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('clientes')->insert([
            'id' => 1,
            'rif' => 'V12345678',
            'razon_social' => 'Cliente Demo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ventas')->insert([
            'id' => 10,
            'sucursal_id' => 1,
            'cliente_id' => 1,
            'usuario_id' => 1,
            'equipo_id' => 6,
            'estado' => 'borrador',
            'documento_numero' => 'BORR-10',
            'tipo_documento' => 'ticket',
            'fecha' => now(),
            'subtotal' => 250.00,
            'iva' => 0,
            'igtf' => 0,
            'total' => 250.00,
            'moneda' => 'VES',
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

    public function test_draft_list_includes_current_equipo_as_transfer_target_and_transfer_accepts_it(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $controller = $this->app->make(VentaAdminController::class);

        $listResponse = $controller->draftList($this->makeRequest('GET', '/ventas/administracion/borradores/lista', [], $admin));
        $this->assertSame(200, $listResponse->getStatusCode());

        $listBody = json_decode((string) $listResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $targets = is_array($listBody['meta']['transfer_targets'] ?? null) ? $listBody['meta']['transfer_targets'] : [];
        $targetIds = array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $targets);

        $this->assertContains(5, $targetIds);
        $this->assertContains(6, $targetIds);

        $transferResponse = $controller->transferDraft(
            $this->makeRequest('POST', '/ventas/administracion/borradores/10/transferir', [
                'destino_equipo_id' => 5,
            ], $admin),
            10
        );

        $this->assertSame(200, $transferResponse->getStatusCode());
        $transferBody = json_decode((string) $transferResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertTrue((bool) ($transferBody['ok'] ?? false));
        $this->assertSame(5, $transferBody['data']['destino_equipo_id'] ?? null);
        $this->assertDatabaseHas('ventas', [
            'id' => 10,
            'equipo_id' => 5,
            'estado' => 'borrador',
        ]);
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
