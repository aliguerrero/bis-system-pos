<?php

namespace Tests\Feature;

use App\Support\PosEquipoRegistry;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class RoleBasedLoginRedirectTest extends TestCase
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
                'nombre' => 'supervisor',
                'descripcion' => 'Supervisor',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'nombre' => 'cajero',
                'descripcion' => 'Caja',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'nombre' => 'delivery',
                'descripcion' => 'Delivery',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_cashier_login_redirects_directly_to_pos_when_device_is_registered(): void
    {
        $this->createUserWithRole(
            username: 'cajero01',
            email: 'cajero01@example.test',
            password: 'CajaSegura123',
            roleId: 3
        );

        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('extractToken')
            ->willReturn('token-pos-abcdefghijklmnopqrstuvwxyz');
        $registry
            ->expects($this->once())
            ->method('resolve')
            ->willReturn([
                'id' => 10,
                'activo' => true,
                'codigo' => 'CAJA-01',
                'nombre' => 'Caja principal',
            ]);

        $this->app->instance(PosEquipoRegistry::class, $registry);

        $kernel = $this->app->make(Kernel::class);
        $request = Request::create('/login', 'POST', [
            'login' => 'cajero01',
            'password' => 'CajaSegura123',
        ], [], [], [
            'HTTP_HOST' => 'localhost',
        ]);

        $response = $kernel->handle($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('ventas.panel.index'), $response->headers->get('Location'));

        $kernel->terminate($request, $response);
    }

    public function test_cashier_login_with_blocked_device_redirects_to_pos_lock_instead_of_registration(): void
    {
        $this->createUserWithRole(
            username: 'cajero02',
            email: 'cajero02@example.test',
            password: 'CajaSegura123',
            roleId: 3
        );

        $token = 'token-pos-blocked-abcdefghijklmnopqrstuvwxyz';
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('extractToken')
            ->willReturn($token);
        $registry
            ->expects($this->once())
            ->method('resolve')
            ->willReturn(null);
        $registry
            ->expects($this->once())
            ->method('resolveAccessDirective')
            ->willReturn([
                'status' => 'blocked',
                'title' => 'Equipo bloqueado',
                'message' => 'El acceso de este equipo fue bloqueado desde monitoreo de seguridad.',
                'countdown' => 10,
            ]);

        $this->app->instance(PosEquipoRegistry::class, $registry);

        $kernel = $this->app->make(Kernel::class);
        $request = Request::create('/login', 'POST', [
            'login' => 'cajero02',
            'password' => 'CajaSegura123',
        ], [
            'pos_equipo_token' => $token,
        ], [], [
            'HTTP_HOST' => 'localhost',
        ]);

        $response = $kernel->handle($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('ventas.panel.index'), $response->headers->get('Location'));
        $this->assertNotSame(route('device.register'), $response->headers->get('Location'));

        $kernel->terminate($request, $response);
    }

    public function test_delivery_login_redirects_to_delivery_panel_without_pos_device_requirement(): void
    {
        $this->createUserWithRole(
            username: 'delivery01',
            email: 'delivery01@example.test',
            password: 'DeliverySegura123',
            roleId: 4
        );

        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry->expects($this->never())->method('extractToken');
        $registry->expects($this->never())->method('resolve');
        $this->app->instance(PosEquipoRegistry::class, $registry);

        $kernel = $this->app->make(Kernel::class);
        $request = Request::create('/login', 'POST', [
            'login' => 'delivery01',
            'password' => 'DeliverySegura123',
        ], [], [], [
            'HTTP_HOST' => 'localhost',
        ]);

        $response = $kernel->handle($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('tienda.delivery.index'), $response->headers->get('Location'));

        $kernel->terminate($request, $response);
    }

    private function createUserWithRole(string $username, string $email, string $password, int $roleId): void
    {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make($password),
            'first_name' => ucfirst($username),
            'last_name' => 'Operativo',
            'sucursal_id' => 3,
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
    }
}
