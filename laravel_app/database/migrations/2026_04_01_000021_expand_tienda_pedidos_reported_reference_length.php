<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tienda_pedidos') || !Schema::hasColumn('tienda_pedidos', 'referencia_last6')) {
            return;
        }

        Schema::table('tienda_pedidos', function (Blueprint $table): void {
            $table->string('referencia_last6', 40)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tienda_pedidos') || !Schema::hasColumn('tienda_pedidos', 'referencia_last6')) {
            return;
        }

        $hasLongReferences = DB::table('tienda_pedidos')
            ->whereRaw('CHAR_LENGTH(COALESCE(referencia_last6, "")) > 6')
            ->exists();

        if ($hasLongReferences) {
            throw new \RuntimeException('No se puede reducir referencia_last6 a 6 caracteres porque existen referencias completas guardadas.');
        }

        Schema::table('tienda_pedidos', function (Blueprint $table): void {
            $table->string('referencia_last6', 6)->nullable()->change();
        });
    }
};
