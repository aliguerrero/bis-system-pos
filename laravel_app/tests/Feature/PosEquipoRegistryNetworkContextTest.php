<?php

namespace Tests\Feature;

use App\Support\PosEquipoRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosEquipoRegistryNetworkContextTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'app.pos_strict_single_session' => false,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::dropIfExists('pos_equipos');
        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40);
            $table->string('nombre', 120);
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->string('tipo_registro', 20)->default('permanente');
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
    }

    public function test_resolve_refreshes_lan_ip_when_device_network_changes(): void
    {
        $token = 'token-pos-abcdefghijklmnopqrstuvwxyz123456';
        $equipoId = $this->createEquipo($token, [
            'ip_ultima' => '192.168.0.10',
            'meta_json' => json_encode(['screen' => 'Ventas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $request = $this->makeRequest($token, [
            'HTTP_HOST' => 'localhost',
            'HTTP_USER_AGENT' => 'POS QA/1.0',
            'REMOTE_ADDR' => '192.168.1.44',
        ]);

        $registry = new PosEquipoRegistry();
        $equipo = $registry->resolve($request);

        $this->assertNotNull($equipo);
        $this->assertSame($equipoId, $equipo['id']);
        $this->assertSame('192.168.1.44', $equipo['ip_ultima']);

        $meta = json_decode((string) DB::table('pos_equipos')->where('id', '=', $equipoId)->value('meta_json'), true);
        $this->assertIsArray($meta);
        $this->assertSame('Ventas', $meta['screen'] ?? null);
        $this->assertSame('192.168.1.44', $meta['network']['best_ip'] ?? null);
        $this->assertSame('LAN', $meta['network']['source_label'] ?? null);
    }

    public function test_resolve_prefers_tailscale_ip_when_tailnet_headers_are_present(): void
    {
        $token = 'token-pos-abcdefghijklmnopqrstuvwxyz654321';
        $equipoId = $this->createEquipo($token, [
            'ip_ultima' => '192.168.0.20',
        ]);

        $request = $this->makeRequest($token, [
            'HTTP_HOST' => 'caja-central.ts.net',
            'HTTP_USER_AGENT' => 'POS QA/1.0',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '100.88.77.66, 127.0.0.1',
            'HTTP_X_TAILSCALE_USER_LOGIN' => 'caja@example.test',
        ]);

        $registry = new PosEquipoRegistry();
        $equipo = $registry->resolve($request);

        $this->assertNotNull($equipo);
        $this->assertSame($equipoId, $equipo['id']);
        $this->assertSame('100.88.77.66', $equipo['ip_ultima']);

        $meta = json_decode((string) DB::table('pos_equipos')->where('id', '=', $equipoId)->value('meta_json'), true);
        $this->assertIsArray($meta);
        $this->assertTrue((bool) ($meta['network']['tailnet_context'] ?? false));
        $this->assertSame('100.88.77.66', $meta['network']['tailnet_ip'] ?? null);
        $this->assertSame('Tailnet', $meta['network']['source_label'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEquipo(string $token, array $overrides = []): int
    {
        return (int) DB::table('pos_equipos')->insertGetId(array_merge([
            'codigo' => 'POS-' . substr(md5($token), 0, 6),
            'nombre' => 'Caja de prueba',
            'sucursal_id' => 1,
            'token_hash' => hash('sha256', $token),
            'dispositivo' => 'POS QA/1.0',
            'plataforma' => 'Windows',
            'navegador' => 'Chrome',
            'host_hint' => 'localhost',
            'ip_ultima' => null,
            'tipo_registro' => PosEquipoRegistry::MODE_PERMANENTE,
            'activo' => 1,
            'estado' => 'activo',
            'registrado_en' => now(),
            'ultimo_acceso_at' => now()->subMinutes(5),
            'ultimo_heartbeat_at' => now()->subMinutes(5),
            'eliminado_en' => null,
            'meta_json' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, string>  $server
     */
    private function makeRequest(string $token, array $server): Request
    {
        $request = Request::create('/ventas', 'GET', [], [], [], array_merge([
            'HTTP_X_POS_EQUIPO' => $token,
        ], $server));

        $session = new Store('test', new ArraySessionHandler(10));
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }
}
