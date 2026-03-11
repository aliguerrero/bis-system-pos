<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            if (!Schema::hasColumn('pos_equipos', 'usa_caja_registradora')) {
                $table->boolean('usa_caja_registradora')->default(true)->after('activo');
            }
            if (!Schema::hasColumn('pos_equipos', 'apertura_automatica')) {
                $table->boolean('apertura_automatica')->default(false)->after('usa_caja_registradora');
            }
            if (!Schema::hasColumn('pos_equipos', 'integracion_driver')) {
                $table->string('integracion_driver', 40)->nullable()->after('apertura_automatica');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            foreach (['integracion_driver', 'apertura_automatica', 'usa_caja_registradora'] as $column) {
                if (Schema::hasColumn('pos_equipos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
