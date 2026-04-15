<?php

namespace Tests\Feature;

use App\Http\Controllers\Configuracion\MasterCatalogController;
use App\Http\Controllers\Ventas\DocumentosFiscalesController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VentasDocumentosViewTest extends TestCase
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
            'documentos_fiscales',
            'series_correlativos',
            'ventas',
            'clientes',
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

        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('rif', 40)->nullable();
            $table->string('razon_social', 150)->nullable();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('documento_numero', 60)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
        });

        Schema::create('series_correlativos', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedSmallInteger('sucursal_id');
            $table->string('terminal', 50);
            $table->string('tipo_documento', 30);
            $table->string('prefijo', 20)->nullable();
            $table->unsignedBigInteger('correlativo_actual')->default(0);
            $table->unsignedTinyInteger('longitud')->default(8);
            $table->boolean('activo')->default(true);
        });

        Schema::create('documentos_fiscales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id');
            $table->string('tipo', 30);
            $table->unsignedInteger('serie_correlativo_id')->nullable();
            $table->string('correlativo', 30);
            $table->string('estado', 20)->default('pendiente');
            $table->text('json_snapshot')->nullable();
            $table->string('hash', 128)->nullable();
            $table->dateTime('emitido_at')->nullable();
            $table->string('archivo_pdf', 255)->nullable();
            $table->dateTime('created_at')->nullable();
        });

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'SUC-01',
            'nombre' => 'Sucursal principal',
            'activo' => 1,
        ]);

        DB::table('clientes')->insert([
            'id' => 1,
            'rif' => 'V12345678',
            'razon_social' => 'Cliente Demo',
        ]);

        DB::table('ventas')->insert([
            'id' => 10,
            'sucursal_id' => 1,
            'cliente_id' => 1,
            'documento_numero' => 'TKT-10',
            'fecha' => now(),
            'total' => 1520.50,
            'moneda' => 'VES',
        ]);

        DB::table('series_correlativos')->insert([
            'id' => 2,
            'sucursal_id' => 1,
            'terminal' => 'CAJA-01',
            'tipo_documento' => 'factura',
            'prefijo' => 'FAC',
            'correlativo_actual' => 18,
            'longitud' => 6,
            'activo' => 1,
        ]);

        DB::table('documentos_fiscales')->insert([
            'id' => 20,
            'venta_id' => 10,
            'tipo' => 'factura',
            'serie_correlativo_id' => 2,
            'correlativo' => 'FAC-000019',
            'estado' => 'emitido',
            'json_snapshot' => '{}',
            'hash' => 'abc123def4567890',
            'emitido_at' => now(),
            'archivo_pdf' => 'storage/documentos/fac-19.pdf',
            'created_at' => now(),
        ]);
    }

    public function test_documents_view_loads_documents_summary_and_series(): void
    {
        $controller = $this->app->make(DocumentosFiscalesController::class);
        $view = $controller->index(Request::create('/ventas/documentos', 'GET', [
            'q' => 'FAC-000019',
            'sucursal_id' => 1,
        ]));

        $data = $view->getData();

        $this->assertSame(1, count($data['documentRows'] ?? []));
        $this->assertSame('FAC-000019', $data['documentRows'][0]['correlativo'] ?? null);
        $this->assertSame('Emitido', $data['documentRows'][0]['estado_label'] ?? null);
        $this->assertSame(1, $data['summary']['documents_total'] ?? null);
        $this->assertSame(1, $data['summary']['series_active'] ?? null);
        $this->assertSame(1, count($data['seriesRows'] ?? []));
        $this->assertSame('CAJA-01', $data['seriesRows'][0]['terminal'] ?? null);
    }

    public function test_master_catalog_index_honors_requested_default_table(): void
    {
        $controller = $this->app->make(MasterCatalogController::class);
        $view = $controller->index(Request::create('/configuracion/maestras', 'GET', [
            'table' => 'series_correlativos',
        ]));

        $data = $view->getData();

        $this->assertSame('series_correlativos', $data['defaultKey'] ?? null);
    }
}
