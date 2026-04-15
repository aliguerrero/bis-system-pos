<?php

namespace Tests\Feature;

use App\Support\PosEquipoRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosEquipoStrictSessionLockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'app.pos_strict_single_session' => true,
            'app.pos_device_session_lock_seconds' => 420,
            'cache.default' => 'array',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::dropIfExists('pos_equipos');
        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40);
            $table->string('nombre', 120);
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->boolean('activo')->default(true);
        });
    }

    public function test_same_browser_can_reuse_strict_lock_after_session_regeneration(): void
    {
        $token = 'token-pos-abcdefghijklmnopqrstuvwxyz123456';
        $equipoId = $this->createEquipo($token);
        $cacheKey = 'pos_equipo_session_lock:' . $equipoId;

        Cache::put($cacheKey, [
            'session_id' => 'old-session-id',
            'updated_at' => time(),
            'ip' => '127.0.0.1',
            'ua_hash' => hash('sha256', 'Browser QA/1.0'),
        ], now()->addMinutes(10));

        $request = $this->makeRequest(
            token: $token,
            sessionId: 'new-session-id',
            userAgent: 'Browser QA/1.0',
            ip: '127.0.0.1'
        );

        $registry = new PosEquipoRegistry();
        $equipo = $registry->resolve($request);

        $this->assertNotNull($equipo);
        $this->assertSame($equipoId, $equipo['id']);
        $this->assertFalse((bool) $request->attributes->get('pos_equipo_session_conflict', false));
        $this->assertSame($request->session()->getId(), Cache::get($cacheKey)['session_id'] ?? null);
    }

    public function test_different_browser_stays_blocked_when_lock_is_fresh(): void
    {
        $token = 'token-pos-abcdefghijklmnopqrstuvwxyz654321';
        $equipoId = $this->createEquipo($token);
        $cacheKey = 'pos_equipo_session_lock:' . $equipoId;

        Cache::put($cacheKey, [
            'session_id' => 'old-session-id',
            'updated_at' => time(),
            'ip' => '127.0.0.1',
            'ua_hash' => hash('sha256', 'Browser QA/1.0'),
        ], now()->addMinutes(10));

        $request = $this->makeRequest(
            token: $token,
            sessionId: 'new-session-id',
            userAgent: 'Another Browser/5.0',
            ip: '127.0.0.1'
        );

        $registry = new PosEquipoRegistry();
        $equipo = $registry->resolve($request);

        $this->assertNull($equipo);
        $this->assertTrue((bool) $request->attributes->get('pos_equipo_session_conflict', false));
        $this->assertSame($equipoId, (int) $request->attributes->get('pos_equipo_session_conflict_equipo_id'));
        $this->assertSame('old-session-id', Cache::get($cacheKey)['session_id'] ?? null);
    }

    private function createEquipo(string $token): int
    {
        return (int) DB::table('pos_equipos')
            ->insertGetId([
                'codigo' => 'POS-TEST',
                'nombre' => 'Caja de prueba',
                'sucursal_id' => 3,
                'token_hash' => hash('sha256', $token),
                'activo' => 1,
            ]);
    }

    private function makeRequest(string $token, string $sessionId, string $userAgent, string $ip): Request
    {
        $request = Request::create('http://localhost/ventas', 'GET', [], [
            'pos_equipo_token' => $token,
        ], [], [
            'HTTP_HOST' => 'localhost',
            'HTTP_USER_AGENT' => $userAgent,
            'REMOTE_ADDR' => $ip,
        ]);

        $session = new Store('test', new ArraySessionHandler(10));
        $session->setId($sessionId);
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }
}
