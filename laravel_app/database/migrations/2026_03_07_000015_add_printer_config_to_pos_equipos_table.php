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
            if (!Schema::hasColumn('pos_equipos', 'usa_impresora_termica')) {
                $table->boolean('usa_impresora_termica')->default(false)->after('integracion_driver');
            }
            if (!Schema::hasColumn('pos_equipos', 'impresora_driver')) {
                $table->string('impresora_driver', 40)->nullable()->after('usa_impresora_termica');
            }
            if (!Schema::hasColumn('pos_equipos', 'impresora_nombre')) {
                $table->string('impresora_nombre', 120)->nullable()->after('impresora_driver');
            }
            if (!Schema::hasColumn('pos_equipos', 'impresora_host')) {
                $table->string('impresora_host', 120)->nullable()->after('impresora_nombre');
            }
            if (!Schema::hasColumn('pos_equipos', 'impresora_puerto')) {
                $table->unsignedInteger('impresora_puerto')->nullable()->after('impresora_host');
            }
            if (!Schema::hasColumn('pos_equipos', 'ticket_plantilla_codigo')) {
                $table->string('ticket_plantilla_codigo', 60)->nullable()->after('impresora_puerto');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            foreach ([
                'ticket_plantilla_codigo',
                'impresora_puerto',
                'impresora_host',
                'impresora_nombre',
                'impresora_driver',
                'usa_impresora_termica',
            ] as $column) {
                if (Schema::hasColumn('pos_equipos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
