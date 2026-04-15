<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sucursales')) {
            Schema::table('sucursales', function (Blueprint $table): void {
                if (!Schema::hasColumn('sucursales', 'tienda_latitud')) {
                    $table->decimal('tienda_latitud', 11, 8)->nullable()->after('tienda_online_slug');
                }
                if (!Schema::hasColumn('sucursales', 'tienda_longitud')) {
                    $table->decimal('tienda_longitud', 11, 8)->nullable()->after('tienda_latitud');
                }
                if (!Schema::hasColumn('sucursales', 'tienda_whatsapp_url')) {
                    $table->string('tienda_whatsapp_url', 220)->nullable()->after('tienda_longitud');
                }
                if (!Schema::hasColumn('sucursales', 'delivery_activo')) {
                    $table->boolean('delivery_activo')->default(false)->after('tienda_whatsapp_url');
                }
                if (!Schema::hasColumn('sucursales', 'delivery_tarifa_km_publica')) {
                    $table->decimal('delivery_tarifa_km_publica', 18, 2)->default(0)->after('delivery_activo');
                }
                if (!Schema::hasColumn('sucursales', 'delivery_dispatch_mode')) {
                    $table->string('delivery_dispatch_mode', 24)->default('manual')->after('delivery_tarifa_km_publica');
                }
            });
        }

        if (!Schema::hasTable('bancos')) {
            Schema::create('bancos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('nombre', 120);
                $table->string('codigo', 40)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['activo'], 'idx_bancos_activo');
            });
        }

        if (!Schema::hasTable('tienda_cuentas_cobro')) {
            Schema::create('tienda_cuentas_cobro', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('sucursal_id');
                $table->unsignedBigInteger('metodo_pago_id');
                $table->unsignedBigInteger('banco_id')->nullable();
                $table->string('alias', 120);
                $table->string('titular', 160)->nullable();
                $table->string('numero_cuenta', 80)->nullable();
                $table->string('telefono', 40)->nullable();
                $table->string('email', 180)->nullable();
                $table->text('instrucciones')->nullable();
                $table->boolean('activo')->default(true);
                $table->unsignedInteger('orden')->default(0);
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['sucursal_id', 'activo'], 'idx_tienda_cuentas_cobro_sucursal_activo');
                $table->index(['metodo_pago_id'], 'idx_tienda_cuentas_cobro_metodo');
                $table->index(['banco_id'], 'idx_tienda_cuentas_cobro_banco');
            });
        }

        if (!Schema::hasTable('delivery_perfiles')) {
            Schema::create('delivery_perfiles', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('sucursal_id');
                $table->boolean('activo')->default(true);
                $table->boolean('disponible')->default(true);
                $table->string('vehiculo_tipo', 60);
                $table->string('vehiculo_descripcion', 180)->nullable();
                $table->string('vehiculo_placa', 30)->nullable();
                $table->string('vehiculo_foto_path', 255)->nullable();
                $table->decimal('costo_km_operativo', 18, 2)->default(0);
                $table->timestamp('ultimo_ping_at')->nullable();
                $table->timestamps();

                $table->unique('user_id', 'uq_delivery_perfiles_user');
                $table->index(['sucursal_id', 'activo', 'disponible'], 'idx_delivery_perfiles_branch_state');
            });
        }

        if (!Schema::hasTable('tienda_pedidos')) {
            Schema::create('tienda_pedidos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('carrito_id');
                $table->unsignedBigInteger('sucursal_id');
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->string('public_token', 64)->unique();
                $table->string('estado', 32)->default('pendiente_caja');
                $table->string('tipo_entrega', 24)->default('retiro');
                $table->string('payment_status', 32)->default('pendiente');
                $table->string('delivery_payment_mode', 32)->nullable();
                $table->unsignedBigInteger('tienda_cuenta_cobro_id')->nullable();
                $table->unsignedBigInteger('metodo_pago_id')->nullable();
                $table->unsignedBigInteger('banco_id')->nullable();
                $table->unsignedBigInteger('delivery_perfil_id')->nullable();
                $table->string('cliente_documento', 40);
                $table->string('cliente_nombre', 180);
                $table->string('cliente_telefono', 40)->nullable();
                $table->string('cliente_direccion', 255)->nullable();
                $table->string('tipo_operacion', 40)->nullable();
                $table->string('referencia_last6', 6)->nullable();
                $table->decimal('subtotal_ves', 18, 2)->default(0);
                $table->decimal('subtotal_usd', 18, 2)->default(0);
                $table->decimal('delivery_costo_ves', 18, 2)->default(0);
                $table->decimal('delivery_costo_usd', 18, 2)->default(0);
                $table->decimal('total_ves', 18, 2)->default(0);
                $table->decimal('total_usd', 18, 2)->default(0);
                $table->decimal('delivery_latitud', 11, 8)->nullable();
                $table->decimal('delivery_longitud', 11, 8)->nullable();
                $table->string('delivery_referencia', 255)->nullable();
                $table->decimal('delivery_distancia_km', 12, 3)->nullable();
                $table->unsignedInteger('delivery_eta_minutos')->nullable();
                $table->timestamp('pago_reportado_at')->nullable();
                $table->timestamp('asignado_at')->nullable();
                $table->timestamp('tomado_at')->nullable();
                $table->timestamp('en_ruta_at')->nullable();
                $table->timestamp('entregado_at')->nullable();
                $table->timestamp('finalizado_at')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->unique('carrito_id', 'uq_tienda_pedidos_carrito');
                $table->index(['sucursal_id', 'estado'], 'idx_tienda_pedidos_sucursal_estado');
                $table->index(['payment_status'], 'idx_tienda_pedidos_pago_estado');
                $table->index(['delivery_perfil_id', 'estado'], 'idx_tienda_pedidos_delivery_estado');
            });
        }

        if (!Schema::hasTable('tienda_pedido_items')) {
            Schema::create('tienda_pedido_items', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('pedido_id');
                $table->unsignedBigInteger('producto_id')->nullable();
                $table->string('descripcion', 255);
                $table->string('sku', 80)->nullable();
                $table->decimal('precio_unitario_ves', 18, 4)->default(0);
                $table->decimal('precio_unitario_usd', 18, 4)->default(0);
                $table->decimal('cantidad', 18, 4)->default(0);
                $table->decimal('total_ves', 18, 2)->default(0);
                $table->decimal('total_usd', 18, 2)->default(0);
                $table->timestamps();

                $table->index(['pedido_id'], 'idx_tienda_pedido_items_pedido');
                $table->index(['producto_id'], 'idx_tienda_pedido_items_producto');
            });
        }

        if (Schema::hasTable('roles')) {
            $roleColumns = Schema::getColumnListing('roles');
            $payload = [
                'updated_at' => now(),
            ];

            if (in_array('nombre', $roleColumns, true)) {
                $payload['nombre'] = 'delivery';
            }
            if (in_array('descripcion', $roleColumns, true)) {
                $payload['descripcion'] = 'Repartidor operativo de pedidos online.';
            }
            if (in_array('codigo', $roleColumns, true)) {
                $payload['codigo'] = 'delivery';
            }
            if (in_array('created_at', $roleColumns, true)) {
                $payload['created_at'] = now();
            }

            $match = [];
            if (in_array('nombre', $roleColumns, true)) {
                $match['nombre'] = 'delivery';
            } elseif (in_array('codigo', $roleColumns, true)) {
                $match['codigo'] = 'delivery';
            }

            if ($match !== []) {
                DB::table('roles')->updateOrInsert($match, $payload);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tienda_pedido_items');
        Schema::dropIfExists('tienda_pedidos');
        Schema::dropIfExists('delivery_perfiles');
        Schema::dropIfExists('tienda_cuentas_cobro');
        Schema::dropIfExists('bancos');

        if (Schema::hasTable('sucursales')) {
            Schema::table('sucursales', function (Blueprint $table): void {
                foreach ([
                    'delivery_dispatch_mode',
                    'delivery_tarifa_km_publica',
                    'delivery_activo',
                    'tienda_whatsapp_url',
                    'tienda_longitud',
                    'tienda_latitud',
                ] as $column) {
                    if (Schema::hasColumn('sucursales', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
