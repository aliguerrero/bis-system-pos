<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('biopago_configuraciones')) {
            return;
        }

        Schema::create('biopago_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('ambito', 20)->default('global'); // global | sucursal | equipo
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->string('proveedor', 40)->default('BDV');
            $table->string('modo', 20)->default('produccion'); // produccion | sandbox
            $table->boolean('activo')->default(false);
            $table->boolean('permite_fallback_manual')->default(true);
            $table->unsignedSmallInteger('timeout_segundos')->default(30);
            $table->time('cierre_operativo_hora')->nullable();
            $table->string('afiliacion_codigo', 80)->nullable();
            $table->string('terminal_codigo', 80)->nullable();
            $table->string('merchant_codigo', 80)->nullable();
            $table->string('api_base_url', 255)->nullable();
            $table->text('api_usuario_enc')->nullable();
            $table->text('api_clave_enc')->nullable();
            $table->timestamp('ultima_prueba_at')->nullable();
            $table->string('ultima_prueba_estado', 20)->nullable();
            $table->string('ultima_prueba_mensaje', 255)->nullable();
            $table->text('observaciones')->nullable();
            $table->json('meta_json')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['ambito', 'activo'], 'idx_biopago_ambito_activo');
            $table->index(['sucursal_id'], 'idx_biopago_sucursal_id');
            $table->index(['equipo_id'], 'idx_biopago_equipo_id');
            $table->index(['proveedor', 'modo'], 'idx_biopago_proveedor_modo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biopago_configuraciones');
    }
};

