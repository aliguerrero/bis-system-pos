<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use App\Models\User;
use App\Support\PosEquipoRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PosVisualTelemetryControllerTest extends TestCase
{
    private string $screenPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->screenPath = storage_path('framework/testing/pos-monitor-' . uniqid());

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'session.driver' => 'array',
            'app.url' => 'http://localhost',
            'app.pos_remote_screen_path' => $this->screenPath,
            'app.pos_strict_single_session' => false,
        ]);
        URL::forceRootUrl('http://localhost');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach (['user_roles', 'roles', 'pos_equipos', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 100)->unique();
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->string('status', 20)->default('active');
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
            $table->string('codigo', 40);
            $table->string('nombre', 120);
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->string('tipo_registro', 20)->default(PosEquipoRegistry::MODE_PERMANENTE);
            $table->string('session_scope_id', 128)->nullable();
            $table->string('device_fingerprint', 191)->nullable();
            $table->text('dispositivo')->nullable();
            $table->string('plataforma', 60)->nullable();
            $table->string('navegador', 60)->nullable();
            $table->string('host_hint', 120)->nullable();
            $table->string('ip_ultima', 45)->nullable();
            $table->boolean('activo')->default(true);
            $table->string('estado', 20)->default('activo');
            $table->dateTime('registrado_en')->nullable();
            $table->dateTime('ultimo_acceso_at')->nullable();
            $table->dateTime('ultimo_heartbeat_at')->nullable();
            $table->dateTime('eliminado_en')->nullable();
            $table->longText('meta_json')->nullable();
            $table->timestamps();
        });

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->screenPath);
        parent::tearDown();
    }

    public function test_pos_can_store_monitor_frame_and_monitor_can_read_it(): void
    {
        $admin = $this->createUserWithRole('admin');
        [$equipoId, $token] = $this->createEquipo();

        $response = $this
            ->actingAs($admin)
            ->withHeader('X-POS-EQUIPO', $token)
            ->withHeader('User-Agent', 'POS QA/1.0')
            ->postJson(route('ventas.panel.monitor-frame', [], false), [
                'frame_data_url' => $this->samplePngDataUrl(),
                'screen' => 'Punto de venta',
                'activity' => 'Ticket en cobro',
                'route' => '/ventas',
                'viewport_width' => 1280,
                'viewport_height' => 720,
            ]);

        $response->assertOk();
        $response->assertJsonPath('ok', true);
        $response->assertJsonPath('equipo_id', $equipoId);

        $meta = json_decode((string) DB::table('pos_equipos')->where('id', '=', $equipoId)->value('meta_json'), true);
        $this->assertIsArray($meta);
        $this->assertSame('Punto de venta', $meta['screen'] ?? null);
        $this->assertTrue((bool) ($meta['live_preview']['available'] ?? false));

        $frame = $this
            ->actingAs($admin)
            ->get(route('inventario.equipos-monitor.frame', ['equipo' => $equipoId], false));

        $frame->assertOk();
        $this->assertStringStartsWith('image/png', (string) $frame->headers->get('content-type'));
        $this->assertNotEmpty($frame->getContent());
    }

    public function test_monitor_list_reports_remote_preview_availability(): void
    {
        $admin = $this->createUserWithRole('admin');
        [$equipoId, $token] = $this->createEquipo([
            'nombre' => 'Caja streaming',
        ]);

        $this
            ->actingAs($admin)
            ->withHeader('X-POS-EQUIPO', $token)
            ->withHeader('User-Agent', 'POS QA/1.0')
            ->postJson(route('ventas.panel.monitor-frame', [], false), [
                'frame_data_url' => $this->samplePngDataUrl(),
                'screen' => 'Supervisor POS',
                'activity' => 'Visualizando ticket',
                'route' => '/ventas',
                'viewport_width' => 1024,
                'viewport_height' => 768,
            ])
            ->assertOk();

        $response = $this
            ->actingAs($admin)
            ->getJson(route('inventario.equipos-monitor.list', [], false));

        $response->assertOk();
        $response->assertJsonPath('rows.0.id', $equipoId);
        $response->assertJsonPath('rows.0.remote_preview.available', true);
        $response->assertJsonPath('rows.0.visual.screen', 'Supervisor POS');
        $response->assertJsonPath('rows.0.visual.activity', 'Visualizando ticket');
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::create([
            'username' => 'user_' . $role . '_' . substr(md5((string) microtime(true)), 0, 6),
            'email' => $role . substr(md5((string) random_int(1, 999999)), 0, 6) . '@example.test',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);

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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0:int,1:string}
     */
    private function createEquipo(array $overrides = []): array
    {
        $token = 'token-pos-' . substr(hash('sha256', (string) microtime(true) . random_int(1, 999999)), 0, 40);

        $id = (int) DB::table('pos_equipos')->insertGetId(array_merge([
            'codigo' => 'POS-' . substr(md5($token), 0, 6),
            'nombre' => 'Caja remota',
            'sucursal_id' => 1,
            'token_hash' => hash('sha256', $token),
            'dispositivo' => 'POS QA/1.0',
            'plataforma' => 'Windows',
            'navegador' => 'Chrome',
            'host_hint' => 'localhost',
            'ip_ultima' => '192.168.1.50',
            'tipo_registro' => PosEquipoRegistry::MODE_PERMANENTE,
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

        return [$id, $token];
    }

    private function samplePngDataUrl(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9VE3d2QAAAAASUVORK5CYII=';
    }
}
