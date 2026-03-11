<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('metodos_pago')) {
            Schema::table('metodos_pago', function (Blueprint $table): void {
                if (!Schema::hasColumn('metodos_pago', 'usa_en_caja')) {
                    $table->boolean('usa_en_caja')->default(true)->after('permite_cambio');
                }
                if (!Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja')) {
                    $table->boolean('usa_en_apertura_caja')->default(false)->after('usa_en_caja');
                }
                if (!Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre')) {
                    $table->boolean('requiere_declaracion_cierre')->default(false)->after('usa_en_apertura_caja');
                }
                if (!Schema::hasColumn('metodos_pago', 'participa_arqueo_caja')) {
                    $table->boolean('participa_arqueo_caja')->default(false)->after('requiere_declaracion_cierre');
                }
                if (!Schema::hasColumn('metodos_pago', 'abre_gaveta')) {
                    $table->boolean('abre_gaveta')->default(false)->after('participa_arqueo_caja');
                }
                if (!Schema::hasColumn('metodos_pago', 'orden_caja')) {
                    $table->unsignedInteger('orden_caja')->default(0)->after('abre_gaveta');
                }
            });

            DB::statement("
                UPDATE metodos_pago
                SET
                    usa_en_caja = 1,
                    usa_en_apertura_caja = CASE
                        WHEN COALESCE(permite_cambio, 0) = 1 THEN 1
                        WHEN LOWER(COALESCE(tipo, '')) IN ('efectivo', 'transferencia') THEN 1
                        ELSE 0
                    END,
                    requiere_declaracion_cierre = CASE
                        WHEN COALESCE(permite_cambio, 0) = 1 THEN 1
                        WHEN LOWER(COALESCE(tipo, '')) IN ('efectivo', 'transferencia') THEN 1
                        ELSE 0
                    END,
                    participa_arqueo_caja = CASE
                        WHEN COALESCE(permite_cambio, 0) = 1 THEN 1
                        WHEN LOWER(COALESCE(tipo, '')) IN ('efectivo', 'transferencia') THEN 1
                        ELSE 0
                    END,
                    abre_gaveta = CASE
                        WHEN LOWER(COALESCE(tipo, '')) = 'efectivo' THEN 1
                        ELSE 0
                    END,
                    orden_caja = id
            ");
        }

        if (!Schema::hasTable('pos_caja_sesion_detalles')) {
            Schema::create('pos_caja_sesion_detalles', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('sesion_id');
                $table->unsignedBigInteger('metodo_pago_id');
                $table->string('moneda', 10)->default('VES');
                $table->unsignedInteger('orden_caja')->default(0);
                $table->decimal('monto_apertura', 18, 2)->default(0);
                $table->decimal('tasa_apertura_ves', 18, 6)->nullable();
                $table->decimal('monto_apertura_ves', 18, 2)->default(0);
                $table->decimal('monto_cierre_declarado', 18, 2)->nullable();
                $table->decimal('tasa_cierre_ves', 18, 6)->nullable();
                $table->decimal('monto_cierre_declarado_ves', 18, 2)->nullable();
                $table->decimal('monto_teorico', 18, 2)->nullable();
                $table->decimal('monto_teorico_ves', 18, 2)->nullable();
                $table->decimal('diferencia', 18, 2)->nullable();
                $table->decimal('diferencia_ves', 18, 2)->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->unique(['sesion_id', 'metodo_pago_id'], 'uniq_pos_caja_sesion_metodo');
                $table->index(['sesion_id'], 'idx_pos_caja_detalle_sesion');
                $table->index(['metodo_pago_id'], 'idx_pos_caja_detalle_metodo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pos_caja_sesion_detalles')) {
            Schema::dropIfExists('pos_caja_sesion_detalles');
        }

        if (!Schema::hasTable('metodos_pago')) {
            return;
        }

        Schema::table('metodos_pago', function (Blueprint $table): void {
            foreach ([
                'usa_en_caja',
                'usa_en_apertura_caja',
                'requiere_declaracion_cierre',
                'participa_arqueo_caja',
                'abre_gaveta',
                'orden_caja',
            ] as $column) {
                if (Schema::hasColumn('metodos_pago', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
