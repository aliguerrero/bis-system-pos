<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            if (!Schema::hasColumn('pos_equipos', 'impresora_ancho_mm')) {
                $table->unsignedTinyInteger('impresora_ancho_mm')
                    ->default(58)
                    ->after('impresora_puerto');
            }
        });

        if (
            Schema::hasColumn('pos_equipos', 'ticket_plantilla_codigo')
            || Schema::hasColumn('pos_equipos', 'cash_close_ticket_plantilla_codigo')
        ) {
            DB::table('pos_equipos')->update([
                'impresora_ancho_mm' => DB::raw(
                    "CASE
                        WHEN COALESCE(ticket_plantilla_codigo, '') LIKE '%80mm'
                            OR COALESCE(cash_close_ticket_plantilla_codigo, '') LIKE '%80mm'
                        THEN 80
                        ELSE 58
                    END"
                ),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            if (Schema::hasColumn('pos_equipos', 'impresora_ancho_mm')) {
                $table->dropColumn('impresora_ancho_mm');
            }
        });
    }
};
