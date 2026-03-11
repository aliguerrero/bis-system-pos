<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_equipos')) {
            Schema::table('pos_equipos', function (Blueprint $table): void {
                if (!Schema::hasColumn('pos_equipos', 'cash_close_ticket_plantilla_codigo')) {
                    $table->string('cash_close_ticket_plantilla_codigo', 60)->nullable()->after('ticket_plantilla_codigo');
                }
                if (!Schema::hasColumn('pos_equipos', 'cash_close_auto_print')) {
                    $table->boolean('cash_close_auto_print')->default(false)->after('cash_close_ticket_plantilla_codigo');
                }
                if (!Schema::hasColumn('pos_equipos', 'cash_close_report_mode')) {
                    $table->string('cash_close_report_mode', 40)->nullable()->after('cash_close_auto_print');
                }
            });
        }

        if (Schema::hasTable('ticket_termico_plantillas')) {
            foreach ([58, 80] as $width) {
                $code = sprintf('cash_close_%smm', $width);
                DB::table('ticket_termico_plantillas')->updateOrInsert(
                    ['codigo' => $code],
                    [
                        'nombre' => sprintf('Cierre de caja %s mm', $width),
                        'ancho_mm' => $width,
                        'tipo_impresion' => 'browser',
                        'activa' => 1,
                        'configuracion_json' => json_encode($this->defaultCashCloseTemplateConfig($width), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ticket_termico_plantillas')) {
            DB::table('ticket_termico_plantillas')
                ->whereIn('codigo', ['cash_close_58mm', 'cash_close_80mm'])
                ->delete();
        }

        if (Schema::hasTable('pos_equipos')) {
            Schema::table('pos_equipos', function (Blueprint $table): void {
                foreach ([
                    'cash_close_report_mode',
                    'cash_close_auto_print',
                    'cash_close_ticket_plantilla_codigo',
                ] as $column) {
                    if (Schema::hasColumn('pos_equipos', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultCashCloseTemplateConfig(int $width): array
    {
        $isSmall = $width <= 58;

        return [
            'impresion' => [
                'copias' => 1,
                'auto_imprimir' => false,
                'abrir_gaveta' => false,
                'corte_final' => true,
                'etiqueta_copia' => 'CIERRE',
            ],
            'encabezado' => [
                'mostrar_logo' => true,
                'alineacion' => 'center',
                'mostrar_nombre_comercial' => true,
                'mostrar_razon_social' => !$isSmall,
                'mostrar_documento_fiscal' => true,
                'mostrar_telefonos' => false,
                'mostrar_email' => false,
                'mostrar_sitio_web' => false,
                'mostrar_direccion' => false,
                'mostrar_sucursal' => true,
                'mostrar_fecha_hora' => true,
                'mostrar_numero_documento' => true,
                'linea_personalizada' => 'Cierre de caja',
            ],
            'detalle' => [
                'mostrar_usuario_apertura' => true,
                'mostrar_usuario_cierre' => true,
                'mostrar_apertura' => true,
                'mostrar_totales_operacion' => true,
                'mostrar_totales_por_metodo' => true,
                'mostrar_arqueo' => true,
                'mostrar_facturas' => !$isSmall,
                'mostrar_observaciones' => true,
                'mostrar_diferencia' => true,
            ],
            'formato' => [
                'familia_fuente' => 'mono',
                'tamano_base' => $isSmall ? 10 : 11,
                'tamano_titulo' => $isSmall ? 13 : 15,
                'altura_linea' => $isSmall ? 1.22 : 1.28,
                'densidad' => $isSmall ? 'compacta' : 'normal',
                'estilo_separador' => 'guiones',
                'escala_logo' => $isSmall ? 0.72 : 0.92,
            ],
            'pie' => [
                'mostrar_gracias' => false,
                'mensaje_gracias' => '',
                'nota_legal' => 'Resumen generado al cerrar la caja.',
                'mostrar_qr' => false,
                'codigo_tipo' => 'qr',
                'texto_qr' => '',
                'tamano_qr' => $isSmall ? 96 : 112,
                'mostrar_linea_corte' => true,
                'mostrar_etiqueta_copia' => false,
            ],
        ];
    }
};
