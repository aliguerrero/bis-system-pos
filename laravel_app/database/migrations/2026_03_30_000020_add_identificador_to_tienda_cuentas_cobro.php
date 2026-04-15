<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tienda_cuentas_cobro') || Schema::hasColumn('tienda_cuentas_cobro', 'identificador')) {
            return;
        }

        Schema::table('tienda_cuentas_cobro', function (Blueprint $table): void {
            $table->string('identificador', 80)->nullable()->after('numero_cuenta');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tienda_cuentas_cobro') || !Schema::hasColumn('tienda_cuentas_cobro', 'identificador')) {
            return;
        }

        Schema::table('tienda_cuentas_cobro', function (Blueprint $table): void {
            $table->dropColumn('identificador');
        });
    }
};
