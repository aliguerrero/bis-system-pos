<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, string>|null
     */
    private ?array $envFileValues = null;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $appKey = trim((string) config('app.key', ''));
        if ($appKey === '') {
            $fallbackKey = $this->envFileValue('APP_KEY');
            if ($fallbackKey !== null) {
                config()->set('app.key', $fallbackKey);
            }
        }

        $this->applyRuntimeOverridesFromEnvFile();
        $this->configureRuntimeViewCompiledPath();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $request = $this->app->bound('request') ? $this->app->make('request') : null;
        if (!$request instanceof Request) {
            return;
        }

        $this->synchronizeRuntimeSessionCookieSettings($request);
    }

    private function applyRuntimeOverridesFromEnvFile(): void
    {
        $this->setIfEnvPresent('APP_NAME', 'app.name');
        $this->setIfEnvPresent('APP_URL', 'app.url');

        $dbConnection = $this->envFileValue('DB_CONNECTION');
        if ($dbConnection !== null) {
            config()->set('database.default', $dbConnection);
        }

        $this->setIfEnvPresent('DB_URL', 'database.connections.mysql.url');
        $this->setIfEnvPresent('DB_HOST', 'database.connections.mysql.host');
        $this->setIfEnvPresent('DB_PORT', 'database.connections.mysql.port');
        $this->setIfEnvPresent('DB_DATABASE', 'database.connections.mysql.database');
        $this->setIfEnvPresent('DB_USERNAME', 'database.connections.mysql.username');
        $this->setIfEnvPresent('DB_PASSWORD', 'database.connections.mysql.password');

        $sessionDriver = $this->envFileValue('SESSION_DRIVER');
        if ($sessionDriver !== null) {
            config()->set('session.driver', $sessionDriver);
        }

        $this->setIntegerIfEnvPresent('SESSION_LIFETIME', 'session.lifetime');
        $this->setIfEnvPresent('SESSION_EXPIRE_ON_CLOSE', 'session.expire_on_close');
        $this->setIfEnvPresent('SESSION_ENCRYPT', 'session.encrypt');
        $this->setIfEnvPresent('SESSION_CONNECTION', 'session.connection');
        $this->setIfEnvPresent('SESSION_TABLE', 'session.table');
        $this->setIfEnvPresent('SESSION_STORE', 'session.store');
        $this->setIfEnvPresent('SESSION_COOKIE', 'session.cookie');
        $this->setIfEnvPresent('SESSION_PATH', 'session.path');
        $this->setIfEnvPresent('SESSION_DOMAIN', 'session.domain');
        $this->setIfEnvPresent('SESSION_SECURE_COOKIE', 'session.secure');
        $this->setIfEnvPresent('SESSION_HTTP_ONLY', 'session.http_only');
        $this->setIfEnvPresent('SESSION_SAME_SITE', 'session.same_site');
        $this->setIfEnvPresent('SESSION_PARTITIONED_COOKIE', 'session.partitioned');
    }

    private function setIfEnvPresent(string $envKey, string $configKey): void
    {
        $value = $this->envFileValue($envKey);
        if ($value !== null) {
            config()->set($configKey, $this->normalizeEnvLiteral($value));
        }
    }

    private function setIntegerIfEnvPresent(string $envKey, string $configKey): void
    {
        $value = $this->envFileValue($envKey);
        if ($value === null) {
            return;
        }

        if (is_numeric($value)) {
            config()->set($configKey, (int) $value);
        }
    }

    private function envFileValue(string $key): ?string
    {
        $values = $this->loadEnvFileValues();
        if ($values === []) {
            return null;
        }

        return $values[$key] ?? null;
    }

    private function normalizeEnvLiteral(string $value): mixed
    {
        $normalized = strtolower($value);

        return match ($normalized) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'empty', '(empty)' => '',
            'null', '(null)' => null,
            default => $value,
        };
    }

    private function synchronizeRuntimeSessionCookieSettings(Request $request): void
    {
        $baseUrl = trim((string) $request->getBaseUrl());
        $cookiePath = $baseUrl === '' ? '/' : rtrim($baseUrl, '/');
        if ($cookiePath === '') {
            $cookiePath = '/';
        }

        config()->set('session.path', $cookiePath);
        config()->set('session.secure', $request->isSecure());

        $configuredDomain = config('session.domain');
        if (!is_string($configuredDomain)) {
            return;
        }

        $configuredDomain = ltrim(trim($configuredDomain), '.');
        if ($configuredDomain === '') {
            return;
        }

        $requestHost = ltrim(trim((string) $request->getHost()), '.');
        if ($requestHost === '') {
            config()->set('session.domain', null);
            return;
        }

        $matchesHost = $requestHost === $configuredDomain
            || str_ends_with($requestHost, '.' . $configuredDomain);

        if (!$matchesHost) {
            config()->set('session.domain', null);
        }
    }

    private function configureRuntimeViewCompiledPath(): void
    {
        $configuredPath = $this->envFileValue('VIEW_COMPILED_PATH');
        $candidates = [];

        if (is_string($configuredPath) && trim($configuredPath) !== '') {
            $candidates[] = trim($configuredPath);
        }

        $storageCompiled = storage_path('framework/views');
        $runtimeCompiled = $this->runtimeBladeCompiledPath();

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates[] = $runtimeCompiled;
            $candidates[] = $storageCompiled;
        } else {
            $candidates[] = $storageCompiled;
            $candidates[] = $runtimeCompiled;
        }

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $normalized = $this->ensureCompiledViewDirectory($candidate);
            if ($normalized !== null) {
                config()->set('view.compiled', $normalized);
                return;
            }
        }
    }

    private function runtimeBladeCompiledPath(): string
    {
        $baseHash = substr(sha1((string) base_path()), 0, 12);
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app_bis_blade_' . $baseHash;
    }

    private function ensureCompiledViewDirectory(string $path): ?string
    {
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($path));
        if ($normalized === '') {
            return null;
        }

        if (!is_dir($normalized) && !@mkdir($normalized, 0775, true) && !is_dir($normalized)) {
            return null;
        }

        if (!is_writable($normalized)) {
            return null;
        }

        return $normalized;
    }

    /**
     * @return array<string, string>
     */
    private function loadEnvFileValues(): array
    {
        if (is_array($this->envFileValues)) {
            return $this->envFileValues;
        }

        $envPath = base_path('.env');
        if (!is_file($envPath) || !is_readable($envPath)) {
            $this->envFileValues = [];
            return $this->envFileValues;
        }

        $lines = @file($envPath, FILE_IGNORE_NEW_LINES);
        if (!is_array($lines)) {
            $this->envFileValues = [];
            return $this->envFileValues;
        }

        $values = [];
        foreach ($lines as $line) {
            $trimmed = trim((string) $line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $separator = strpos($trimmed, '=');
            if ($separator === false) {
                continue;
            }

            $envKey = trim(substr($trimmed, 0, $separator));
            if ($envKey === '') {
                continue;
            }

            $value = trim(substr($trimmed, $separator + 1));
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $values[$envKey] = $value;
        }

        $this->envFileValues = $values;
        return $this->envFileValues;
    }
}
