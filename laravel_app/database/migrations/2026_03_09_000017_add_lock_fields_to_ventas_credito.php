<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ventas_credito')) {
            return;
        }

        Schema::table('ventas_credito', function (Blueprint $table): void {
            if (!Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                $table->unsignedBigInteger('lock_equipo_id')
                    ->nullable()
                    ->after('pagada_en');
            }
            if (!Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
                $table->dateTime('lock_expires_at')
                    ->nullable()
                    ->after('lock_equipo_id');
            }
        });

        try {
            Schema::table('ventas_credito', function (Blueprint $table): void {
                if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                    $table->index(['lock_equipo_id', 'lock_expires_at'], 'idx_ventas_credito_lock');
                }
            });
        } catch (\Throwable) {
            // Ignore when the index already exists.
        }

        if (Schema::hasColumn('ventas_credito', 'lock_equipo_id') && Schema::hasTable('pos_equipos')) {
            try {
                DB::statement(
                    'ALTER TABLE `ventas_credito` ADD CONSTRAINT `fk_ventas_credito_lock_equipo` ' .
                    'FOREIGN KEY (`lock_equipo_id`) REFERENCES `pos_equipos`(`id`) ON DELETE SET NULL ON UPDATE CASCADE'
                );
            } catch (\Throwable) {
                // Ignore when the FK already exists.
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('ventas_credito')) {
            return;
        }

        Schema::table('ventas_credito', function (Blueprint $table): void {
            try {
                $table->dropForeign('fk_ventas_credito_lock_equipo');
            } catch (\Throwable) {
                // Ignore when the FK was never created.
            }
            try {
                $table->dropIndex('idx_ventas_credito_lock');
            } catch (\Throwable) {
                // Ignore when index is absent.
            }
            if (Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
                $table->dropColumn('lock_expires_at');
            }
            if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                $table->dropColumn('lock_equipo_id');
            }
        });
    }
};
