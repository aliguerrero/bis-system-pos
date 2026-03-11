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
        if (Schema::hasTable('biopago_transacciones')) {
            return;
        }

        Schema::create('biopago_transacciones', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('configuracion_id')->nullable();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->string('referencia_externa', 120)->nullable();
            $table->string('codigo_respuesta', 60)->nullable();
            $table->string('mensaje_respuesta', 255)->nullable();
            $table->decimal('monto', 14, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->unsignedTinyInteger('intentos')->default(1);
            $table->unsignedInteger('duracion_ms')->nullable();
            $table->text('payload_solicitud')->nullable();
            $table->text('payload_respuesta')->nullable();
            $table->timestamp('solicitado_en')->nullable();
            $table->timestamp('completado_en')->nullable();
            $table->timestamps();

            $table->index(['configuracion_id'], 'idx_biopago_tx_config');
            $table->index(['venta_id'], 'idx_biopago_tx_venta');
            $table->index(['estado', 'created_at'], 'idx_biopago_tx_estado_fecha');
            $table->index(['referencia_externa'], 'idx_biopago_tx_referencia');
            $table->index(['sucursal_id', 'equipo_id'], 'idx_biopago_tx_scope');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biopago_transacciones');
    }
};

