<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PosEquipoRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DeviceAccessStatusControllerTest extends TestCase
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

        Schema::dropIfExists('pos_equipos');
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

        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 120);
            $table->string('nombre_visible', 120)->nullable();
            $table->string('token_hash', 64)->nullable();
            $table->string('tipo_registro', 20)->default('permanente');
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->string('estado', 20)->default('activo');
            $table->dateTime('registrado_en')->nullable();
            $table->dateTime('ultimo_acceso_at')->nullable();
            $table->dateTime('ultimo_heartbeat_at')->nullable();
            $table->dateTime('eliminado_en')->nullable();
            $table->timestamps();
        });
    }

    public function test_status_returns_active_when_device_is_valid(): void
    {
        $user = $this->createUser();
        $token = 'token-status-active-abcdefghijklmnopqrstuvwxyz1234';

        $this->createEquipo([
            'codigo' => 'POS-ACTIVE',
            'nombre' => 'Caja activa',
            'token_hash' => hash('sha256', $token),
            'activo' => 1,
            'estado' => 'activo',
        ]);

        $response = $this
            ->actingAs($user)
            ->withSession(['pos_equipo_token' => $token])
            ->getJson(route('device.access.status', [], false));

        $response->assertOk();
        $response->assertJsonPath('restricted', false);
        $response->assertJsonPath('status', 'active');
    }

    public function test_status_returns_blocked_with_countdown_for_inactive_device(): void
    {
        $user = $this->createUser();
        $token = 'token-status-blocked-abcdefghijklmnopqrstuvwxyz12';

        $this->createEquipo([
            'codigo' => 'POS-BLOCKED',
            'nombre' => 'Caja bloqueada',
            'token_hash' => hash('sha256', $token),
            'activo' => 0,
            'estado' => 'bloqueado',
        ]);

        $response = $this
            ->actingAs($user)
            ->withSession(['pos_equipo_token' => $token])
            ->getJson(route('device.access.status', [], false));

        $response->assertStatus(423);
        $response->assertJsonPath('restricted', true);
        $response->assertJsonPath('status', 'blocked');
        $response->assertJsonPath('countdown', 10);
    }

    public function test_status_returns_deleted_after_equipo_was_removed(): void
    {
        $user = $this->createUser();
        $token = 'token-status-deleted-abcdefghijklmnopqrstuvwxyz12';
        $equipoId = $this->createEquipo([
            'codigo' => 'POS-DELETED',
            'nombre' => 'Caja eliminada',
            'token_hash' => hash('sha256', $token),
            'activo' => 1,
            'estado' => 'activo',
        ]);

        app(PosEquipoRegistry::class)->queueAccessDirectiveForEquipo(
            $equipoId,
            'deleted',
            'Este equipo fue eliminado del registro de seguridad. La sesion se cerrara automaticamente en 10 segundos.',
            'Equipo eliminado',
            10
        );

        DB::table('pos_equipos')->where('id', '=', $equipoId)->delete();

        $response = $this
            ->actingAs($user)
            ->withSession(['pos_equipo_token' => $token])
            ->getJson(route('device.access.status', [], false));

        $response->assertStatus(423);
        $response->assertJsonPath('restricted', true);
        $response->assertJsonPath('status', 'deleted');
        $response->assertJsonPath('countdown', 10);
    }

    private function createUser(): User
    {
        return User::create([
            'username' => 'monitor_' . substr(md5((string) microtime(true)), 0, 6),
            'email' => 'monitor' . substr(md5((string) random_int(1, 999999)), 0, 6) . '@example.test',
            'password_hash' => Hash::make('secret123'),
            'first_name' => 'Monitor',
            'last_name' => 'Equipo',
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEquipo(array $overrides = []): int
    {
        return (int) DB::table('pos_equipos')->insertGetId(array_merge([
            'codigo' => 'POS-' . substr(md5((string) microtime(true)), 0, 6),
            'nombre' => 'Equipo BIS',
            'nombre_visible' => null,
            'token_hash' => null,
            'tipo_registro' => 'permanente',
            'sucursal_id' => 1,
            'activo' => 1,
            'estado' => 'activo',
            'registrado_en' => now(),
            'ultimo_acceso_at' => now(),
            'ultimo_heartbeat_at' => now(),
            'eliminado_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
