<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notas_credito_debito')) {
            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasColumn('notas_credito_debito', 'documento_fiscal_id')) {
            DB::statement('ALTER TABLE `notas_credito_debito` MODIFY `documento_fiscal_id` BIGINT UNSIGNED NULL');
        }

        if (Schema::hasColumn('notas_credito_debito', 'original_documento_id')) {
            DB::statement('ALTER TABLE `notas_credito_debito` MODIFY `original_documento_id` BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        // No se revierte a NOT NULL para no romper notas manuales ya registradas.
    }
};
