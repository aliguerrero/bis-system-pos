<?php

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Tests\TestCase;

class LoginFormActionTest extends TestCase
{
    public function test_login_form_uses_same_origin_path_action_when_app_url_points_to_tailnet_host(): void
    {
        config([
            'app.url' => 'https://ali-guerrero.tail325621.ts.net/app_bis',
        ]);

        $kernel = $this->app->make(Kernel::class);
        $request = Request::create('/login', 'GET', [], [], [], [
            'HTTP_HOST' => 'localhost',
            'HTTPS' => 'off',
        ]);

        $response = $kernel->handle($request);
        $content = $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('action="/login"', $content);
        $this->assertStringNotContainsString('https://ali-guerrero.tail325621.ts.net/app_bis/login', $content);

        $kernel->terminate($request, $response);
    }
}
