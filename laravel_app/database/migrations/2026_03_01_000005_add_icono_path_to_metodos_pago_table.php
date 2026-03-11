<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('metodos_pago', 'icono_path')) {
            Schema::table('metodos_pago', function (Blueprint $table): void {
                $table->string('icono_path', 255)->nullable()->after('moneda');
            });
        }

        DB::table('metodos_pago')
            ->whereNull('icono_path')
            ->update(['icono_path' => 'assets/images/payment-methods/default.svg']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('metodos_pago', 'icono_path')) {
            Schema::table('metodos_pago', function (Blueprint $table): void {
                $table->dropColumn('icono_path');
            });
        }
    }
};
