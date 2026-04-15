<?php

namespace Tests\Feature;

use App\Http\Controllers\Ventas\VentaPanelController;
use App\Http\Controllers\Ventas\PosAdminRequestController;
use App\Http\Controllers\Configuracion\TasaCambioController;
use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Models\User;
use App\Support\PosAdminApprovalService;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosAdminApprovalFlowTest extends TestCase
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
        ]);

        $this->withoutMiddleware(EnsureDeviceIsRegistered::class);

        $registry = $this->createStub(PosEquipoRegistry::class);
        $registry->method('resolve')->willReturn([
            'id' => 5,
            'codigo' => 'CAJA-05',
            'nombre' => 'Caja principal',
        ]);
        $this->app->instance(PosEquipoRegistry::class, $registry);
    }

    public function test_cashier_can_apply_local_admin_approval_immediately(): void
    {
        $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 3);

        $controller = $this->app->make(PosAdminRequestController::class);
        $response = $controller->store($this->makeRequest('POST', '/ventas/admin-requests', [
            'action_key' => PosAdminApprovalService::ACTION_CASH_OPEN,
            'context_key' => 'cash_open:equipo:5',
            'summary' => 'Abrir caja principal',
            'payload_json' => [
                'monto_apertura' => '20.00',
                'observacion' => 'Turno manana',
            ],
            'admin_password' => 'AdminSegura123',
        ], $cashier));

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue((bool) ($body['ok'] ?? false));
        $this->assertSame(PosAdminApprovalService::STATUS_APPROVED, $body['request']['status'] ?? null);

        $this->assertDatabaseHas('pos_admin_requests', [
            'action_key' => PosAdminApprovalService::ACTION_CASH_OPEN,
            'status' => PosAdminApprovalService::STATUS_APPROVED,
            'requester_user_id' => $cashier->id,
            'requester_equipo_id' => 5,
        ]);
    }

    public function test_invalid_local_admin_password_does_not_create_pending_request(): void
    {
        $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 3);

        $controller = $this->app->make(PosAdminRequestController::class);
        $response = $controller->store($this->makeRequest('POST', '/ventas/admin-requests', [
            'action_key' => PosAdminApprovalService::ACTION_PAYMENT_MODE_CREDIT,
            'context_key' => 'sale:77',
            'summary' => 'Venta a credito',
            'payload_json' => [
                'sale_id' => 77,
                'modo_cobro' => 'credito',
            ],
            'admin_password' => 'ClaveIncorrecta999',
        ], $cashier));

        $this->assertSame(422, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertFalse((bool) ($body['ok'] ?? true));

        $this->assertSame(0, DB::table('pos_admin_requests')->count());
    }

    public function test_admin_can_approve_pending_request_from_dashboard_and_consume_it_once(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 3);

        $controller = $this->app->make(PosAdminRequestController::class);

        $createResponse = $controller->store($this->makeRequest('POST', '/ventas/admin-requests', [
            'action_key' => PosAdminApprovalService::ACTION_PAYMENT_MODE_CREDIT,
            'context_key' => 'sale:33',
            'summary' => 'Venta a credito ticket 33',
            'payload_json' => [
                'sale_id' => 33,
                'modo_cobro' => 'credito',
            ],
        ], $cashier));

        $this->assertSame(201, $createResponse->getStatusCode());
        $createBody = json_decode((string) $createResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(PosAdminApprovalService::STATUS_PENDING, $createBody['request']['status'] ?? null);

        $requestId = (int) ($createBody['request']['id'] ?? 0);
        $this->assertGreaterThan(0, $requestId);

        $dashboardResponse = $controller->dashboardList(
            $this->makeRequest('GET', '/dashboard/pos-admin-requests', [], $admin)
        );

        $this->assertSame(200, $dashboardResponse->getStatusCode());
        $dashboardBody = json_decode((string) $dashboardResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue((bool) ($dashboardBody['ok'] ?? false));
        $this->assertTrue((bool) ($dashboardBody['meta']['can_approve'] ?? false));

        $approveResponse = $controller->approve(
            $this->makeRequest('POST', '/dashboard/pos-admin-requests/' . $requestId . '/approve', [
                'admin_password' => 'AdminSegura123',
                'decision_note' => 'Aprobado desde dashboard',
            ], $admin),
            $requestId
        );

        $this->assertSame(200, $approveResponse->getStatusCode());
        $approveBody = json_decode((string) $approveResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(PosAdminApprovalService::STATUS_APPROVED, $approveBody['request']['status'] ?? null);

        /** @var PosAdminApprovalService $service */
        $service = $this->app->make(PosAdminApprovalService::class);

        $approved = $service->validateApprovedRequest(
            $requestId,
            PosAdminApprovalService::ACTION_PAYMENT_MODE_CREDIT,
            (int) $cashier->id,
            5,
            [
                'sale_id' => 33,
                'modo_cobro' => 'credito',
            ],
            'sale:33'
        );

        $this->assertNotNull($approved);

        $consumed = $service->consumeApprovedRequest($requestId);
        $this->assertNotNull($consumed);
        $this->assertSame(PosAdminApprovalService::STATUS_CONSUMED, $consumed?->status);

        $afterConsume = $service->validateApprovedRequest(
            $requestId,
            PosAdminApprovalService::ACTION_PAYMENT_MODE_CREDIT,
            (int) $cashier->id,
            5,
            [
                'sale_id' => 33,
                'modo_cobro' => 'credito',
            ],
            'sale:33'
        );

        $this->assertNull($afterConsume);
    }

    public function test_privileged_mutation_accepts_remote_approval_without_local_password(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 3);

        /** @var PosAdminApprovalService $service */
        $service = $this->app->make(PosAdminApprovalService::class);
        $approval = $service->createOrReuse([
            'action_key' => PosAdminApprovalService::ACTION_CREDIT_ACCOUNT_LOAD,
            'requester_user_id' => (int) $cashier->id,
            'requester_equipo_id' => 5,
            'requester_sucursal_id' => 3,
            'target_type' => 'credit_account',
            'target_id' => 2,
            'context_key' => 'credit_account_load:2',
            'summary' => 'Cargar cuenta a credito #2',
            'payload_json' => [
                'credito_id' => 2,
                'sucursal_id' => 3,
                'equipo_id' => 5,
            ],
        ]);

        $service->approve((int) $approval->id, (int) $admin->id, 'Aprobado desde dashboard');

        /** @var VentaPanelController $controller */
        $controller = $this->app->make(VentaPanelController::class);
        $request = $this->makeRequest('POST', '/ventas/creditos/2/abrir', [
            'sucursal_id' => 3,
            'approval_request_id' => (int) $approval->id,
        ], $cashier);

        $method = new \ReflectionMethod($controller, 'authorizePosPrivilegedMutation');
        $method->setAccessible(true);

        $result = $method->invoke(
            $controller,
            $request,
            '',
            'Debes ingresar una clave admin o solicitar aprobacion para cargar la cuenta a credito.',
            'pos_credit_load_denied',
            'Intento fallido de carga de cuenta a credito POS sin autorizacion valida.',
            [],
            PosAdminApprovalService::ACTION_CREDIT_ACCOUNT_LOAD,
            [
                'credito_id' => 2,
                'sucursal_id' => 3,
                'equipo_id' => 5,
            ],
            'credit_account_load:2'
        );

        $this->assertIsArray($result);
        $this->assertNotInstanceOf(JsonResponse::class, $result);
        $this->assertSame('approval_request', $result['authorization_source'] ?? null);
        $this->assertSame((int) $admin->id, $result['authorized_by_admin_user_id'] ?? 0);
        $this->assertSame((int) $approval->id, $result['approval_request_id'] ?? 0);
    }

    public function test_quick_rates_guard_accepts_latest_approved_request_even_without_request_id(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 'AdminSegura123', 1);
        $cashier = $this->createUserWithRole('cajero01', 'cajero01@example.test', 'CajaSegura123', 3);

        /** @var PosAdminApprovalService $service */
        $service = $this->app->make(PosAdminApprovalService::class);
        $payload = [
            'scope' => 'all',
            'pair_key' => '',
        ];
        $contextKey = 'quick_rates_auto:all';

        $approval = $service->createOrReuse([
            'action_key' => PosAdminApprovalService::ACTION_RATES_AUTO_UPDATE,
            'requester_user_id' => (int) $cashier->id,
            'requester_equipo_id' => 5,
            'requester_sucursal_id' => 3,
            'target_type' => 'pos_equipo',
            'target_id' => 5,
            'context_key' => $contextKey,
            'summary' => 'Autorizar actualizacion automatica de todas las tasas',
            'payload_json' => $payload,
        ]);

        $service->approve((int) $approval->id, (int) $admin->id, 'Aprobado desde dashboard');

        /** @var TasaCambioController $controller */
        $controller = $this->app->make(TasaCambioController::class);
        $request = $this->makeRequest('POST', '/utilidades/tasas/quick/auto', [
            'pair_key' => '',
        ], $cashier);

        $method = new \ReflectionMethod($controller, 'guardQuickRatesWriteAccess');
        $method->setAccessible(true);
        $result = $method->invoke($controller, $request, $payload, $contextKey);

        $this->assertNull($result);
        $this->assertDatabaseHas('pos_admin_requests', [
            'id' => (int) $approval->id,
            'status' => PosAdminApprovalService::STATUS_CONSUMED,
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
