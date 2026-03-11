<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ventas_credito')) {
            Schema::create('ventas_credito', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('venta_id');
                $table->unsignedSmallInteger('sucursal_id');
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->string('moneda_deuda', 10)->default('USD');
                $table->decimal('total_usd', 18, 2)->default(0);
                $table->decimal('abono_inicial_usd', 18, 2)->default(0);
                $table->decimal('abonado_usd', 18, 2)->default(0);
                $table->decimal('saldo_usd', 18, 2)->default(0);
                $table->unsignedInteger('tasa_emision_id')->nullable();
                $table->decimal('tasa_emision_usd_ves', 18, 6)->nullable();
                $table->enum('estado', ['vigente', 'pagado', 'anulada'])->default('vigente');
                $table->dateTime('emitida_en')->nullable();
                $table->dateTime('pagada_en')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->unique('venta_id', 'uq_ventas_credito_venta');
                $table->index(['estado', 'sucursal_id', 'cliente_id'], 'idx_ventas_credito_estado_sucursal_cliente');
                $table->index(['sucursal_id', 'cliente_id'], 'idx_ventas_credito_sucursal_cliente');

                $table->foreign('venta_id', 'fk_ventas_credito_venta')
                    ->references('id')
                    ->on('ventas')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreign('sucursal_id', 'fk_ventas_credito_sucursal')
                    ->references('id')
                    ->on('sucursales')
                    ->cascadeOnUpdate();
                $table->foreign('cliente_id', 'fk_ventas_credito_cliente')
                    ->references('id')
                    ->on('clientes')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreign('tasa_emision_id', 'fk_ventas_credito_tasa')
                    ->references('id')
                    ->on('tasas_cambio')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('ventas_credito_abonos')) {
            Schema::create('ventas_credito_abonos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('venta_credito_id');
                $table->unsignedBigInteger('venta_id');
                $table->unsignedSmallInteger('sucursal_id');
                $table->unsignedBigInteger('equipo_id')->nullable();
                $table->unsignedBigInteger('caja_sesion_id')->nullable();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->unsignedSmallInteger('metodo_pago_id');
                $table->decimal('monto', 18, 2)->default(0);
                $table->string('moneda', 10)->default('VES');
                $table->unsignedInteger('tasa_id')->nullable();
                $table->decimal('tasa_valor_aplicada', 18, 6)->nullable();
                $table->decimal('monto_ves', 18, 2)->default(0);
                $table->decimal('monto_usd_equivalente', 18, 2)->default(0);
                $table->string('referencia', 120)->nullable();
                $table->dateTime('fecha');
                $table->timestamps();

                $table->index(['venta_credito_id'], 'idx_ventas_credito_abonos_credito');
                $table->index(['caja_sesion_id', 'fecha'], 'idx_ventas_credito_abonos_caja_fecha');
                $table->index(['sucursal_id', 'fecha'], 'idx_ventas_credito_abonos_sucursal_fecha');

                $table->foreign('venta_credito_id', 'fk_ventas_credito_abonos_credito')
                    ->references('id')
                    ->on('ventas_credito')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreign('venta_id', 'fk_ventas_credito_abonos_venta')
                    ->references('id')
                    ->on('ventas')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreign('sucursal_id', 'fk_ventas_credito_abonos_sucursal')
                    ->references('id')
                    ->on('sucursales')
                    ->cascadeOnUpdate();
                $table->foreign('equipo_id', 'fk_ventas_credito_abonos_equipo')
                    ->references('id')
                    ->on('pos_equipos')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreign('caja_sesion_id', 'fk_ventas_credito_abonos_caja')
                    ->references('id')
                    ->on('pos_caja_sesiones')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreign('usuario_id', 'fk_ventas_credito_abonos_usuario')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreign('metodo_pago_id', 'fk_ventas_credito_abonos_metodo')
                    ->references('id')
                    ->on('metodos_pago')
                    ->cascadeOnUpdate();
                $table->foreign('tasa_id', 'fk_ventas_credito_abonos_tasa')
                    ->references('id')
                    ->on('tasas_cambio')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_credito_abonos');
        Schema::dropIfExists('ventas_credito');
    }
};
