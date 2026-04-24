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

class EquipoMonitorControllerTest extends TestCase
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
            'registros_eliminados',
            'ventas',
            'user_roles',
            'roles',
            'pos_equipos',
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
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('role_id');
            $table->dateTime('assigned_at')->nullable();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 120);
            $table->string('nombre_visible', 120)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('session_scope_id', 128)->nullable();
            $table->string('device_fingerprint', 191)->nullable();
            $table->text('dispositivo')->nullable();
            $table->string('plataforma', 60)->nullable();
            $table->string('navegador', 60)->nullable();
            $table->string('host_hint', 120)->nullable();
            $table->string('ip_ultima', 45)->nullable();
            $table->boolean('usa_caja_registradora')->default(true);
            $table->boolean('apertura_automatica')->default(false);
            $table->string('integracion_driver', 40)->nullable();
            $table->boolean('usa_impresora_termica')->default(false);
            $table->string('impresora_driver', 40)->nullable();
            $table->string('impresora_nombre', 120)->nullable();
            $table->string('impresora_host', 120)->nullable();
            $table->unsignedSmallInteger('impresora_puerto')->nullable();
            $table->unsignedTinyInteger('impresora_ancho_mm')->nullable();
            $table->string('ticket_plantilla_codigo', 80)->nullable();
            $table->string('cash_close_ticket_plantilla_codigo', 80)->nullable();
            $table->boolean('cash_close_auto_print')->default(false);
            $table->string('cash_close_report_mode', 40)->nullable();
            $table->string('tipo_registro', 20)->default('permanente');
            $table->boolean('activo')->default(true);
            $table->string('estado', 20)->default('activo');
            $table->dateTime('registrado_en')->nullable();
            $table->dateTime('ultimo_acceso_at')->nullable();
            $table->dateTime('ultimo_heartbeat_at')->nullable();
            $table->dateTime('eliminado_en')->nullable();
            $table->longText('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table): void {
            $table->id();
            $table->string('tabla', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->string('accion', 60)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->longText('payload_json')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamps();
        });

        Schema::create('registros_eliminados', function (Blueprint $table): void {
            $table->id();
            $table->string('modulo', 120)->nullable();
            $table->string('tabla', 120)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('registro_clave', 160)->nullable();
            $table->string('titulo', 160)->nullable();
            $table->string('accion', 40)->nullable();
            $table->string('importancia', 20)->nullable();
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

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_monitor_view_renders_professional_app(): void
    {
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)->get(route('inventario.equipos-monitor.index', [], false));

        $response->assertOk();
        $response->assertSee('equipos-monitor-app');
        $response->assertSee('Equipos');
        $response->assertSee('Bloquear acceso');
        $response->assertDontSee('Terminal BIS');
    }

    public function test_list_filters_rows_and_returns_summary_with_pagination(): void
    {
        $admin = $this->createUserWithRole('admin');
        $owner = $this->createUserWithRole('cajero', [
            'username' => 'caja.usuario',
            'email' => 'caja@example.test',
        ]);

        $this->createEquipo([
            'codigo' => 'POS-ACT',
            'nombre' => 'Caja Norte',
            'nombre_visible' => 'Caja Norte',
            'owner_user_id' => $owner->id,
            'tipo_registro' => 'permanente',
            'ultimo_heartbeat_at' => now(),
            'meta_json' => json_encode(['screen' => 'Ventas', 'activity' => 'Cobrando pedido']),
        ]);
        $this->createEquipo([
            'codigo' => 'POS-OFF',
            'nombre' => 'Caja Sur',
            'nombre_visible' => 'Caja Sur',
            'tipo_registro' => 'permanente',
            'ultimo_heartbeat_at' => now()->subMinutes(15),
        ]);
        $this->createEquipo([
            'codigo' => 'POS-BLK',
            'nombre' => 'Movil bloqueado',
            'tipo_registro' => 'invitado',
            'activo' => 0,
            'estado' => 'bloqueado',
            'ultimo_heartbeat_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->getJson(route('inventario.equipos-monitor.list', [], false) . '?q=Caja&estado=activo&tipo_registro=permanente&per_page=6');

        $response->assertOk();
        $response->assertJsonPath('ok', true);
        $response->assertJsonPath('pagination.total', 1);
        $response->assertJsonPath('summary.total', 2);
        $response->assertJsonPath('summary.online', 1);
        $response->assertJsonPath('summary.offline', 1);
        $response->assertJsonPath('rows.0.nombre', 'Caja Norte');
        $response->assertJsonPath('rows.0.estado_efectivo', 'activo');
        $response->assertJsonPath('rows.0.visual.activity', 'Cobrando pedido');
    }

    public function test_can_rename_equipo(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-REN',
            'nombre' => 'Caja vieja',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patchJson(route('inventario.equipos-monitor.rename', ['equipo' => $equipoId], false), [
                'nombre_visible' => 'Caja principal',
            ]);

        $response->assertOk();
        $response->assertJsonPath('ok', true);
        $response->assertJsonPath('equipo.nombre', 'Caja principal');
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'nombre_visible' => 'Caja principal',
        ]);
    }

    public function test_block_requires_strong_confirmation(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-NO',
            'nombre' => 'Caja protegida',
            'session_scope_id' => 'session-1',
        ]);

        $response = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.block', ['equipo' => $equipoId], false), [
                'confirmation' => 'confirmar',
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'activo' => 1,
            'estado' => 'activo',
            'session_scope_id' => 'session-1',
        ]);
    }

    public function test_block_unblock_and_terminal_use_safe_commands(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-TERM',
            'nombre' => 'Caja terminal',
            'session_scope_id' => 'session-2',
            'ultimo_heartbeat_at' => now(),
        ]);

        $block = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.block', ['equipo' => $equipoId], false), [
                'confirmation' => 'CONFIRMAR',
            ]);

        $block->assertOk();
        $block->assertJsonPath('equipo.bloqueado', true);
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'activo' => 0,
            'estado' => 'bloqueado',
            'session_scope_id' => null,
        ]);

        $unblock = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.unblock', ['equipo' => $equipoId], false));

        $unblock->assertOk();
        $unblock->assertJsonPath('equipo.bloqueado', false);
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'activo' => 1,
            'estado' => 'activo',
        ]);

        $terminal = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.terminal', ['equipo' => $equipoId], false), [
                'command' => 'rm -rf /',
            ]);

        $terminal->assertOk();
        $terminal->assertJsonPath('mode', 'bis-terminal');
        $this->assertStringContainsString(
            'no ejecuta comandos del sistema operativo',
            implode(' ', $terminal->json('lines'))
        );

        $terminalBlock = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.terminal', ['equipo' => $equipoId], false), [
                'command' => 'bloquear CONFIRMAR',
            ]);

        $terminalBlock->assertOk();
        $terminalBlock->assertJsonPath('equipo.bloqueado', true);
    }

    public function test_destroy_requires_strong_confirmation(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-DEL-NO',
            'nombre' => 'Caja protegida',
        ]);

        $response = $this
            ->actingAs($admin)
            ->deleteJson(route('inventario.equipos-monitor.destroy', ['equipo' => $equipoId], false), [
                'confirmation' => 'confirmar',
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'codigo' => 'POS-DEL-NO',
        ]);
    }

    public function test_destroy_blocks_when_equipo_has_critical_relations(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-REL',
            'nombre' => 'Caja con historial',
        ]);
        DB::table('ventas')->insert([
            'equipo_id' => $equipoId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->deleteJson(route('inventario.equipos-monitor.destroy', ['equipo' => $equipoId], false), [
                'confirmation' => 'CONFIRMAR',
            ]);

        $response->assertStatus(409);
        $response->assertJsonPath('ok', false);
        $response->assertJsonPath('can_block', true);
        $this->assertDatabaseHas('pos_equipos', [
            'id' => $equipoId,
            'codigo' => 'POS-REL',
        ]);
    }

    public function test_destroy_deletes_equipo_and_records_snapshot(): void
    {
        $admin = $this->createUserWithRole('admin');
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-DEL-OK',
            'nombre' => 'Caja temporal',
        ]);

        $response = $this
            ->actingAs($admin)
            ->deleteJson(route('inventario.equipos-monitor.destroy', ['equipo' => $equipoId], false), [
                'confirmation' => 'CONFIRMAR',
            ]);

        $response->assertOk();
        $response->assertJsonPath('ok', true);
        $this->assertDatabaseMissing('pos_equipos', [
            'id' => $equipoId,
        ]);
        $this->assertDatabaseHas('registros_eliminados', [
            'tabla' => 'pos_equipos',
            'registro_id' => $equipoId,
            'accion' => 'delete',
        ]);
        $this->assertDatabaseHas('audit_log', [
            'tabla' => 'pos_equipos',
            'registro_id' => $equipoId,
            'accion' => 'delete',
        ]);
    }

    private function createUserWithRole(string $role, array $overrides = []): User
    {
        $user = User::create(array_merge([
            'username' => 'user_' . $role . '_' . substr(md5((string) microtime(true)), 0, 6),
            'email' => $role . substr(md5((string) random_int(1, 999999)), 0, 6) . '@example.test',
            'password_hash' => Hash::make('secret123'),
            'first_name' => 'Usuario',
            'last_name' => ucfirst($role),
            'status' => 'active',
        ], $overrides));

        $roleId = (int) DB::table('roles')->insertGetId([
            'nombre' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function createEquipo(array $overrides = []): int
    {
        return (int) DB::table('pos_equipos')->insertGetId(array_merge([
            'codigo' => 'POS-' . substr(md5((string) microtime(true)), 0, 6),
            'nombre' => 'Equipo POS',
            'nombre_visible' => null,
            'sucursal_id' => 1,
            'owner_user_id' => null,
            'session_scope_id' => null,
            'device_fingerprint' => 'fingerprint-' . random_int(1000, 9999),
            'dispositivo' => 'Mozilla/5.0 Test',
            'plataforma' => 'Windows',
            'navegador' => 'Chrome',
            'host_hint' => 'localhost',
            'ip_ultima' => '127.0.0.1',
            'usa_caja_registradora' => 1,
            'apertura_automatica' => 0,
            'integracion_driver' => null,
            'usa_impresora_termica' => 0,
            'impresora_driver' => null,
            'impresora_nombre' => null,
            'impresora_host' => null,
            'impresora_puerto' => null,
            'impresora_ancho_mm' => null,
            'ticket_plantilla_codigo' => null,
            'cash_close_ticket_plantilla_codigo' => null,
            'cash_close_auto_print' => 0,
            'cash_close_report_mode' => null,
            'tipo_registro' => 'permanente',
            'activo' => 1,
            'estado' => 'activo',
            'registrado_en' => now(),
            'ultimo_acceso_at' => now(),
            'ultimo_heartbeat_at' => now(),
            'eliminado_en' => null,
            'meta_json' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
