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

class EquipoMonitorStreamControllerTest extends TestCase
{
    private string $streamPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->streamPath = storage_path('framework/testing/pos-stream-' . uniqid());

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'session.driver' => 'array',
            'app.url' => 'http://localhost',
            'app.pos_remote_stream_path' => $this->streamPath,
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
            $table->string('nombre_visible', 120)->nullable();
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
        File::deleteDirectory($this->streamPath);
        parent::tearDown();
    }

    public function test_monitor_and_agent_complete_basic_stream_signaling_flow(): void
    {
        $admin = $this->createUserWithRole('admin');
        $agentUser = $this->createUserWithRole('cajero');
        [$equipoId, $token] = $this->createEquipo();

        $create = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.stream.create', ['equipo' => $equipoId], false));

        $create->assertOk();
        $sessionId = (string) $create->json('session.id');
        $this->assertNotSame('', $sessionId);

        $pending = $this
            ->actingAs($agentUser)
            ->withHeader('X-POS-EQUIPO', $token)
            ->getJson(route('inventario.equipos-monitor.agent.sessions', [], false));

        $pending->assertOk();
        $pending->assertJsonPath('sessions.0.id', $sessionId);
        $pending->assertJsonPath('sessions.0.status', 'pending');

        $offer = [
            'type' => 'offer',
            'sdp' => 'v=0 test-offer',
        ];

        $this
            ->actingAs($agentUser)
            ->withHeader('X-POS-EQUIPO', $token)
            ->postJson(route('inventario.equipos-monitor.agent.offer', ['session' => $sessionId], false), [
                'offer' => $offer,
            ])
            ->assertOk();

        $show = $this
            ->actingAs($admin)
            ->getJson(route('inventario.equipos-monitor.stream.show', ['equipo' => $equipoId, 'session' => $sessionId], false));

        $show->assertOk();
        $show->assertJsonPath('session.offer.type', 'offer');
        $show->assertJsonPath('session.status', 'offer_posted');

        $answer = [
            'type' => 'answer',
            'sdp' => 'v=0 test-answer',
        ];

        $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.stream.answer', ['equipo' => $equipoId, 'session' => $sessionId], false), [
                'answer' => $answer,
            ])
            ->assertOk()
            ->assertJsonPath('session.status', 'active');

        $pendingAfterAnswer = $this
            ->actingAs($agentUser)
            ->withHeader('X-POS-EQUIPO', $token)
            ->getJson(route('inventario.equipos-monitor.agent.sessions', [], false));

        $pendingAfterAnswer->assertOk();
        $pendingAfterAnswer->assertJsonPath('sessions.0.answer.type', 'answer');
        $pendingAfterAnswer->assertJsonPath('sessions.0.status', 'active');
    }

    public function test_agent_sessions_can_recover_registered_equipo_without_explicit_token(): void
    {
        $admin = $this->createUserWithRole('admin');
        $agentUser = $this->createUserWithRole('cajero');
        [$equipoId] = $this->createEquipo(
            ownerUserId: (int) $agentUser->id,
            userAgent: 'Agent QA Recovery',
            ip: '192.168.1.77'
        );

        $create = $this
            ->actingAs($admin)
            ->postJson(route('inventario.equipos-monitor.stream.create', ['equipo' => $equipoId], false));

        $create->assertOk();
        $sessionId = (string) $create->json('session.id');
        $this->assertNotSame('', $sessionId);

        $pending = $this
            ->actingAs($agentUser)
            ->withHeader('User-Agent', 'Agent QA Recovery')
            ->withServerVariables(['REMOTE_ADDR' => '192.168.1.77'])
            ->getJson(route('inventario.equipos-monitor.agent.sessions', [], false));

        $pending->assertOk();
        $pending->assertJsonPath('equipo.id', $equipoId);
        $pending->assertJsonPath('sessions.0.id', $sessionId);
        $pending->assertJsonPath('sessions.0.status', 'pending');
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
     * @return array{0:int,1:string}
     */
    private function createEquipo(
        ?int $ownerUserId = null,
        string $userAgent = 'Agent QA',
        string $ip = '192.168.1.40'
    ): array
    {
        $token = 'token-stream-' . substr(hash('sha256', (string) microtime(true) . random_int(1, 999999)), 0, 42);
        $id = (int) DB::table('pos_equipos')->insertGetId([
            'codigo' => 'POS-' . substr(md5($token), 0, 6),
            'nombre' => 'Equipo remoto',
            'nombre_visible' => 'Equipo remoto',
            'sucursal_id' => 1,
            'owner_user_id' => $ownerUserId,
            'token_hash' => hash('sha256', $token),
            'dispositivo' => $userAgent,
            'plataforma' => 'Windows',
            'navegador' => 'Chrome',
            'host_hint' => 'localhost',
            'ip_ultima' => $ip,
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
        ]);

        return [$id, $token];
    }
}
