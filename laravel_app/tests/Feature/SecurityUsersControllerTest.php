<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityUsersControllerTest extends TestCase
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
            'registros_eliminados',
            'audit_log',
            'login_throttle',
            'sessions',
            'ventas',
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

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity');
        });

        Schema::create('login_throttle', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->boolean('success')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table): void {
            $table->id();
            $table->string('tabla', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('accion', 40)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->longText('datos_anteriores')->nullable();
            $table->longText('datos_nuevos')->nullable();
            $table->longText('payload_json')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('registros_eliminados', function (Blueprint $table): void {
            $table->id();
            $table->string('modulo', 120)->nullable();
            $table->string('tabla', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('registro_clave', 120)->nullable();
            $table->string('titulo', 180)->nullable();
            $table->string('accion', 40)->nullable();
            $table->string('importancia', 30)->nullable();
            $table->text('motivo')->nullable();
            $table->longText('datos_json')->nullable();
            $table->longText('relaciones_json')->nullable();
            $table->unsignedBigInteger('eliminado_por_user_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('eliminado_en')->nullable();
            $table->timestamps();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'descripcion' => 'Administrador', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'supervisor', 'descripcion' => 'Supervisor', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'cajero', 'descripcion' => 'Caja', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_index_renders_security_users_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.usuarios.index'));

        $response->assertOk();
        $response->assertViewIs('seguridad.usuarios.index');
        $response->assertSee('seguridad-usuarios-app', false);
        $response->assertDontSee('page-hero', false);
    }

    public function test_list_filters_by_search_status_role_and_branch(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $this->createUserWithRole('ana.seg', 'ana@example.test', 2, 'active', 1, 'Ana', 'Seguridad');
        $this->createUserWithRole('bea.caja', 'bea@example.test', 3, 'inactive', 2, 'Bea', 'Caja');

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.usuarios.list', [
            'q' => 'ana',
            'status' => 'active',
            'role_id' => 2,
            'sucursal_id' => 1,
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.active', 2)
            ->assertJsonPath('rows.0.username', 'ana.seg')
            ->assertJsonPath('rows.0.roles.0.id', 2)
            ->assertJsonPath('rows.0.sucursal_id', 1);
    }

    public function test_store_creates_user_with_password_hash_roles_and_branch(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $response = $this->actingAs($admin)->postJson($this->uri('seguridad.usuarios.store'), [
            'username' => 'nuevo.user',
            'email' => 'nuevo@example.test',
            'first_name' => 'Nuevo',
            'last_name' => 'Usuario',
            'sucursal_id' => 2,
            'status' => 'active',
            'roles' => [2, 3],
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ]);

        $response->assertCreated()->assertJsonPath('ok', true);

        $user = DB::table('users')->where('username', 'nuevo.user')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('ClaveSegura123', $user->password_hash));
        $this->assertSame(2, (int) $user->sucursal_id);
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'role_id' => 2]);
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'role_id' => 3]);
    }

    public function test_update_changes_identity_roles_status_and_optional_password(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('target01', 'target01@example.test', 2, 'active', 1);

        $response = $this->actingAs($admin)->putJson($this->uri('seguridad.usuarios.update', ['usuario' => $target->id]), [
            'username' => 'target.editado',
            'email' => 'target.editado@example.test',
            'first_name' => 'Target',
            'last_name' => 'Editado',
            'sucursal_id' => 2,
            'status' => 'inactive',
            'roles' => [3],
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ]);

        $response->assertOk()->assertJsonPath('ok', true);

        $user = DB::table('users')->where('id', $target->id)->first();
        $this->assertSame('target.editado', $user->username);
        $this->assertSame('inactive', $user->status);
        $this->assertSame(2, (int) $user->sucursal_id);
        $this->assertTrue(Hash::check('NuevaClave123', $user->password_hash));
        $this->assertDatabaseMissing('user_roles', ['user_id' => $target->id, 'role_id' => 2]);
        $this->assertDatabaseHas('user_roles', ['user_id' => $target->id, 'role_id' => 3]);
    }

    public function test_destroy_requires_confirmation_word(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('target01', 'target01@example.test', 2);

        $response = $this->actingAs($admin)->deleteJson($this->uri('seguridad.usuarios.destroy', ['usuario' => $target->id]), [
            'confirmation' => 'confirmar',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'username' => 'target01']);
    }

    public function test_destroy_blocks_users_with_critical_relations_and_allows_deactivation(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('seller01', 'seller01@example.test', 2);
        DB::table('ventas')->insert(['usuario_id' => $target->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->insertSession('sess-target', $target->id);

        $response = $this->actingAs($admin)->deleteJson($this->uri('seguridad.usuarios.destroy', ['usuario' => $target->id]), [
            'confirmation' => 'CONFIRMAR',
        ]);

        $response
            ->assertStatus(409)
            ->assertJsonPath('can_deactivate', true)
            ->assertJsonPath('relations.0.table', 'ventas');

        $deactivate = $this->actingAs($admin)->postJson($this->uri('seguridad.usuarios.deactivate', ['usuario' => $target->id]));

        $deactivate->assertOk()->assertJsonPath('ok', true);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'inactive']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-target']);
    }

    public function test_cannot_disable_current_user_or_last_active_admin(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $this->actingAs($admin)
            ->deleteJson($this->uri('seguridad.usuarios.destroy', ['usuario' => $admin->id]), ['confirmation' => 'CONFIRMAR'])
            ->assertStatus(409);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.deactivate', ['usuario' => $admin->id]))
            ->assertStatus(409);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.lock', ['usuario' => $admin->id]))
            ->assertStatus(409);

        $supervisor = $this->createUserWithRole('super01', 'super01@example.test', 2);

        $this->actingAs($supervisor)
            ->postJson($this->uri('seguridad.usuarios.deactivate', ['usuario' => $admin->id]))
            ->assertStatus(409)
            ->assertJsonPath('message', 'No se puede dejar el sistema sin un administrador activo.');
    }

    public function test_state_actions_update_status_sessions_and_unlock_attempts(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('operador01', 'operador01@example.test', 2);
        DB::table('users')->where('id', $target->id)->update(['failed_attempts' => 4]);
        $this->insertSession('sess-deactivate', $target->id);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.deactivate', ['usuario' => $target->id]))
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'inactive']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-deactivate']);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.activate', ['usuario' => $target->id]))
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => 'active', 'failed_attempts' => 0]);

        DB::table('users')->where('id', $target->id)->update(['failed_attempts' => 2]);
        $this->insertSession('sess-lock', $target->id);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.lock', ['usuario' => $target->id]))
            ->assertOk();

        $locked = DB::table('users')->where('id', $target->id)->first();
        $this->assertSame('locked', $locked->status);
        $this->assertNotNull($locked->locked_until);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-lock']);

        $this->actingAs($admin)
            ->postJson($this->uri('seguridad.usuarios.unlock', ['usuario' => $target->id]))
            ->assertOk();

        $unlocked = DB::table('users')->where('id', $target->id)->first();
        $this->assertSame('active', $unlocked->status);
        $this->assertSame(0, (int) $unlocked->failed_attempts);
        $this->assertNull($unlocked->locked_until);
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

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'SecurityUsersTest',
            'payload' => '',
            'last_activity' => time(),
        ]);
    }

    private function uri(string $name, array $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
