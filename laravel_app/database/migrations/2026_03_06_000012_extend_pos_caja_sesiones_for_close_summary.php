<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_caja_sesiones')) {
            return;
        }

        Schema::table('pos_caja_sesiones', function (Blueprint $table): void {
            if (!Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_bs')) {
                $table->decimal('monto_cierre_bs', 14, 2)->nullable()->after('monto_cierre_declarado_ves');
            }
            if (!Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd')) {
                $table->decimal('monto_cierre_usd', 14, 2)->nullable()->after('monto_cierre_bs');
            }
            if (!Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_pago_movil')) {
                $table->decimal('monto_cierre_pago_movil', 14, 2)->nullable()->after('monto_cierre_usd');
            }
            if (!Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves')) {
                $table->decimal('monto_cierre_usd_tasa_ves', 14, 6)->nullable()->after('monto_cierre_pago_movil');
            }
            if (!Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')) {
                $table->json('resumen_cierre_json')->nullable()->after('meta_json');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pos_caja_sesiones')) {
            return;
        }

        Schema::table('pos_caja_sesiones', function (Blueprint $table): void {
            if (Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')) {
                $table->dropColumn('resumen_cierre_json');
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves')) {
                $table->dropColumn('monto_cierre_usd_tasa_ves');
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_pago_movil')) {
                $table->dropColumn('monto_cierre_pago_movil');
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd')) {
                $table->dropColumn('monto_cierre_usd');
            }
            if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_bs')) {
                $table->dropColumn('monto_cierre_bs');
            }
        });
    }
};
