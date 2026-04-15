<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cuentas_financieras')) {
            Schema::create('cuentas_financieras', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('nombre', 120);
                $table->string('institucion', 120)->nullable();
                $table->string('tipo_cuenta', 30)->default('corriente');
                $table->string('moneda', 10)->default('VES');
                $table->string('titular', 160)->nullable();
                $table->string('documento_titular', 40)->nullable();
                $table->string('numero_cuenta', 80)->nullable();
                $table->string('telefono', 40)->nullable();
                $table->string('email', 180)->nullable();
                $table->text('descripcion')->nullable();
                $table->decimal('saldo_inicial', 18, 2)->default(0);
                $table->decimal('saldo_actual', 18, 2)->default(0);
                $table->boolean('permite_saldo_negativo')->default(false);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['activo', 'moneda'], 'idx_cuentas_financieras_estado_moneda');
            });
        }

        if (!Schema::hasTable('cuenta_financiera_metodo_pago')) {
            Schema::create('cuenta_financiera_metodo_pago', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('cuenta_financiera_id');
                $table->unsignedBigInteger('metodo_pago_id');
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('es_predeterminada')->default(false);
                $table->timestamps();

                $table->unique(
                    ['cuenta_financiera_id', 'metodo_pago_id'],
                    'uq_cuenta_financiera_metodo_pago_rel'
                );
                $table->index(['metodo_pago_id'], 'idx_cuenta_financiera_metodo_pago_metodo');
            });
        }

        if (!Schema::hasTable('cuentas_financieras_movimientos')) {
            Schema::create('cuentas_financieras_movimientos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('cuenta_financiera_id');
                $table->unsignedBigInteger('nota_credito_debito_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('tipo_registro', 40)->default('ajuste_manual');
                $table->string('naturaleza', 20);
                $table->string('moneda', 10)->default('VES');
                $table->decimal('monto', 18, 2)->default(0);
                $table->decimal('monto_usd', 18, 2)->default(0);
                $table->decimal('monto_ves', 18, 2)->default(0);
                $table->decimal('tasa_ves', 18, 6)->nullable();
                $table->decimal('saldo_anterior', 18, 2)->default(0);
                $table->decimal('saldo_resultante', 18, 2)->default(0);
                $table->string('referencia', 80)->nullable();
                $table->string('descripcion', 190)->nullable();
                $table->dateTime('fecha_operacion')->nullable();
                $table->timestamps();

                $table->index(['cuenta_financiera_id', 'created_at'], 'idx_cuentas_financieras_movimientos_cuenta');
                $table->index(['nota_credito_debito_id'], 'idx_cuentas_financieras_movimientos_nota');
            });
        }

        if (Schema::hasTable('notas_credito_debito')) {
            Schema::table('notas_credito_debito', function (Blueprint $table): void {
                if (!Schema::hasColumn('notas_credito_debito', 'codigo')) {
                    $table->string('codigo', 60)->nullable()->after('id');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'sucursal_id')) {
                    $table->unsignedSmallInteger('sucursal_id')->nullable()->after('codigo');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'venta_id')) {
                    $table->unsignedBigInteger('venta_id')->nullable()->after('original_documento_id');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'cuenta_financiera_id')) {
                    $table->unsignedBigInteger('cuenta_financiera_id')->nullable()->after('venta_id');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'metodo_pago_id')) {
                    $table->unsignedBigInteger('metodo_pago_id')->nullable()->after('cuenta_financiera_id');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('metodo_pago_id');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'estado')) {
                    $table->string('estado', 20)->default('registrada')->after('tipo');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'categoria')) {
                    $table->string('categoria', 40)->nullable()->after('estado');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'tercero')) {
                    $table->string('tercero', 160)->nullable()->after('categoria');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'referencia')) {
                    $table->string('referencia', 80)->nullable()->after('tercero');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'descripcion')) {
                    $table->text('descripcion')->nullable()->after('motivo');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'moneda')) {
                    $table->string('moneda', 10)->default('VES')->after('monto');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'monto_usd')) {
                    $table->decimal('monto_usd', 18, 2)->default(0)->after('moneda');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'monto_ves')) {
                    $table->decimal('monto_ves', 18, 2)->default(0)->after('monto_usd');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'tasa_ves')) {
                    $table->decimal('tasa_ves', 18, 6)->nullable()->after('monto_ves');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'fecha_operacion')) {
                    $table->dateTime('fecha_operacion')->nullable()->after('tasa_ves');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'anulada_en')) {
                    $table->dateTime('anulada_en')->nullable()->after('fecha_operacion');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('creado_en');
                }
                if (!Schema::hasColumn('notas_credito_debito', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }

                $table->index(['estado', 'tipo'], 'idx_notas_credito_debito_estado_tipo');
                $table->index(['cuenta_financiera_id', 'fecha_operacion'], 'idx_notas_credito_debito_cuenta_fecha');
                $table->index(['metodo_pago_id'], 'idx_notas_credito_debito_metodo');
                $table->index(['sucursal_id'], 'idx_notas_credito_debito_sucursal');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notas_credito_debito')) {
            Schema::table('notas_credito_debito', function (Blueprint $table): void {
                foreach ([
                    'idx_notas_credito_debito_estado_tipo',
                    'idx_notas_credito_debito_cuenta_fecha',
                    'idx_notas_credito_debito_metodo',
                    'idx_notas_credito_debito_sucursal',
                ] as $index) {
                    try {
                        $table->dropIndex($index);
                    } catch (\Throwable) {
                    }
                }

                foreach ([
                    'updated_at',
                    'created_at',
                    'anulada_en',
                    'fecha_operacion',
                    'tasa_ves',
                    'monto_ves',
                    'monto_usd',
                    'moneda',
                    'descripcion',
                    'referencia',
                    'tercero',
                    'categoria',
                    'estado',
                    'user_id',
                    'metodo_pago_id',
                    'cuenta_financiera_id',
                    'venta_id',
                    'sucursal_id',
                    'codigo',
                ] as $column) {
                    if (Schema::hasColumn('notas_credito_debito', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('cuentas_financieras_movimientos');
        Schema::dropIfExists('cuenta_financiera_metodo_pago');
        Schema::dropIfExists('cuentas_financieras');
    }
};
