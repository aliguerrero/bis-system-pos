<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Support\PosEquipoRegistry;
use App\Support\UserAccessService;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

class EnsureDeviceIsRegisteredTest extends TestCase
{
    public function test_bootstrap_pending_retries_once_before_returning_to_registration(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('extractToken')
            ->willReturn(null);

        $userAccess = $this->createStub(UserAccessService::class);
        $middleware = new EnsureDeviceIsRegistered($registry, $userAccess);
        $request = Request::create('http://localhost/ventas', 'GET');
        $request->setLaravelSession($this->makeSession([
            'device_registration_bootstrap_pending' => true,
            'pos_equipo_token' => 'session-token-abcdefghijklmnopqrstuvwxyz',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/ventas?_device_bootstrap_retry=1', $response->headers->get('Location'));
        $this->assertFalse($request->session()->has('device_registration_bootstrap_pending'));
        $this->assertSame(
            'session-token-abcdefghijklmnopqrstuvwxyz',
            $request->session()->get('pos_equipo_token')
        );
    }

    public function test_retry_failure_returns_to_registration_and_clears_device_session(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('extractToken')
            ->willReturn(null);

        $userAccess = $this->createStub(UserAccessService::class);
        $middleware = new EnsureDeviceIsRegistered($registry, $userAccess);
        $request = Request::create('http://localhost/ventas?_device_bootstrap_retry=1', 'GET');
        $request->setLaravelSession($this->makeSession([
            'pos_equipo_token' => 'session-token-abcdefghijklmnopqrstuvwxyz',
            'pos_equipo_modo' => 'permanente',
            'pos_equipo_nombre' => 'Caja movil',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('device.register'), $response->headers->get('Location'));
        $this->assertTrue((bool) $request->session()->get('device_registration_pending'));
        $this->assertFalse($request->session()->has('pos_equipo_token'));
        $this->assertFalse($request->session()->has('pos_equipo_modo'));
        $this->assertFalse($request->session()->has('pos_equipo_nombre'));
    }

    public function test_delivery_user_bypasses_pos_device_registration(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry->expects($this->never())->method('extractToken');

        $userAccess = $this->createMock(UserAccessService::class);
        $userAccess
            ->expects($this->once())
            ->method('resolveRoleNames')
            ->with(7)
            ->willReturn(['delivery']);
        $userAccess
            ->expects($this->once())
            ->method('requiresRegisteredDevice')
            ->with(['delivery'])
            ->willReturn(false);

        $middleware = new EnsureDeviceIsRegistered($registry, $userAccess);
        $request = Request::create('http://localhost/tienda-online/delivery/panel', 'GET');
        $request->setUserResolver(static fn () => (object) ['id' => 7]);
        $request->setLaravelSession($this->makeSession([
            'device_registration_pending' => true,
            'device_registration_passkey' => 'test-passkey',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($request->session()->has('device_registration_pending'));
        $this->assertFalse($request->session()->has('device_registration_passkey'));
    }

    public function test_blocked_device_continues_request_to_render_security_lock(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('extractToken')
            ->willReturn('token-abcdefghijklmnopqrstuvwxyz123456');
        $registry
            ->expects($this->once())
            ->method('resolve')
            ->willReturn(null);
        $registry
            ->expects($this->once())
            ->method('resolveAccessDirective')
            ->willReturn([
                'status' => 'blocked',
                'title' => 'Equipo bloqueado',
                'message' => 'Sesion forzada por seguridad.',
                'countdown' => 10,
            ]);

        $userAccess = $this->createStub(UserAccessService::class);
        $middleware = new EnsureDeviceIsRegistered($registry, $userAccess);
        $request = Request::create('http://localhost/ventas', 'GET');
        $request->setLaravelSession($this->makeSession([
            'device_registration_pending' => true,
            'device_registration_passkey' => 'test-passkey',
            'pos_equipo_token' => 'token-abcdefghijklmnopqrstuvwxyz123456',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($request->session()->has('device_registration_pending'));
        $this->assertFalse($request->session()->has('device_registration_passkey'));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function makeSession(array $values = []): Store
    {
        $session = new Store('test', new ArraySessionHandler(10));
        $session->start();

        foreach ($values as $key => $value) {
            $session->put($key, $value);
        }

        return $session;
    }
}
