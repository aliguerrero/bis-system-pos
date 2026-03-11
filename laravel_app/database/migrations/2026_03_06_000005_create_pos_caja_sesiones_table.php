<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_caja_sesiones')) {
            return;
        }

        Schema::create('pos_caja_sesiones', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('equipo_id')->nullable();
            $table->unsignedBigInteger('usuario_apertura_id')->nullable();
            $table->unsignedBigInteger('usuario_cierre_id')->nullable();
            $table->string('estado', 16)->default('abierta');
            $table->timestamp('abierta_en')->nullable();
            $table->timestamp('cerrada_en')->nullable();

            $table->decimal('monto_apertura_bs', 14, 2)->default(0);
            $table->decimal('monto_apertura_usd', 14, 2)->default(0);
            $table->decimal('monto_apertura_pago_movil', 14, 2)->default(0);
            $table->decimal('monto_apertura_usd_tasa_ves', 14, 6)->nullable();
            $table->decimal('monto_apertura_usd_ves', 14, 2)->default(0);
            $table->decimal('monto_apertura_total_ves', 14, 2)->default(0);

            $table->unsignedInteger('ventas_emitidas')->default(0);
            $table->unsignedInteger('pagos_registrados')->default(0);
            $table->decimal('monto_vendido_ves', 14, 2)->default(0);

            $table->decimal('monto_cierre_declarado_ves', 14, 2)->nullable();
            $table->decimal('monto_teorico_ves', 14, 2)->nullable();
            $table->decimal('diferencia_ves', 14, 2)->nullable();

            $table->string('moneda', 10)->default('VES');
            $table->string('observaciones_apertura', 180)->nullable();
            $table->string('observaciones_cierre', 180)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'estado'], 'idx_pos_caja_equipo_estado');
            $table->index(['sucursal_id', 'estado'], 'idx_pos_caja_sucursal_estado');
            $table->index(['usuario_apertura_id'], 'idx_pos_caja_usuario_apertura');
            $table->index(['usuario_cierre_id'], 'idx_pos_caja_usuario_cierre');
            $table->index(['abierta_en'], 'idx_pos_caja_abierta_en');
            $table->index(['cerrada_en'], 'idx_pos_caja_cerrada_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_caja_sesiones');
    }
};

