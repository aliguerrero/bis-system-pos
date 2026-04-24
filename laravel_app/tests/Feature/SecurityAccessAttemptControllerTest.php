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

class SecurityAccessAttemptControllerTest extends TestCase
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
            'login_throttle',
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
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('role_id');
            $table->dateTime('assigned_at')->nullable();
            $table->primary(['user_id', 'role_id']);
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
            $table->string('ip', 45)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'supervisor', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_index_renders_security_attempts_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.throttle.index'));

        $response->assertOk();
        $response->assertViewIs('seguridad.intentos-acceso.index');
        $response->assertSee('seguridad-intentos-app', false);
        $response->assertDontSee('page-hero', false);
    }

    public function test_list_filters_by_search_result_status_and_branch(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $locked = $this->createUserWithRole('alpha.lock', 'alpha@example.test', 2, 'locked', 2, 'Alpha', 'Lock');
        $this->createUserWithRole('beta.ok', 'beta@example.test', 2, 'active', 1, 'Beta', 'Ok');

        DB::table('users')->where('id', $locked->id)->update([
            'failed_attempts' => 5,
            'locked_until' => '2026-04-20 10:30:00',
        ]);

        DB::table('login_throttle')->insert([
            [
                'user_id' => $locked->id,
                'success' => 0,
                'ip' => '192.168.1.55',
                'user_agent' => 'Chrome Locked',
                'created_at' => '2026-04-20 09:00:00',
                'updated_at' => '2026-04-20 09:00:00',
            ],
            [
                'user_id' => 2,
                'success' => 1,
                'ip' => '192.168.1.80',
                'user_agent' => 'Chrome Success',
                'created_at' => '2026-04-19 09:00:00',
                'updated_at' => '2026-04-19 09:00:00',
            ],
            [
                'user_id' => null,
                'success' => null,
                'ip' => '10.10.0.3',
                'user_agent' => 'Unknown Device',
                'created_at' => '2026-04-18 09:00:00',
                'updated_at' => '2026-04-18 09:00:00',
            ],
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.throttle.list', [
            'q' => '192.168.1.55',
            'result' => 'failed',
            'user_status' => 'locked',
            'sucursal_id' => 2,
            'period' => '30d',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.failed', 1)
            ->assertJsonPath('summary.success', 0)
            ->assertJsonPath('rows.0.username', 'alpha.lock')
            ->assertJsonPath('rows.0.user_status', 'locked')
            ->assertJsonPath('rows.0.ip', '192.168.1.55')
            ->assertJsonPath('rows.0.branch_label', 'SD - Secundaria');
    }

    public function test_show_returns_attempt_detail_with_related_activity(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('target01', 'target01@example.test', 2, 'locked', 1, 'Target', 'Uno');
        $other = $this->createUserWithRole('other01', 'other01@example.test', 2, 'active', 1, 'Other', 'User');

        DB::table('users')->where('id', $target->id)->update([
            'failed_attempts' => 4,
            'locked_until' => '2026-04-20 11:00:00',
        ]);

        DB::table('login_throttle')->insert([
            [
                'id' => 1,
                'user_id' => $target->id,
                'success' => 0,
                'ip' => '172.16.0.9',
                'user_agent' => 'Primary Attempt',
                'created_at' => '2026-04-20 08:00:00',
                'updated_at' => '2026-04-20 08:00:00',
            ],
            [
                'id' => 2,
                'user_id' => $target->id,
                'success' => 0,
                'ip' => '172.16.0.10',
                'user_agent' => 'Same User Attempt',
                'created_at' => '2026-04-20 07:30:00',
                'updated_at' => '2026-04-20 07:30:00',
            ],
            [
                'id' => 3,
                'user_id' => $other->id,
                'success' => 1,
                'ip' => '172.16.0.9',
                'user_agent' => 'Same IP Attempt',
                'created_at' => '2026-04-20 07:15:00',
                'updated_at' => '2026-04-20 07:15:00',
            ],
        ]);

        DB::table('audit_log')->insert([
            'tabla' => 'users',
            'registro_id' => $target->id,
            'accion' => 'lock',
            'usuario_id' => $target->id,
            'ip' => '172.16.0.9',
            'detalles' => 'Bloqueo por intentos fallidos.',
            'created_at' => '2026-04-20 08:05:00',
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.throttle.show', ['intento' => 1]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.id', 1)
            ->assertJsonPath('data.username', 'target01')
            ->assertJsonPath('data.same_user_attempts.0.id', 2)
            ->assertJsonPath('data.same_ip_attempts.0.id', 3)
            ->assertJsonPath('data.audit.0.accion', 'lock');
    }

    public function test_export_streams_csv_for_filtered_attempts(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);
        $target = $this->createUserWithRole('csv.user', 'csv@example.test', 2, 'active', 1, 'Csv', 'User');

        DB::table('login_throttle')->insert([
            'user_id' => $target->id,
            'success' => 1,
            'ip' => '10.1.1.40',
            'user_agent' => 'CSV Browser',
            'created_at' => '2026-04-20 08:40:00',
            'updated_at' => '2026-04-20 08:40:00',
        ]);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.throttle.export', [
            'q' => 'csv.user',
            'period' => '30d',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('csv.user', $content);
        $this->assertStringContainsString('10.1.1.40', $content);
        $this->assertStringContainsString('Exitoso', $content);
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
