<?php

namespace Tests\Feature;

use App\Http\Controllers\Configuracion\CuentaFinancieraController;
use App\Models\CuentaFinanciera;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CuentaFinancieraControllerTest extends TestCase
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

        foreach ([
            'tasas_cambio',
            'cuentas_financieras_movimientos',
            'cuenta_financiera_metodo_pago',
            'metodos_pago',
            'cuentas_financieras',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createFeatureTables(): void
    {
        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->id();
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6);
            $table->date('fecha')->nullable();
            $table->boolean('aprobado')->default(true);
        });

        Schema::create('cuentas_financieras', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('institucion', 120)->nullable();
            $table->string('tipo_cuenta', 30)->default('corriente');
            $table->string('moneda', 10)->default('VES');
            $table->string('titular', 160)->nullable();
            $table->string('documento_titular', 40)->nullable();
            $table->string('numero_cuenta', 80)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('email', 180)->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('saldo_inicial', 18, 2)->default(0);
            $table->decimal('saldo_actual', 18, 2)->default(0);
            $table->boolean('permite_saldo_negativo')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('metodos_pago', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 80);
            $table->string('tipo', 20)->default('transferencia');
            $table->string('moneda', 10)->default('VES');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cuenta_financiera_metodo_pago', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cuenta_financiera_id');
            $table->unsignedBigInteger('metodo_pago_id');
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('es_predeterminada')->default(false);
            $table->timestamps();
        });

        Schema::create('cuentas_financieras_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cuenta_financiera_id');
            $table->unsignedBigInteger('nota_credito_debito_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo_registro', 40)->default('ajuste_manual');
            $table->string('naturaleza', 20);
            $table->string('moneda', 10)->default('VES');
            $table->decimal('monto', 18, 2)->default(0);
            $table->decimal('monto_usd', 18, 2)->default(0);
            $table->decimal('monto_ves', 18, 2)->default(0);
            $table->decimal('tasa_ves', 18, 6)->nullable();
            $table->decimal('saldo_anterior', 18, 2)->default(0);
            $table->decimal('saldo_resultante', 18, 2)->default(0);
            $table->string('referencia', 80)->nullable();
            $table->string('descripcion', 190)->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->timestamps();
        });

        DB::table('tasas_cambio')->insert([
            'moneda_origen' => 'USD',
            'moneda_destino' => 'VES',
            'valor' => 36.50,
            'fecha' => '2026-04-08',
            'aprobado' => 1,
        ]);
    }

    public function test_list_returns_unavailable_payload_when_feature_tables_are_missing(): void
    {
        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->list(Request::create('/configuracion/cuentas-financieras/lista', 'GET', [
            'q' => 'Banco',
        ]));

        $payload = $response->getData(true);

        $this->assertFalse($payload['meta']['available'] ?? true);
        $this->assertSame('Banco', $payload['filters']['q'] ?? null);
        $this->assertSame([], $payload['rows'] ?? null);
        $this->assertSame(1, $payload['pagination']['current_page'] ?? null);
    }

    public function test_options_returns_empty_payload_when_feature_tables_are_missing(): void
    {
        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->options();

        $payload = $response->getData(true);

        $this->assertFalse($payload['meta']['available'] ?? true);
        $this->assertSame([['value' => 'VES', 'label' => 'VES']], $payload['meta']['currencies'] ?? null);
        $this->assertSame([], $payload['rows'] ?? null);
    }

    public function test_options_include_registered_rate_currencies_even_when_feature_tables_are_missing(): void
    {
        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6)->default(1);
            $table->boolean('aprobado')->default(true);
            $table->date('fecha')->nullable();
        });

        DB::table('tasas_cambio')->insert([
            [
                'moneda_origen' => 'usd',
                'moneda_destino' => 'ves',
                'valor' => 36.52,
                'aprobado' => 1,
                'fecha' => '2026-04-08',
            ],
            [
                'moneda_origen' => 'EUR',
                'moneda_destino' => 'VES',
                'valor' => 40.15,
                'aprobado' => 1,
                'fecha' => '2026-04-08',
            ],
        ]);

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->options();

        $payload = $response->getData(true);

        $this->assertSame([
            ['value' => 'VES', 'label' => 'VES'],
            ['value' => 'EUR', 'label' => 'EUR'],
            ['value' => 'USD', 'label' => 'USD'],
        ], $payload['meta']['currencies'] ?? null);
    }

    public function test_store_returns_conflict_when_feature_tables_are_missing(): void
    {
        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Banco principal',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
        ]));

        $payload = $response->getData(true);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertFalse($payload['ok'] ?? true);
        $this->assertStringContainsString('migraciones', strtolower((string) ($payload['message'] ?? '')));
    }

    public function test_store_accepts_decimal_comma_for_initial_balance(): void
    {
        $this->createFeatureTables();

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Banco principal',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => '1,00',
            'activo' => '1',
        ]));

        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($payload['ok'] ?? false);
        $this->assertDatabaseHas('cuentas_financieras', [
            'nombre' => 'Banco principal',
            'saldo_inicial' => 1.00,
        ], 'sqlite');
    }

    public function test_store_accepts_checkbox_on_for_boolean_fields(): void
    {
        $this->createFeatureTables();

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Caja temporal',
            'tipo_cuenta' => 'caja',
            'moneda' => 'VES',
            'saldo_inicial' => '0',
            'permite_saldo_negativo' => 'on',
            'activo' => 'on',
        ]));

        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($payload['ok'] ?? false);
        $this->assertDatabaseHas('cuentas_financieras', [
            'nombre' => 'Caja temporal',
            'permite_saldo_negativo' => 1,
            'activo' => 1,
        ], 'sqlite');
    }

    public function test_store_persists_usd_account_with_matching_usd_payment_methods(): void
    {
        $this->createFeatureTables();

        DB::table('metodos_pago')->insert([
            [
                'id' => 2,
                'nombre' => 'Efectivo USD',
                'tipo' => 'efectivo',
                'moneda' => 'USD',
                'activo' => 1,
                'created_at' => '2026-04-10 00:00:00',
                'updated_at' => '2026-04-10 00:00:00',
            ],
            [
                'id' => 6,
                'nombre' => 'Zelle',
                'tipo' => 'transferencia',
                'moneda' => 'USD',
                'activo' => 1,
                'created_at' => '2026-04-10 00:00:00',
                'updated_at' => '2026-04-10 00:00:00',
            ],
        ]);

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Caja USD',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'USD',
            'saldo_inicial' => '0',
            'activo' => '1',
            'metodos_pago' => ['2', '6'],
        ]));

        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($payload['ok'] ?? false);
        $this->assertDatabaseHas('cuentas_financieras', [
            'nombre' => 'Caja USD',
            'moneda' => 'USD',
        ], 'sqlite');
    }

    public function test_store_realigns_currency_when_ui_posts_ves_but_selected_methods_are_all_usd(): void
    {
        $this->createFeatureTables();

        DB::table('metodos_pago')->insert([
            [
                'id' => 2,
                'nombre' => 'Efectivo USD',
                'tipo' => 'efectivo',
                'moneda' => 'USD',
                'activo' => 1,
                'created_at' => '2026-04-10 00:00:00',
                'updated_at' => '2026-04-10 00:00:00',
            ],
            [
                'id' => 6,
                'nombre' => 'Zelle',
                'tipo' => 'transferencia',
                'moneda' => 'USD',
                'activo' => 1,
                'created_at' => '2026-04-10 00:00:00',
                'updated_at' => '2026-04-10 00:00:00',
            ],
        ]);

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Caja USD UI',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => '0',
            'activo' => '1',
            'metodos_pago' => ['2', '6'],
        ]));

        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($payload['ok'] ?? false);
        $this->assertDatabaseHas('cuentas_financieras', [
            'nombre' => 'Caja USD UI',
            'moneda' => 'USD',
        ], 'sqlite');
    }

    public function test_store_logs_validation_context_when_request_is_rejected(): void
    {
        $this->createFeatureTables();

        DB::table('cuentas_financieras')->insert([
            'nombre' => 'Caja General',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => 0,
            'saldo_actual' => 0,
            'permite_saldo_negativo' => 0,
            'activo' => 1,
            'created_at' => '2026-04-08 00:00:00',
            'updated_at' => '2026-04-08 00:00:00',
        ]);

        Log::spy();

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->store(Request::create('/configuracion/cuentas-financieras', 'POST', [
            'nombre' => 'Caja General',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => '1,00',
            'email' => 'tesoreria@example.com',
            'metodos_pago' => ['1', '3'],
            'activo' => '1',
        ]));

        $payload = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('Ya existe una cuenta financiera con ese nombre.', $payload['message'] ?? null);
        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $message === 'Cuenta financiera validation failed'
                    && ($context['operation'] ?? null) === 'store'
                    && ($context['payload']['nombre'] ?? null) === 'Caja General'
                    && ($context['payload']['saldo_inicial'] ?? null) === '1.00'
                    && ($context['payload']['metodos_pago'] ?? null) === [1, 3]
                    && ($context['payload']['email'] ?? null) === 't********@e******.com'
                    && ($context['errors']['nombre'][0] ?? null) === 'Ya existe una cuenta financiera con ese nombre.';
            });
    }

    public function test_destroy_force_delete_requires_confirmation_word(): void
    {
        $this->createFeatureTables();

        $account = CuentaFinanciera::query()->create([
            'nombre' => 'Cuenta temporal',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => 0,
            'saldo_actual' => 0,
            'permite_saldo_negativo' => 0,
            'activo' => 1,
        ]);

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->destroy(Request::create(
            "/configuracion/cuentas-financieras/{$account->id}",
            'DELETE',
            [
                'force_delete' => '1',
                'force_confirmation' => 'confirmar ahora',
            ]
        ), $account);

        $payload = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            'Escribe CONFIRMAR para eliminar la cuenta financiera de forma forzada.',
            $payload['message'] ?? null
        );
        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $account->id,
        ], 'sqlite');
    }

    public function test_destroy_force_delete_removes_account_and_preserves_movements(): void
    {
        $this->createFeatureTables();

        $account = CuentaFinanciera::query()->create([
            'nombre' => 'Cuenta con historial',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => 10,
            'saldo_actual' => 10,
            'permite_saldo_negativo' => 0,
            'activo' => 1,
        ]);

        DB::table('cuentas_financieras_movimientos')->insert([
            'cuenta_financiera_id' => $account->id,
            'tipo_registro' => 'saldo_inicial',
            'naturaleza' => 'credito',
            'moneda' => 'VES',
            'monto' => 10,
            'monto_usd' => 0.27,
            'monto_ves' => 10,
            'tasa_ves' => 36.50,
            'saldo_anterior' => 0,
            'saldo_resultante' => 10,
            'descripcion' => 'Movimiento historico',
            'created_at' => '2026-04-10 00:00:00',
            'updated_at' => '2026-04-10 00:00:00',
        ]);

        $controller = $this->app->make(CuentaFinancieraController::class);
        $response = $controller->destroy(Request::create(
            "/configuracion/cuentas-financieras/{$account->id}",
            'DELETE',
            [
                'force_delete' => '1',
                'force_confirmation' => 'CONFIRMAR',
            ]
        ), $account);

        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($payload['ok'] ?? false);
        $this->assertStringContainsString('sin cambios', strtolower((string) ($payload['message'] ?? '')));
        $this->assertDatabaseMissing('cuentas_financieras', [
            'id' => $account->id,
        ], 'sqlite');
        $this->assertSame(1, DB::table('cuentas_financieras_movimientos')->where('cuenta_financiera_id', $account->id)->count());
    }
}
