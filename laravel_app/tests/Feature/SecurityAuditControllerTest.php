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

class SecurityAuditControllerTest extends TestCase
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
            $table->unsignedSmallInteger('rol_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->longText('datos_anteriores')->nullable();
            $table->longText('datos_nuevos')->nullable();
            $table->longText('payload_json')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'descripcion' => 'Administrador', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'supervisor', 'descripcion' => 'Supervisor', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_index_renders_security_audit_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.auditoria.index'));

        $response->assertOk();
        $response->assertViewIs('seguridad.auditoria.index');
        $response->assertSee('seguridad-auditoria-app', false);
        $response->assertDontSee('page-hero', false);
    }

    public function test_options_returns_actions_tables_branches_and_periods(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        DB::table('audit_log')->insert([
            [
                'tabla' => 'users',
                'registro_id' => 5,
                'accion' => 'update',
                'usuario_id' => $admin->id,
                'rol_id' => 1,
                'sucursal_id' => 1,
                'ip' => '10.0.0.5',
                'user_agent' => 'Options Browser',
                'detalles' => 'Actualizacion de usuario',
                'created_at' => '2026-04-20 10:00:00',
            ],
            [
                'tabla' => 'roles',
                'registro_id' => 2,
                'accion' => 'delete',
                'usuario_id' => $admin->id,
                'rol_id' => 1,
                'sucursal_id' => 2,
                'ip' => '10.0.0.8',
                'user_agent' => 'Options Browser',
                'detalles' => 'Eliminacion de rol',
                'created_at' => '2026-04-20 11:00:00',
            ],
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.auditoria.options'));

        $response
            ->assertOk()
            ->assertJsonPath('meta.available', true)
            ->assertJsonPath('actions.0.value', 'delete')
            ->assertJsonPath('tables.0.value', 'roles')
            ->assertJsonPath('branches.0.value', 1)
            ->assertJsonPath('periods.0.value', 'today');
    }

    public function test_list_filters_by_search_action_table_branch_and_period(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $this->createUserWithRole('super01', 'super01@example.test', 2, 'active', 2, 'Super', 'Visor');

        DB::table('audit_log')->insert([
            [
                'id' => 1,
                'tabla' => 'users',
                'registro_id' => 10,
                'accion' => 'update',
                'usuario_id' => $admin->id,
                'rol_id' => 1,
                'sucursal_id' => 1,
                'payload_json' => json_encode(['modulo' => 'usuarios']),
                'ip' => '192.168.0.10',
                'user_agent' => 'Audit Browser',
                'detalles' => 'Cambio de correo y rol',
                'created_at' => now()->subDays(2)->format('Y-m-d H:i:s'),
            ],
            [
                'id' => 2,
                'tabla' => 'roles',
                'registro_id' => 2,
                'accion' => 'delete',
                'usuario_id' => $admin->id,
                'rol_id' => 1,
                'sucursal_id' => 2,
                'payload_json' => json_encode(['modulo' => 'roles']),
                'ip' => '192.168.0.11',
                'user_agent' => 'Audit Browser',
                'detalles' => 'Eliminacion del rol supervisor',
                'created_at' => now()->subDays(1)->format('Y-m-d H:i:s'),
            ],
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.auditoria.list', [
            'q' => 'rol supervisor',
            'action' => 'delete',
            'table' => 'roles',
            'sucursal_id' => 2,
            'period' => '7d',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.actors', 1)
            ->assertJsonPath('summary.tables', 1)
            ->assertJsonPath('summary.critical', 1)
            ->assertJsonPath('rows.0.action_code', 'delete')
            ->assertJsonPath('rows.0.table_name', 'roles')
            ->assertJsonPath('rows.0.branch_label', 'SD - Secundaria');
    }

    public function test_show_returns_structured_detail_and_related_traces(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 'active', 1, 'Admin', 'Central');
        $actor = $this->createUserWithRole('super01', 'super01@example.test', 2, 'active', 2, 'Super', 'Visor');

        DB::table('audit_log')->insert([
            [
                'id' => 1,
                'tabla' => 'users',
                'registro_id' => 9,
                'accion' => 'update',
                'usuario_id' => $actor->id,
                'rol_id' => 2,
                'sucursal_id' => 2,
                'datos_anteriores' => json_encode(['status' => 'inactive', 'email' => 'old@example.test']),
                'datos_nuevos' => json_encode(['status' => 'active', 'email' => 'new@example.test']),
                'payload_json' => json_encode(['origen' => 'panel', 'campos' => ['status', 'email']]),
                'ip' => '172.16.0.20',
                'user_agent' => 'Audit Detail Browser',
                'detalles' => 'Reactivacion de usuario y ajuste de correo',
                'created_at' => '2026-04-20 09:00:00',
            ],
            [
                'id' => 2,
                'tabla' => 'users',
                'registro_id' => 9,
                'accion' => 'lock',
                'usuario_id' => $admin->id,
                'rol_id' => 1,
                'sucursal_id' => 1,
                'datos_anteriores' => null,
                'datos_nuevos' => null,
                'payload_json' => null,
                'ip' => '172.16.0.21',
                'user_agent' => 'Audit Detail Browser',
                'detalles' => 'Bloqueo preventivo del mismo usuario',
                'created_at' => '2026-04-20 08:00:00',
            ],
            [
                'id' => 3,
                'tabla' => 'roles',
                'registro_id' => 2,
                'accion' => 'export',
                'usuario_id' => $actor->id,
                'rol_id' => 2,
                'sucursal_id' => 2,
                'datos_anteriores' => null,
                'datos_nuevos' => null,
                'payload_json' => null,
                'ip' => '172.16.0.22',
                'user_agent' => 'Audit Detail Browser',
                'detalles' => 'Exportacion de reporte por supervisor',
                'created_at' => '2026-04-20 07:00:00',
            ],
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('seguridad.auditoria.show', ['evento' => 1]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.id', 1)
            ->assertJsonPath('data.action_code', 'update')
            ->assertJsonPath('data.before_block.items.0.label', 'Status')
            ->assertJsonPath('data.after_block.items.0.value', 'active')
            ->assertJsonPath('data.payload_block.items.0.label', 'Origen')
            ->assertJsonPath('data.related_actor_events.0.id', 3)
            ->assertJsonPath('data.related_record_events.0.id', 2);
    }

    public function test_export_streams_csv_for_filtered_audit_rows(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1);

        DB::table('audit_log')->insert([
            'tabla' => 'roles',
            'registro_id' => 4,
            'accion' => 'delete',
            'usuario_id' => $admin->id,
            'rol_id' => 1,
            'sucursal_id' => 1,
            'ip' => '10.10.0.44',
            'user_agent' => 'CSV Browser',
            'detalles' => 'Eliminacion del rol delivery',
            'created_at' => '2026-04-20 13:40:00',
        ]);

        $response = $this->actingAs($admin)->get($this->uri('seguridad.auditoria.export', [
            'q' => 'delivery',
            'action' => 'delete',
            'table' => 'roles',
            'period' => '30d',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Eliminacion del rol delivery', $content);
        $this->assertStringContainsString('Delete', $content);
        $this->assertStringContainsString('10.10.0.44', $content);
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
