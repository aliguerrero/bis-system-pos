<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pagos')) {
            return;
        }

        Schema::table('pagos', function (Blueprint $table): void {
            if (!Schema::hasColumn('pagos', 'tipo_movimiento')) {
                $table->string('tipo_movimiento', 16)->default('pago')->after('metodo_pago_id');
            }
            if (!Schema::hasColumn('pagos', 'tasa_valor_aplicada')) {
                $table->decimal('tasa_valor_aplicada', 18, 6)->nullable()->after('tasa_id');
            }
            if (!Schema::hasColumn('pagos', 'biopago_transaccion_id')) {
                $table->unsignedBigInteger('biopago_transaccion_id')->nullable()->after('autorizado');
            }
        });

        DB::table('pagos')
            ->whereNull('tipo_movimiento')
            ->update(['tipo_movimiento' => 'pago']);

        if (!Schema::hasColumn('pagos', 'tipo_movimiento')) {
            return;
        }

        Schema::table('pagos', function (Blueprint $table): void {
            $table->index(['tipo_movimiento'], 'idx_pagos_tipo_movimiento');
            $table->index(['biopago_transaccion_id'], 'idx_pagos_biopago_tx');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pagos')) {
            return;
        }

        Schema::table('pagos', function (Blueprint $table): void {
            if (Schema::hasColumn('pagos', 'biopago_transaccion_id')) {
                $table->dropIndex('idx_pagos_biopago_tx');
                $table->dropColumn('biopago_transaccion_id');
            }
            if (Schema::hasColumn('pagos', 'tipo_movimiento')) {
                $table->dropIndex('idx_pagos_tipo_movimiento');
                $table->dropColumn('tipo_movimiento');
            }
            if (Schema::hasColumn('pagos', 'tasa_valor_aplicada')) {
                $table->dropColumn('tasa_valor_aplicada');
            }
        });
    }
};
