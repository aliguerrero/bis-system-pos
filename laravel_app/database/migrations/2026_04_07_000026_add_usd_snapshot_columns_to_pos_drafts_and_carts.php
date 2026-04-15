<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ventas')) {
            Schema::table('ventas', function (Blueprint $table): void {
                if (!Schema::hasColumn('ventas', 'subtotal_usd')) {
                    $table->decimal('subtotal_usd', 18, 2)->default(0)->after('subtotal');
                }
                if (!Schema::hasColumn('ventas', 'iva_usd')) {
                    $table->decimal('iva_usd', 18, 2)->default(0)->after('iva');
                }
                if (!Schema::hasColumn('ventas', 'igtf_usd')) {
                    $table->decimal('igtf_usd', 18, 2)->default(0)->after('igtf');
                }
                if (!Schema::hasColumn('ventas', 'total_usd')) {
                    $table->decimal('total_usd', 18, 2)->default(0)->after('total');
                }
            });
        }

        if (Schema::hasTable('ventas_detalle')) {
            Schema::table('ventas_detalle', function (Blueprint $table): void {
                if (!Schema::hasColumn('ventas_detalle', 'precio_unitario_base')) {
                    $table->decimal('precio_unitario_base', 18, 4)->default(0)->after('precio_unitario');
                }
                if (!Schema::hasColumn('ventas_detalle', 'moneda_base')) {
                    $table->string('moneda_base', 10)->default('VES')->after('precio_unitario_base');
                }
                if (!Schema::hasColumn('ventas_detalle', 'precio_unitario_usd')) {
                    $table->decimal('precio_unitario_usd', 18, 4)->default(0)->after('moneda_base');
                }
                if (!Schema::hasColumn('ventas_detalle', 'descuento_usd')) {
                    $table->decimal('descuento_usd', 18, 2)->default(0)->after('descuento');
                }
                if (!Schema::hasColumn('ventas_detalle', 'total_usd')) {
                    $table->decimal('total_usd', 18, 2)->default(0)->after('total');
                }
            });
        }

        if (Schema::hasTable('tienda_carrito_items')) {
            Schema::table('tienda_carrito_items', function (Blueprint $table): void {
                if (!Schema::hasColumn('tienda_carrito_items', 'precio_unitario_base')) {
                    $table->decimal('precio_unitario_base', 18, 4)->default(0)->after('precio_unitario');
                }
                if (!Schema::hasColumn('tienda_carrito_items', 'moneda_base')) {
                    $table->string('moneda_base', 10)->default('VES')->after('precio_unitario_base');
                }
                if (!Schema::hasColumn('tienda_carrito_items', 'precio_unitario_usd')) {
                    $table->decimal('precio_unitario_usd', 18, 4)->default(0)->after('moneda_base');
                }
                if (!Schema::hasColumn('tienda_carrito_items', 'total_usd')) {
                    $table->decimal('total_usd', 18, 2)->default(0)->after('total');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tienda_carrito_items')) {
            Schema::table('tienda_carrito_items', function (Blueprint $table): void {
                foreach (['total_usd', 'precio_unitario_usd', 'moneda_base', 'precio_unitario_base'] as $column) {
                    if (Schema::hasColumn('tienda_carrito_items', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('ventas_detalle')) {
            Schema::table('ventas_detalle', function (Blueprint $table): void {
                foreach (['total_usd', 'descuento_usd', 'precio_unitario_usd', 'moneda_base', 'precio_unitario_base'] as $column) {
                    if (Schema::hasColumn('ventas_detalle', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('ventas')) {
            Schema::table('ventas', function (Blueprint $table): void {
                foreach (['total_usd', 'igtf_usd', 'iva_usd', 'subtotal_usd'] as $column) {
                    if (Schema::hasColumn('ventas', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
