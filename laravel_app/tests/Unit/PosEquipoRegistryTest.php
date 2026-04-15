<?php

namespace Tests\Unit;

use App\Support\PosEquipoRegistry;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;

class PosEquipoRegistryTest extends TestCase
{
    public function test_extract_token_prefers_session_over_cookie(): void
    {
        $request = Request::create('/registro-equipo', 'POST');
        $request->cookies->set('pos_equipo_token', 'cookie-token-abcdefghijklmnopqrstuvwxyz');

        $session = new Store('test', new ArraySessionHandler(10));
        $session->start();
        $session->put('pos_equipo_token', 'session-token-abcdefghijklmnopqrstuvwxyz');
        $request->setLaravelSession($session);

        $registry = new PosEquipoRegistry();

        $this->assertSame(
            'session-token-abcdefghijklmnopqrstuvwxyz',
            $registry->extractToken($request)
        );
    }

    public function test_extract_token_returns_cookie_when_session_token_is_missing(): void
    {
        $request = Request::create('/registro-equipo', 'POST');
        $request->cookies->set('pos_equipo_token', 'cookie-token-abcdefghijklmnopqrstuvwxyz');

        $session = new Store('test', new ArraySessionHandler(10));
        $session->start();
        $request->setLaravelSession($session);

        $registry = new PosEquipoRegistry();

        $this->assertSame(
            'cookie-token-abcdefghijklmnopqrstuvwxyz',
            $registry->extractToken($request)
        );
    }
}
