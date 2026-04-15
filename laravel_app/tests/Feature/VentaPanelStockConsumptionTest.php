<?php

namespace Tests\Feature;

use App\Http\Controllers\Ventas\VentaPanelController;
use App\Support\AdminCredentialResolver;
use App\Support\BiopagoGateway;
use App\Support\PosAdminApprovalService;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use App\Support\TiendaOnlineCartService;
use App\Support\UserAccessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class VentaPanelStockConsumptionTest extends TestCase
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

        $this->dropTables();
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        $this->dropTables();

        parent::tearDown();
    }

    public function test_consume_physical_stock_for_sale_decrements_branch_stock_before_fallback_warehouses(): void
    {
        DB::table('productos')->insert([
            'id' => 1,
            'nombre' => 'Producto Demo',
        ]);

        DB::table('almacenes')->insert([
            [
                'id' => 10,
                'sucursal_id' => 1,
                'nombre' => 'Principal',
                'activo' => 1,
                'predeterminado' => 1,
            ],
            [
                'id' => 20,
                'sucursal_id' => 2,
                'nombre' => 'Respaldo',
                'activo' => 1,
                'predeterminado' => 0,
            ],
        ]);

        DB::table('stock')->insert([
            [
                'almacen_id' => 10,
                'producto_id' => 1,
                'cantidad' => 2.0000,
                'actualizado_en' => now(),
            ],
            [
                'almacen_id' => 20,
                'producto_id' => 1,
                'cantidad' => 5.0000,
                'actualizado_en' => now(),
            ],
        ]);

        $controller = $this->makeController();
        $method = new ReflectionMethod(VentaPanelController::class, 'consumePhysicalStockForSale');
        $method->setAccessible(true);

        $method->invoke($controller, [1 => 3.0000], 1);

        $this->assertSame('0.0000', number_format((float) DB::table('stock')
            ->where('almacen_id', '=', 10)
            ->where('producto_id', '=', 1)
            ->value('cantidad'), 4, '.', ''));
        $this->assertSame('4.0000', number_format((float) DB::table('stock')
            ->where('almacen_id', '=', 20)
            ->where('producto_id', '=', 1)
            ->value('cantidad'), 4, '.', ''));
    }

    public function test_consume_physical_stock_for_sale_throws_validation_exception_when_stock_is_not_enough(): void
    {
        DB::table('productos')->insert([
            'id' => 1,
            'nombre' => 'Producto Demo',
        ]);

        DB::table('almacenes')->insert([
            'id' => 10,
            'sucursal_id' => 1,
            'nombre' => 'Principal',
            'activo' => 1,
            'predeterminado' => 1,
        ]);

        DB::table('stock')->insert([
            'almacen_id' => 10,
            'producto_id' => 1,
            'cantidad' => 1.0000,
            'actualizado_en' => now(),
        ]);

        $controller = $this->makeController();
        $method = new ReflectionMethod(VentaPanelController::class, 'consumePhysicalStockForSale');
        $method->setAccessible(true);

        $this->expectException(ValidationException::class);

        $method->invoke($controller, [1 => 2.0000], 1);
    }

    private function createSchema(): void
    {
        Schema::create('productos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('nombre', 180);
        });

        Schema::create('almacenes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->string('nombre', 120)->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('predeterminado')->default(false);
        });

        Schema::create('stock', function (Blueprint $table): void {
            $table->unsignedBigInteger('almacen_id');
            $table->unsignedBigInteger('producto_id');
            $table->decimal('cantidad', 18, 4)->default(0);
            $table->timestamp('actualizado_en')->nullable();
            $table->primary(['almacen_id', 'producto_id']);
        });
    }

    private function dropTables(): void
    {
        foreach (['stock', 'almacenes', 'productos'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function makeController(): VentaPanelController
    {
        return new VentaPanelController(
            $this->createMock(PosEquipoRegistry::class),
            $this->createMock(BiopagoGateway::class),
            $this->createMock(ThermalTicketPrintService::class),
            $this->createMock(TiendaOnlineCartService::class),
            $this->createMock(UserAccessService::class),
            $this->createMock(AdminCredentialResolver::class),
            $this->createMock(PosAdminApprovalService::class)
        );
    }
}
