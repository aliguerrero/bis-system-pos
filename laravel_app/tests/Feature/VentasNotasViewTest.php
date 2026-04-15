<?php

namespace Tests\Feature;

use App\Http\Controllers\Ventas\NotasCreditoDebitoController;
use App\Http\Controllers\Ventas\VentasHubController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VentasNotasViewTest extends TestCase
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
            'notas_credito_debito',
            'cuenta_financiera_metodo_pago',
            'cuentas_financieras',
            'metodos_pago',
            'sucursales',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('metodos_pago', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 80);
            $table->string('tipo', 20);
            $table->string('moneda', 10)->default('VES');
            $table->unsignedInteger('orden_caja')->default(0);
            $table->boolean('activo')->default(true);
        });

        Schema::create('cuentas_financieras', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('institucion', 120)->nullable();
            $table->string('tipo_cuenta', 30)->default('corriente');
            $table->string('moneda', 10)->default('VES');
            $table->decimal('saldo_actual', 18, 2)->default(0);
            $table->boolean('permite_saldo_negativo')->default(false);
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

        Schema::create('notas_credito_debito', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('cuenta_financiera_id')->nullable();
            $table->unsignedBigInteger('metodo_pago_id')->nullable();
            $table->string('tipo', 20);
            $table->string('estado', 20)->default('registrada');
            $table->string('categoria', 40)->nullable();
            $table->string('tercero', 160)->nullable();
            $table->string('referencia', 80)->nullable();
            $table->text('motivo')->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('monto', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->decimal('monto_usd', 18, 2)->default(0);
            $table->decimal('monto_ves', 18, 2)->default(0);
            $table->decimal('tasa_ves', 18, 6)->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->dateTime('creado_en')->nullable();
            $table->dateTime('anulada_en')->nullable();
            $table->timestamps();
        });

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'SUC-01',
            'nombre' => 'Sucursal principal',
            'activo' => 1,
        ]);

        DB::table('metodos_pago')->insert([
            'id' => 3,
            'nombre' => 'Transferencia bancaria',
            'tipo' => 'transferencia',
            'moneda' => 'VES',
            'orden_caja' => 1,
            'activo' => 1,
        ]);

        DB::table('cuentas_financieras')->insert([
            'id' => 5,
            'nombre' => 'Banco principal',
            'institucion' => 'Banco Demo',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_actual' => 110.00,
            'permite_saldo_negativo' => 0,
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('cuenta_financiera_metodo_pago')->insert([
            'cuenta_financiera_id' => 5,
            'metodo_pago_id' => 3,
            'orden' => 1,
            'es_predeterminada' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('notas_credito_debito')->insert([
            'id' => 8,
            'codigo' => 'NCD-202604070830-AB12',
            'sucursal_id' => 1,
            'cuenta_financiera_id' => 5,
            'metodo_pago_id' => 3,
            'tipo' => 'debito',
            'estado' => 'registrada',
            'categoria' => 'impuestos',
            'tercero' => 'SENIAT',
            'referencia' => 'PLAN-7788',
            'motivo' => 'Pago de impuestos',
            'descripcion' => 'Planilla del periodo',
            'monto' => 40.00,
            'moneda' => 'VES',
            'monto_usd' => 0.05,
            'monto_ves' => 40.00,
            'tasa_ves' => 800.00,
            'fecha_operacion' => now(),
            'creado_en' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_notes_view_loads_rows_summary_and_available_accounts(): void
    {
        $controller = $this->app->make(NotasCreditoDebitoController::class);
        $view = $controller->index(Request::create('/ventas/notas', 'GET', [
            'q' => 'PLAN-7788',
            'estado' => 'registrada',
        ]));

        $data = $view->getData();

        $this->assertSame(1, count($data['rows'] ?? []));
        $this->assertSame('NCD-202604070830-AB12', $data['rows'][0]['codigo'] ?? null);
        $this->assertSame('Debito', $data['rows'][0]['tipo_label'] ?? null);
        $this->assertSame(1, $data['summary']['count'] ?? null);
        $currencyTotals = collect($data['summary']['currency_totals'] ?? [])->keyBy('moneda');
        $this->assertTrue($currencyTotals->has('VES'));
        $this->assertSame('40,00 VES', $currencyTotals->get('VES')['debit_label'] ?? null);
        $this->assertSame(['0,05 USD'], $currencyTotals->get('VES')['debit_equivalences'] ?? null);
        $this->assertSame('-40,00 VES', $currencyTotals->get('VES')['net_label'] ?? null);
        $this->assertSame(1, count($data['accounts'] ?? []));
    }

    public function test_sales_hub_tabs_hide_documentos_fiscales(): void
    {
        $controller = $this->app->make(VentasHubController::class);
        $view = $controller->index(Request::create('/ventas/hub', 'GET'));

        $data = $view->getData();
        $tabs = $data['tabs'] ?? [];

        $this->assertArrayHasKey('notas-cd', $tabs);
        $this->assertArrayNotHasKey('documentos-fiscales', $tabs);
    }
}
