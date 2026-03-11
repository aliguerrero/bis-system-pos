<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ventas')) {
            return;
        }

        Schema::table('ventas', function (Blueprint $table): void {
            if (!Schema::hasColumn('ventas', 'caja_sesion_id')) {
                if (Schema::hasColumn('ventas', 'equipo_id')) {
                    $table->unsignedBigInteger('caja_sesion_id')->nullable()->after('equipo_id');
                } else {
                    $table->unsignedBigInteger('caja_sesion_id')->nullable()->after('usuario_id');
                }
            }
        });

        Schema::table('ventas', function (Blueprint $table): void {
            $table->index(['caja_sesion_id'], 'idx_ventas_caja_sesion_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('ventas')) {
            return;
        }

        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropIndex('idx_ventas_caja_sesion_id');
        });

        if (Schema::hasColumn('ventas', 'caja_sesion_id')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->dropColumn('caja_sesion_id');
            });
        }
    }
};

