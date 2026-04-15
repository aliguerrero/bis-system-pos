<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('registros_eliminados')) {
            return;
        }

        Schema::create('registros_eliminados', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('modulo', 80);
            $table->string('tabla', 120);
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('registro_clave', 160)->nullable();
            $table->string('titulo', 220)->nullable();
            $table->string('accion', 40)->default('delete');
            $table->string('importancia', 30)->default('alta');
            $table->string('motivo', 255)->nullable();
            $table->json('datos_json')->nullable();
            $table->json('relaciones_json')->nullable();
            $table->json('impacto_json')->nullable();
            $table->unsignedBigInteger('eliminado_por_user_id')->nullable();
            $table->unsignedBigInteger('autorizado_por_user_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('eliminado_en')->useCurrent();
            $table->timestamps();

            $table->index(['tabla', 'registro_id'], 'idx_registros_eliminados_tabla_registro');
            $table->index(['modulo', 'eliminado_en'], 'idx_registros_eliminados_modulo_fecha');
            $table->index(['sucursal_id', 'eliminado_en'], 'idx_registros_eliminados_sucursal_fecha');
            $table->index(['eliminado_por_user_id'], 'idx_registros_eliminados_usuario');
            $table->index(['autorizado_por_user_id'], 'idx_registros_eliminados_autorizado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_eliminados');
    }
};
