<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthSecurityLoggingTest extends TestCase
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
            $table->string('descripcion', 255)->nullable();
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
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('audit_log', function (Blueprint $table): void {
            $table->id();
            $table->string('tabla', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('accion', 40)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedSmallInteger('rol_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->longText('payload_json')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('detalles')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('roles')->insert([
            [
                'id' => 4,
                'nombre' => 'delivery',
                'descripcion' => 'Delivery',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_successful_login_records_attempt_and_audit(): void
    {
        $userId = $this->createUserWithRole('delivery01', 'delivery01@example.test', 'DeliverySegura123', 4);

        $response = $this->post($this->uri('login.store'), [
            'login' => 'delivery01',
            'password' => 'DeliverySegura123',
        ], [
            'REMOTE_ADDR' => '127.0.0.9',
            'HTTP_USER_AGENT' => 'AuthSecurityLoggingTest/Success',
        ]);

        $response->assertRedirect(route('tienda.delivery.index'));

        $attempt = DB::table('login_throttle')->orderByDesc('id')->first();
        $this->assertNotNull($attempt);
        $this->assertSame($userId, (int) $attempt->user_id);
        $this->assertSame(1, (int) $attempt->success);
        $this->assertSame('127.0.0.9', $attempt->ip);

        $audit = DB::table('audit_log')->where('accion', 'login')->orderByDesc('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('auth_sessions', $audit->tabla);
        $this->assertSame($userId, (int) $audit->usuario_id);
        $this->assertStringContainsString('Inicio de sesion exitoso', (string) $audit->detalles);
    }

    public function test_invalid_login_records_failed_attempt(): void
    {
        $userId = $this->createUserWithRole('delivery02', 'delivery02@example.test', 'DeliverySegura123', 4);

        $response = $this->from($this->uri('login'))->post($this->uri('login.store'), [
            'login' => 'delivery02',
            'password' => 'ClaveIncorrecta123',
        ], [
            'REMOTE_ADDR' => '127.0.0.10',
            'HTTP_USER_AGENT' => 'AuthSecurityLoggingTest/Failed',
        ]);

        $response->assertRedirect($this->uri('login'));
        $response->assertSessionHasErrors('login');

        $attempt = DB::table('login_throttle')->orderByDesc('id')->first();
        $this->assertNotNull($attempt);
        $this->assertSame($userId, (int) $attempt->user_id);
        $this->assertSame(0, (int) $attempt->success);
        $this->assertSame('127.0.0.10', $attempt->ip);
    }

    public function test_logout_records_audit_entry(): void
    {
        $userId = $this->createUserWithRole('delivery03', 'delivery03@example.test', 'DeliverySegura123', 4);
        $user = DB::table('users')->where('id', $userId)->first();

        $response = $this->actingAs(\App\Models\User::query()->findOrFail($userId))
            ->post($this->uri('logout'), [], [
                'REMOTE_ADDR' => '127.0.0.11',
                'HTTP_USER_AGENT' => 'AuthSecurityLoggingTest/Logout',
            ]);

        $response->assertRedirect($this->uri('login'));

        $audit = DB::table('audit_log')->where('accion', 'logout')->orderByDesc('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('auth_sessions', $audit->tabla);
        $this->assertSame($userId, (int) $audit->usuario_id);
        $this->assertSame((int) $user->sucursal_id, (int) $audit->sucursal_id);
        $this->assertStringContainsString('Cierre de sesion manual', (string) $audit->detalles);
    }

    private function createUserWithRole(string $username, string $email, string $password, int $roleId): int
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

        return (int) $userId;
    }

    private function uri(string $name, array $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
