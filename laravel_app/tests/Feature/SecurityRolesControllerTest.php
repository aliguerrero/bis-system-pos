<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityRolesControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'session.driver' => 'array',
            'app.url' => 'http://localhost',
        ]);
        URL::forceRootUrl('http://localhost');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach ([
            'audit_log',
            'user_roles',
            'roles',
            'sucursales',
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

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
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

        Schema::create('audit_log', function (Blueprint $table): void {
            $table->id();
            $table->string('tabla', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('accion', 40)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'descripcion' => 'Administrador general', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'supervisor', 'descripcion' => 'Supervisor operativo', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'cajero', 'descripcion' => 'Caja principal', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'nombre' => 'delivery', 'descripcion' => 'Despacho en ruta', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_index_renders_security_roles_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.roles.index'));

        $response->assertOk();
        $response->assertViewIs('seguridad.roles.index');
        $response->assertSee('seguridad-roles-app', false);
        $response->assertDontSee('page-hero', false);
    }

    public function test_list_filters_by_search_and_returns_summary(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $this->createUserWithRole('super01', 'super01@example.test', 2, 'active', 1, 'Super', 'Uno');
        $this->createUserWithRole('caja01', 'caja01@example.test', 3, 'active', 2, 'Caja', 'Principal');

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.roles.list', [
            'q' => 'caja',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.in_use', 1)
            ->assertJsonPath('summary.idle', 0)
            ->assertJsonPath('summary.users', 1)
            ->assertJsonPath('rows.0.role_code', 'cajero')
            ->assertJsonPath('rows.0.users_count', 1)
            ->assertJsonPath('rows.0.branches_count', 1);
    }

    public function test_show_returns_role_detail_with_users_scope_and_audit(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $this->createUserWithRole('super01', 'super01@example.test', 2, 'active', 2, 'Super', 'Uno');

        DB::table('audit_log')->insert([
            'tabla' => 'roles',
            'registro_id' => 2,
            'accion' => 'update',
            'usuario_id' => $admin->id,
            'ip' => '172.16.0.25',
            'detalles' => 'Actualizacion del alcance del rol.',
            'created_at' => '2026-04-20 12:00:00',
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.roles.show', ['rol' => 2]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.id', 2)
            ->assertJsonPath('data.role_code', 'supervisor')
            ->assertJsonPath('data.users.0.username', 'super01')
            ->assertJsonPath('data.scope.summary', 'Acceso administrativo operativo')
            ->assertJsonPath('data.audit.0.accion', 'update');
    }

    public function test_export_streams_csv_for_filtered_roles(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $this->createUserWithRole('delivery01', 'delivery01@example.test', 4, 'active', 2, 'Delivery', 'Uno');

        $response = $this->actingAs($admin)->get($this->uri('seguridad.roles.export', [
            'q' => 'delivery',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('delivery', $content);
        $this->assertStringContainsString('Despacho en ruta', $content);
        $this->assertStringContainsString('En uso', $content);
    }

    private function createUserWithRole(
        string $username,
        string $email,
        int $roleId,
        string $status = 'active',
        int $branchId = 1,
        string $firstName = 'Usuario',
        string $lastName = 'Prueba'
    ): User {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make('ClaveBase123'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'sucursal_id' => $branchId,
            'status' => $status,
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

        return User::query()->findOrFail($userId);
    }

    private function uri(string $name, array $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
