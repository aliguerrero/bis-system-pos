<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Tests\TestCase;

class AppServiceProviderSessionConfigTest extends TestCase
{
    public function test_boot_normalizes_session_cookie_settings_for_root_http_host(): void
    {
        config()->set('session.path', '/app_bis/laravel_app/public');
        config()->set('session.secure', true);
        config()->set('session.domain', 'ali-guerrero.tail325621.ts.net');

        $request = new class('proyectowebtest.page.gd', '', false) extends Request
        {
            public function __construct(
                private readonly string $runtimeHost,
                private readonly string $runtimeBaseUrl,
                private readonly bool $runtimeSecure
            ) {
            }

            public function getHost(): string
            {
                return $this->runtimeHost;
            }

            public function getBaseUrl(): string
            {
                return $this->runtimeBaseUrl;
            }

            public function isSecure(): bool
            {
                return $this->runtimeSecure;
            }
        };

        $this->app->instance('request', $request);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertSame('/', config('session.path'));
        $this->assertFalse((bool) config('session.secure'));
        $this->assertNull(config('session.domain'));
    }

    public function test_boot_keeps_matching_domain_and_subdirectory_cookie_path(): void
    {
        config()->set('session.path', '/');
        config()->set('session.secure', false);
        config()->set('session.domain', 'page.gd');

        $request = new class('proyectowebtest.page.gd', '/app_bis/laravel_app/public', true) extends Request
        {
            public function __construct(
                private readonly string $runtimeHost,
                private readonly string $runtimeBaseUrl,
                private readonly bool $runtimeSecure
            ) {
            }

            public function getHost(): string
            {
                return $this->runtimeHost;
            }

            public function getBaseUrl(): string
            {
                return $this->runtimeBaseUrl;
            }

            public function isSecure(): bool
            {
                return $this->runtimeSecure;
            }
        };

        $this->app->instance('request', $request);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertSame('/app_bis/laravel_app/public', config('session.path'));
        $this->assertTrue((bool) config('session.secure'));
        $this->assertSame('page.gd', config('session.domain'));
    }

    public function test_register_sets_runtime_compiled_view_directory(): void
    {
        config()->set('view.compiled', null);

        $provider = new AppServiceProvider($this->app);
        $provider->register();

        $compiledPath = config('view.compiled');

        $this->assertIsString($compiledPath);
        $this->assertNotSame('', $compiledPath);
        $this->assertDirectoryExists($compiledPath);
    }
}
