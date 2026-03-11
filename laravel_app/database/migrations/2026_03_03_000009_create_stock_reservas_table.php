<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_reservas')) {
            return;
        }

        Schema::create('stock_reservas', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('scope_token', 64);
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('producto_id');
            $table->decimal('cantidad', 18, 4)->default(0);
            $table->string('estado', 16)->default('activa');
            $table->string('origen', 32)->default('pos_live');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'scope_token'], 'idx_stock_reservas_estado_scope');
            $table->index(['estado', 'venta_id'], 'idx_stock_reservas_estado_venta');
            $table->index(['estado', 'producto_id'], 'idx_stock_reservas_estado_producto');
            $table->index(['expires_at'], 'idx_stock_reservas_expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservas');
    }
};

