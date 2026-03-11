<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('metodos_pago')) {
            return;
        }

        Schema::table('metodos_pago', function (Blueprint $table): void {
            if (!Schema::hasColumn('metodos_pago', 'permite_cambio')) {
                $table->boolean('permite_cambio')->default(true)->after('activo');
            }
        });

        DB::table('metodos_pago')
            ->whereIn('tipo', ['tarjeta', 'biopago'])
            ->update(['permite_cambio' => 0]);

        DB::table('metodos_pago')
            ->whereNotIn('tipo', ['tarjeta', 'biopago'])
            ->update(['permite_cambio' => 1]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE metodos_pago
                MODIFY tipo ENUM('efectivo','transferencia','tarjeta','biopago','otro') NOT NULL
            ");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('metodos_pago')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::table('metodos_pago')
                ->where('tipo', '=', 'biopago')
                ->update(['tipo' => 'otro']);

            DB::statement("
                ALTER TABLE metodos_pago
                MODIFY tipo ENUM('efectivo','transferencia','tarjeta','otro') NOT NULL
            ");
        }

        Schema::table('metodos_pago', function (Blueprint $table): void {
            if (Schema::hasColumn('metodos_pago', 'permite_cambio')) {
                $table->dropColumn('permite_cambio');
            }
        });
    }
};
