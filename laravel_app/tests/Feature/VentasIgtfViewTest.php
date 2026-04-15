<?php

namespace Tests\Feature;

use App\Http\Controllers\Ventas\IgtfMovimientoController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VentasIgtfViewTest extends TestCase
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
            'igtf_movimientos',
            'igtf_reglas',
            'documentos_fiscales',
            'ventas',
            'sucursales',
            'tasas_cambio',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120)->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('igtf_reglas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->decimal('porcentaje', 8, 4);
            $table->string('moneda', 10)->default('VES');
            $table->text('descripcion')->nullable();
            $table->date('vigencia_inicio')->nullable();
            $table->date('vigencia_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('documento_numero', 80)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->string('moneda', 10)->default('VES');
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->decimal('igtf', 18, 2)->default(0);
            $table->decimal('igtf_usd', 18, 2)->default(0);
            $table->string('estado', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('documentos_fiscales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->string('tipo', 30)->nullable();
            $table->string('correlativo', 80)->nullable();
            $table->string('estado', 30)->nullable();
            $table->dateTime('emitido_at')->nullable();
            $table->timestamps();
        });

        Schema::create('igtf_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->unsignedBigInteger('regla_id')->nullable();
            $table->decimal('monto_base', 18, 2)->default(0);
            $table->decimal('porcentaje', 8, 4)->default(0);
            $table->decimal('monto_calculado', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->id();
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6);
            $table->date('fecha');
            $table->boolean('aprobado')->default(true);
            $table->timestamps();
        });

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'SUC-01',
            'nombre' => 'Principal',
            'activo' => 1,
        ]);

        DB::table('tasas_cambio')->insert([
            'moneda_origen' => 'USD',
            'moneda_destino' => 'VES',
            'valor' => 50,
            'fecha' => now()->toDateString(),
            'aprobado' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('igtf_reglas')->insert([
            'id' => 4,
            'nombre' => 'IGTF USD',
            'porcentaje' => 3,
            'moneda' => 'USD',
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ventas')->insert([
            [
                'id' => 10,
                'sucursal_id' => 1,
                'documento_numero' => 'V-USD-10',
                'fecha' => now(),
                'moneda' => 'USD',
                'total' => 103,
                'total_usd' => 103,
                'igtf' => 3,
                'igtf_usd' => 3,
                'estado' => 'emitida',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 11,
                'sucursal_id' => 1,
                'documento_numero' => 'V-VES-11',
                'fecha' => now(),
                'moneda' => 'VES',
                'total' => 1030,
                'total_usd' => 20.60,
                'igtf' => 30,
                'igtf_usd' => 0.60,
                'estado' => 'emitida',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('documentos_fiscales')->insert([
            [
                'id' => 20,
                'venta_id' => 10,
                'tipo' => 'factura',
                'correlativo' => 'F-10',
                'estado' => 'emitido',
                'emitido_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 21,
                'venta_id' => 11,
                'tipo' => 'factura',
                'correlativo' => 'F-11',
                'estado' => 'emitido',
                'emitido_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('igtf_movimientos')->insert([
            'id' => 30,
            'venta_id' => 10,
            'documento_id' => 20,
            'regla_id' => 4,
            'monto_base' => 100,
            'porcentaje' => 3,
            'monto_calculado' => 3,
            'moneda' => 'USD',
            'created_at' => now(),
        ]);
    }

    public function test_igtf_view_resolves_ledger_and_sales_fallback_rows(): void
    {
        $controller = $this->app->make(IgtfMovimientoController::class);
        $view = $controller->index(Request::create('/ventas/igtf', 'GET'));

        $data = $view->getData();
        $rows = collect($data['rows'] ?? []);

        $this->assertSame(2, $rows->count());
        $this->assertSame(1, $rows->where('source', 'ledger')->count());
        $this->assertSame(1, $rows->where('source', 'venta')->count());
        $this->assertSame(2, $data['summary']['count'] ?? null);

        $currencyTotals = collect($data['summary']['currency_totals'] ?? [])->keyBy('moneda');
        $this->assertSame('3,00 USD', $currencyTotals->get('USD')['amount_label'] ?? null);
        $this->assertSame(['150,00 VES'], $currencyTotals->get('USD')['amount_equivalences'] ?? null);
        $this->assertSame('30,00 VES', $currencyTotals->get('VES')['amount_label'] ?? null);
        $this->assertSame(['0,60 USD'], $currencyTotals->get('VES')['amount_equivalences'] ?? null);
    }

    public function test_igtf_view_renders_modal_and_mobile_ready_markup(): void
    {
        $request = Request::create('/ventas/igtf', 'GET', ['embed' => 1]);
        $this->app->instance('request', $request);

        $controller = $this->app->make(IgtfMovimientoController::class);
        $html = $controller->index($request)->render();

        $this->assertStringContainsString('id="ventas-igtf-app"', $html);
        $this->assertStringContainsString('id="ventasIgtfDetailModal"', $html);
        $this->assertStringContainsString('ventas-notas-mobile-list', $html);
        $this->assertStringContainsString('js-ventas-igtf-fullscreen', $html);
    }
}
