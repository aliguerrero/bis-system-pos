<?php

namespace Tests\Feature;

use App\Http\Controllers\Inventario\LectorRemotoController;
use App\Models\User;
use App\Support\PosAdminApprovalService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Tests\TestCase;

class LectorRemotoCashierAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::dropIfExists('lector_remoto_eventos');
        Schema::dropIfExists('lector_remoto_sesiones');
        Schema::dropIfExists('pos_admin_requests');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('pos_equipos');
        Schema::dropIfExists('sucursales');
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

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
        });

        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('pos_admin_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('action_key', 80);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('requester_user_id')->nullable();
            $table->unsignedBigInteger('requester_equipo_id')->nullable();
            $table->unsignedBigInteger('requester_sucursal_id')->nullable();
            $table->string('target_type', 80)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('context_key', 160)->nullable();
            $table->string('title', 150);
            $table->string('summary', 255)->nullable();
            $table->string('payload_hash', 64);
            $table->longText('payload_json')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->unsignedBigInteger('rejected_by_user_id')->nullable();
            $table->string('decision_note', 255)->nullable();
            $table->dateTime('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lector_remoto_sesiones', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('equipo_id');
            $table->unsignedBigInteger('creado_por_usuario_id')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->string('enlace_token_hash', 64)->nullable();
            $table->string('enlace_codigo', 12)->nullable();
            $table->dateTime('enlace_expira_en')->nullable();
            $table->string('lector_token_hash', 64)->nullable();
            $table->string('lector_dispositivo', 190)->nullable();
            $table->unsignedBigInteger('lector_usuario_id')->nullable();
            $table->unsignedTinyInteger('auto_apagado_minutos')->default(2);
            $table->longText('meta_json')->nullable();
            $table->dateTime('conectado_en')->nullable();
            $table->dateTime('ultimo_heartbeat_en')->nullable();
            $table->dateTime('desconectado_en')->nullable();
            $table->timestamps();
        });

        Schema::create('lector_remoto_eventos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sesion_id');
            $table->unsignedBigInteger('equipo_id');
            $table->unsignedBigInteger('lector_usuario_id')->nullable();
            $table->string('escaneo_uuid', 64)->nullable();
            $table->string('codigo', 255);
            $table->string('simbologia', 40)->nullable();
            $table->dateTime('recibido_en')->nullable();
            $table->dateTime('entregado_en')->nullable();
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
            'id' => 3,
            'codigo' => 'SUC-01',
            'nombre' => 'Sucursal 01',
        ]);

        DB::table('pos_equipos')->insert([
            'id' => 5,
            'codigo' => 'CAJA-05',
            'nombre' => 'Caja principal',
            'sucursal_id' => 3,
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_approved_cashier_can_open_reader_view_without_device_registration(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 2);

        $this->seedApprovedScannerAccess((int) $cashier->id, (int) $admin->id, 5);

        /** @var LectorRemotoController $controller */
        $controller = $this->app->make(LectorRemotoController::class);
        $request = $this->makeRequest('GET', route('inventario.lector-remoto.index', [
            'movil' => 1,
            'equipo_id' => 5,
        ], false), [
            'movil' => 1,
            'equipo_id' => 5,
        ], $cashier);

        $response = $controller->index($request);

        $this->assertInstanceOf(View::class, $response);
        $this->assertSame('inventario.lector-remoto.index', $response->getName());
    }

    public function test_approved_cashier_can_create_and_check_remote_scanner_session(): void
    {
        $admin = $this->createUserWithRole('admin02', 'admin02@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero02', 'cajero02@example.test', 'CajaSegura123', 2);

        $this->seedApprovedScannerAccess((int) $cashier->id, (int) $admin->id, 5);

        /** @var LectorRemotoController $controller */
        $controller = $this->app->make(LectorRemotoController::class);

        $createResponse = $controller->createSession($this->makeRequest('POST', route('inventario.lector-remoto.sesiones.store', [], false), [
            'equipo_id' => 5,
        ], $cashier));

        $this->assertSame(201, $createResponse->getStatusCode());
        $createBody = json_decode((string) $createResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue((bool) ($createBody['ok'] ?? false));

        $statusResponse = $controller->status($this->makeRequest('GET', route('inventario.lector-remoto.sesiones.status', [
            'equipo_id' => 5,
        ], false), [
            'equipo_id' => 5,
        ], $cashier));

        $this->assertSame(200, $statusResponse->getStatusCode());
        $statusBody = json_decode((string) $statusResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue((bool) ($statusBody['ok'] ?? false));
        $this->assertSame(5, (int) ($statusBody['equipo']['id'] ?? 0));
    }

    private function createUserWithRole(string $username, string $email, string $password, int $roleId): User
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

        /** @var User $user */
        $user = User::query()->findOrFail($userId);

        return $user;
    }

    private function seedApprovedScannerAccess(int $cashierUserId, int $adminUserId, int $equipoId): void
    {
        DB::table('pos_admin_requests')->insert([
            'action_key' => PosAdminApprovalService::ACTION_REMOTE_SCANNER_ACCESS,
            'status' => PosAdminApprovalService::STATUS_APPROVED,
            'requester_user_id' => $cashierUserId,
            'requester_equipo_id' => $equipoId,
            'requester_sucursal_id' => 3,
            'target_type' => 'remote_scanner',
            'target_id' => $equipoId,
            'context_key' => 'remote_scanner_access:' . $equipoId,
            'title' => 'Enlazar escaner remoto',
            'summary' => 'Acceso remoto aprobado',
            'payload_hash' => hash('sha256', '{}'),
            'payload_json' => '{}',
            'expires_at' => now()->addMinutes(10),
            'approved_at' => now(),
            'approved_by_user_id' => $adminUserId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeRequest(string $method, string $uri, array $payload, User $user): Request
    {
        $request = Request::create($uri, strtoupper($method), $payload, [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $session = app('session.store');
        $session->start();
        $request->setLaravelSession($session);
        $request->setUserResolver(static fn (): User => $user);

        return $request;
    }
}
