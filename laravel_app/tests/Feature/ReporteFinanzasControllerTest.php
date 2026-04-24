<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ReporteFinanzasControllerTest extends TestCase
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
        Carbon::setTestNow('2026-04-21 11:30:00');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach ([
            'igtf_movimientos',
            'pagos',
            'ventas',
            'tasas_cambio',
            'metodos_pago',
            'cuentas_financieras_movimientos',
            'notas_credito_debito',
            'cuentas_financieras',
            'empresa_configuraciones',
            'user_roles',
            'roles',
            'sucursales',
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

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('nombre', 60)->unique();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('role_id');
            $table->dateTime('assigned_at')->nullable();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('empresa_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('razon_social', 150)->nullable();
            $table->string('documento_fiscal', 60)->nullable();
            $table->string('telefono_principal', 60)->nullable();
            $table->string('telefono_secundario', 60)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('sitio_web', 150)->nullable();
            $table->string('ciudad', 120)->nullable();
            $table->string('estado_region', 120)->nullable();
            $table->string('pais', 120)->nullable();
            $table->string('slogan', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->text('direccion_fiscal')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cuentas_financieras', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 150);
            $table->string('institucion', 150)->nullable();
            $table->string('tipo_cuenta', 50)->nullable();
            $table->string('moneda', 12)->default('VES');
            $table->string('titular', 150)->nullable();
            $table->string('documento_titular', 80)->nullable();
            $table->string('numero_cuenta', 120)->nullable();
            $table->string('telefono', 80)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('saldo_inicial', 14, 2)->default(0);
            $table->decimal('saldo_actual', 14, 2)->default(0);
            $table->boolean('permite_saldo_negativo')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('notas_credito_debito', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 80)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('documento_fiscal_id')->nullable();
            $table->unsignedBigInteger('original_documento_id')->nullable();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('cuenta_financiera_id')->nullable();
            $table->unsignedBigInteger('metodo_pago_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo', 20)->default('credito');
            $table->string('estado', 30)->default('registrada');
            $table->string('categoria', 60)->nullable();
            $table->string('tercero', 160)->nullable();
            $table->string('referencia', 120)->nullable();
            $table->string('motivo', 255)->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('monto', 14, 2)->default(0);
            $table->string('moneda', 12)->default('VES');
            $table->decimal('monto_usd', 14, 2)->nullable();
            $table->decimal('monto_ves', 14, 2)->nullable();
            $table->decimal('tasa_ves', 14, 6)->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->dateTime('anulada_en')->nullable();
            $table->dateTime('creado_en')->nullable();
            $table->timestamps();
        });

        Schema::create('cuentas_financieras_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cuenta_financiera_id');
            $table->unsignedBigInteger('nota_credito_debito_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo_registro', 60)->nullable();
            $table->string('naturaleza', 20)->default('credito');
            $table->string('moneda', 12)->default('VES');
            $table->decimal('monto', 14, 2)->default(0);
            $table->decimal('monto_usd', 14, 2)->nullable();
            $table->decimal('monto_ves', 14, 2)->nullable();
            $table->decimal('tasa_ves', 14, 6)->nullable();
            $table->decimal('saldo_anterior', 14, 2)->default(0);
            $table->decimal('saldo_resultante', 14, 2)->default(0);
            $table->string('referencia', 120)->nullable();
            $table->text('descripcion')->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->timestamps();
        });

        Schema::create('metodos_pago', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('tipo', 50)->nullable();
            $table->string('moneda', 12)->default('VES');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->id();
            $table->string('moneda_origen', 12);
            $table->string('moneda_destino', 12);
            $table->decimal('valor', 14, 6);
            $table->string('fuente', 120)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->boolean('aprobado')->default(true);
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('documento_numero', 80)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->decimal('total', 14, 2)->default(0);
            $table->string('moneda', 12)->default('VES');
            $table->string('estado', 30)->default('emitida');
            $table->timestamps();
        });

        Schema::create('pagos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('metodo_pago_id')->nullable();
            $table->string('tipo_movimiento', 30)->nullable();
            $table->decimal('monto', 14, 2)->default(0);
            $table->string('moneda', 12)->default('VES');
            $table->unsignedBigInteger('tasa_id')->nullable();
            $table->decimal('tasa_valor_aplicada', 14, 6)->nullable();
            $table->string('referencia', 120)->nullable();
            $table->unsignedBigInteger('autorizado_por')->nullable();
            $table->boolean('autorizado')->default(false);
            $table->dateTime('fecha')->nullable();
            $table->timestamps();
        });

        Schema::create('igtf_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->unsignedBigInteger('regla_id')->nullable();
            $table->decimal('monto_base', 14, 2)->default(0);
            $table->decimal('porcentaje', 8, 4)->default(0);
            $table->decimal('monto_calculado', 14, 2)->default(0);
            $table->string('moneda', 12)->default('VES');
            $table->timestamps();
        });

        $this->seedFinanceData();

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_index_renders_normal_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.finanzas.index'));

        $response->assertOk();
        $response->assertViewIs('reportes.finanzas.index');
        $response->assertSee('Finanzas 360', false);
        $response->assertSee('<section class="page-hero">', false);
        $response->assertSee('reportes-finanzas-app', false);
        $response->assertDontSee('Equiv. VES', false);
        $response->assertDontSee('Equiv. USD', false);
    }

    public function test_index_renders_embed_view_without_page_hero(): void
    {
        $admin = $this->createUserWithRole('admin02', 'admin02@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.finanzas.index', ['embed' => 1]));

        $response->assertOk();
        $response->assertViewIs('reportes.finanzas.index');
        $response->assertDontSee('<section class="page-hero">', false);
        $response->assertSee('reportes-finanzas-embed-content', false);
        $response->assertSee('data-is-embed="1"', false);
    }

    public function test_options_returns_finance_filters_and_defaults(): void
    {
        $admin = $this->createUserWithRole('admin03', 'admin03@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson($this->uri('reportes.finanzas.options'));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data.sucursales')
            ->assertJsonPath('data.allow_all_branches', true)
            ->assertJsonPath('data.defaults.sucursal_id', 'all')
            ->assertJsonPath('data.cuentas.0.label', 'Banco USD | USD')
            ->assertJsonPath('data.metodos.0.label', 'Efectivo | VES')
            ->assertJsonPath('data.naturalezas.0.value', 'credito');
    }

    public function test_dashboard_returns_finance_summary_charts_rankings_and_avoids_false_zero_equivalents(): void
    {
        $admin = $this->createUserWithRole('admin04', 'admin04@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson($this->uri('reportes.finanzas.dashboard', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.summary.active_accounts', 2)
            ->assertJsonPath('data.summary.balance_total_label', '50,00 USD / 1.200,00 VES / 0,00 USDT')
            ->assertJsonPath('data.summary.income_total_label', '12,00 USD / 400,00 VES')
            ->assertJsonPath('data.summary.income_total_alternate_label', '1.000,00 VES')
            ->assertJsonPath('data.summary.payments_count', 2)
            ->assertJsonPath('data.charts.daily.points.0.count', 1)
            ->assertJsonPath('data.rankings.accounts.items.0.label', 'Caja Principal')
            ->assertJsonPath('data.rankings.methods.items.0.label', 'Zelle');

        $balancesByCurrency = collect(data_get($response->json(), 'data.summary.balance_by_currency', []))->keyBy('currency');
        $this->assertSame('2.500,00 VES', data_get($balancesByCurrency->get('USD'), 'total_ves_equivalent_label'));
        $this->assertTrue((bool) data_get($balancesByCurrency->get('USD'), 'total_ves_equivalent_available'));
        $this->assertSame('24,00 USD', data_get($balancesByCurrency->get('VES'), 'total_alternate_equivalent_label'));

        $accountRanking = collect(data_get($response->json(), 'data.rankings.accounts.items', []))->keyBy('label');
        $this->assertSame('2.500,00 VES', data_get($accountRanking->get('Banco USD'), 'equivalent_ves_label'));
        $this->assertSame('24,00 USD', data_get($accountRanking->get('Caja Principal'), 'alternate_equivalent_label'));
        $this->assertSame('2.500,00 VES', data_get($accountRanking->get('Banco USD'), 'alternate_equivalent_label'));

        $usdDebit = $this->actingAs($admin)->getJson($this->uri('reportes.finanzas.dashboard', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
            'moneda' => 'USD',
            'naturaleza' => 'debito',
        ]));

        $usdDebit
            ->assertOk()
            ->assertJsonPath('data.summary.expense_total_label', '10,00 USD')
            ->assertJsonPath('data.charts.nature.points.1.value_label', '10,00 USD');
    }

    public function test_list_respects_branch_scope_and_excludes_unauthorized_payments(): void
    {
        $cashier = $this->createUserWithRole('cash01', 'cash01@example.test', 2, 1, 'Caja', 'Uno');

        $response = $this->actingAs($cashier)->getJson($this->uri('reportes.finanzas.list', [
            'sucursal_id' => 2,
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
            'page' => 1,
            'per_page' => 25,
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('meta.filters.sucursal_id', 1)
            ->assertJsonPath('meta.total', 3);

        $references = collect($response->json('rows'))->pluck('reference')->all();
        $this->assertContains('PAGO-001', $references);
        $this->assertNotContains('NO-AUTORIZADO', $references);

        $rows = collect($response->json('rows'))->keyBy('reference');
        $this->assertSame('6,00 USD', data_get($rows->get('PAGO-001'), 'amount_alternate_equivalent_label'));
        $this->assertSame('2,00 USD', data_get($rows->get('AJ-001'), 'amount_alternate_equivalent_label'));
    }

    public function test_preview_renders_professional_a4_template_with_company_data(): void
    {
        $admin = $this->createUserWithRole('admin05', 'admin05@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.finanzas.preview', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response->assertOk();
        $response->assertViewIs('reportes.finanzas.preview');
        $response->assertSee('Comercial BIS', false);
        $response->assertSee('Reporte de finanzas 360', false);
        $response->assertSee('Reporte A4 profesional', false);
        $response->assertSee('Operaciones del periodo', false);
        $response->assertDontSee('Equiv. VES', false);
        $response->assertDontSee('Equiv. USD', false);
    }

    public function test_pdf_endpoint_returns_application_pdf(): void
    {
        $admin = $this->createUserWithRole('admin06', 'admin06@example.test', 1, 1);
        $jpegDataUrl = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/2wBDAQMEBAUEBQkFBQkUDQsNFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBT/wAARCAABAAEDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD9U6KKKAP/2Q==';

        $response = $this->actingAs($admin)->postJson($this->uri('reportes.finanzas.pdf'), [
            'filename' => 'reporte-finanzas-prueba.pdf',
            'pages' => [$jpegDataUrl],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
    }

    private function seedFinanceData(): void
    {
        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'codigo' => 'IN', 'nombre' => 'Inactiva', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'cajero', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'supervisor', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('empresa_configuraciones')->insert([
            'codigo' => 'principal',
            'nombre_comercial' => 'Comercial BIS',
            'razon_social' => 'Comercial BIS C.A.',
            'documento_fiscal' => 'J-12345678-9',
            'telefono_principal' => '+58 424 5550000',
            'email' => 'finanzas@comercialbis.test',
            'sitio_web' => 'www.comercialbis.test',
            'ciudad' => 'Caracas',
            'estado_region' => 'Distrito Capital',
            'pais' => 'Venezuela',
            'slogan' => 'Control financiero con criterio.',
            'direccion_fiscal' => 'Av. Principal, Torre BIS, Piso 2.',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('cuentas_financieras')->insert([
            ['id' => 1, 'nombre' => 'Caja Principal', 'institucion' => 'Caja', 'tipo_cuenta' => 'efectivo', 'moneda' => 'VES', 'saldo_inicial' => 1000, 'saldo_actual' => 1200, 'permite_saldo_negativo' => false, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'Banco USD', 'institucion' => 'BIS Bank', 'tipo_cuenta' => 'corriente', 'moneda' => 'USD', 'saldo_inicial' => 30, 'saldo_actual' => 50, 'permite_saldo_negativo' => false, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'Wallet USDT', 'institucion' => 'Cripto', 'tipo_cuenta' => 'wallet', 'moneda' => 'USDT', 'saldo_inicial' => 0, 'saldo_actual' => 0, 'permite_saldo_negativo' => false, 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('metodos_pago')->insert([
            ['id' => 1, 'nombre' => 'Efectivo', 'tipo' => 'cash', 'moneda' => 'VES', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'Zelle', 'tipo' => 'transferencia', 'moneda' => 'USD', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'Inactivo', 'tipo' => 'otro', 'moneda' => 'VES', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('tasas_cambio')->insert([
            ['moneda_origen' => 'VES', 'moneda_destino' => 'USD', 'valor' => 0.02, 'fuente' => 'BCV', 'fecha' => now(), 'aprobado' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('notas_credito_debito')->insert([
            [
                'id' => 1,
                'codigo' => 'NCD-001',
                'sucursal_id' => 1,
                'cuenta_financiera_id' => 1,
                'metodo_pago_id' => 1,
                'tipo' => 'credito',
                'estado' => 'registrada',
                'categoria' => 'ajuste',
                'tercero' => 'Cliente Uno',
                'referencia' => 'AJ-001',
                'motivo' => 'Ajuste de caja',
                'descripcion' => 'Ingreso operativo',
                'monto' => 100,
                'moneda' => 'VES',
                'monto_usd' => 100,
                'monto_ves' => 100,
                'tasa_ves' => 50,
                'fecha_operacion' => '2026-04-05 09:00:00',
                'anulada_en' => null,
                'creado_en' => '2026-04-05 09:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'codigo' => 'NCD-002',
                'sucursal_id' => 2,
                'cuenta_financiera_id' => 2,
                'metodo_pago_id' => 2,
                'tipo' => 'debito',
                'estado' => 'anulada',
                'categoria' => 'ajuste',
                'tercero' => 'Proveedor USD',
                'referencia' => 'AJ-USD',
                'motivo' => 'Egreso USD',
                'descripcion' => 'Egreso sin equivalente VES',
                'monto' => 10,
                'moneda' => 'USD',
                'monto_usd' => 10,
                'monto_ves' => 0,
                'tasa_ves' => null,
                'fecha_operacion' => '2026-04-08 14:00:00',
                'anulada_en' => '2026-04-08 16:00:00',
                'creado_en' => '2026-04-08 14:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('cuentas_financieras_movimientos')->insert([
            [
                'id' => 1,
                'cuenta_financiera_id' => 1,
                'nota_credito_debito_id' => 1,
                'tipo_registro' => 'nota_credito',
                'naturaleza' => 'credito',
                'moneda' => 'VES',
                'monto' => 100,
                'monto_usd' => 100,
                'monto_ves' => 100,
                'tasa_ves' => 50,
                'saldo_anterior' => 1100,
                'saldo_resultante' => 1200,
                'referencia' => 'AJ-001',
                'descripcion' => 'Ingreso operativo',
                'fecha_operacion' => '2026-04-05 09:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'cuenta_financiera_id' => 2,
                'nota_credito_debito_id' => 2,
                'tipo_registro' => 'anulacion_nota',
                'naturaleza' => 'debito',
                'moneda' => 'USD',
                'monto' => 10,
                'monto_usd' => 10,
                'monto_ves' => 0,
                'tasa_ves' => null,
                'saldo_anterior' => 60,
                'saldo_resultante' => 50,
                'referencia' => 'AJ-USD',
                'descripcion' => 'Anulacion de egreso USD',
                'fecha_operacion' => '2026-04-08 16:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('ventas')->insert([
            ['id' => 1, 'sucursal_id' => 1, 'documento_numero' => 'FAC-001', 'fecha' => '2026-04-06 10:00:00', 'total' => 300, 'moneda' => 'VES', 'estado' => 'emitida', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'sucursal_id' => 2, 'documento_numero' => 'FAC-002', 'fecha' => '2026-04-07 10:00:00', 'total' => 12, 'moneda' => 'USD', 'estado' => 'emitida', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('pagos')->insert([
            ['id' => 1, 'venta_id' => 1, 'metodo_pago_id' => 1, 'tipo_movimiento' => 'pago', 'monto' => 300, 'moneda' => 'VES', 'tasa_valor_aplicada' => 50, 'referencia' => 'PAGO-001', 'autorizado_por' => 1, 'autorizado' => true, 'fecha' => '2026-04-06 10:05:00', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'venta_id' => 1, 'metodo_pago_id' => 1, 'tipo_movimiento' => 'pago', 'monto' => 999, 'moneda' => 'VES', 'tasa_valor_aplicada' => 50, 'referencia' => 'NO-AUTORIZADO', 'autorizado_por' => null, 'autorizado' => false, 'fecha' => '2026-04-06 10:10:00', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'venta_id' => 2, 'metodo_pago_id' => 2, 'tipo_movimiento' => 'pago', 'monto' => 12, 'moneda' => 'USD', 'tasa_valor_aplicada' => 50, 'referencia' => 'PAGO-USD', 'autorizado_por' => 1, 'autorizado' => true, 'fecha' => '2026-04-07 10:15:00', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('igtf_movimientos')->insert([
            ['id' => 1, 'venta_id' => 1, 'documento_id' => null, 'regla_id' => null, 'monto_base' => 300, 'porcentaje' => 3, 'monto_calculado' => 5, 'moneda' => 'VES', 'created_at' => '2026-04-06 10:06:00', 'updated_at' => now()],
        ]);
    }

    private function createUserWithRole(
        string $username,
        string $email,
        int $roleId,
        int $branchId,
        string $firstName = 'Usuario',
        string $lastName = 'Prueba'
    ): User {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make('ClaveBase123'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'sucursal_id' => $branchId,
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

        return User::query()->findOrFail($userId);
    }

    private function uri(string $name, array $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
