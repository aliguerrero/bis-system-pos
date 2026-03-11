<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('productos')) {
            return;
        }

        if (!Schema::hasColumn('productos', 'costo_base')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->decimal('costo_base', 18, 4)->default(0)->after('moneda');
            });
        }

        if (!Schema::hasColumn('productos', 'margen_ganancia_pct')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->decimal('margen_ganancia_pct', 8, 4)->default(0)->after('costo_base');
            });
        }

        if (!Schema::hasColumn('productos', 'redondear_precio')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->boolean('redondear_precio')->default(false)->after('margen_ganancia_pct');
            });
        }

        if (!Schema::hasColumn('productos', 'redondeo_precision')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->decimal('redondeo_precision', 10, 4)->default(0.01)->after('redondear_precio');
            });
        }

        DB::table('productos')->update([
            'costo_base' => DB::raw('precio_base'),
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('productos')) {
            return;
        }

        $columns = [
            'redondeo_precision',
            'redondear_precio',
            'margen_ganancia_pct',
            'costo_base',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('productos', $column)) {
                Schema::table('productos', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
