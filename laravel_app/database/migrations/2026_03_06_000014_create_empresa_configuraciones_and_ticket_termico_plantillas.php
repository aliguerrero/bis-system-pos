<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            Schema::create('empresa_configuraciones', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre_comercial', 150)->nullable();
                $table->string('razon_social', 180)->nullable();
                $table->string('documento_fiscal', 40)->nullable();
                $table->string('telefono_principal', 60)->nullable();
                $table->string('telefono_secundario', 60)->nullable();
                $table->string('email', 120)->nullable();
                $table->string('sitio_web', 180)->nullable();
                $table->string('ciudad', 80)->nullable();
                $table->string('estado_region', 80)->nullable();
                $table->string('pais', 80)->nullable();
                $table->string('slogan', 160)->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->text('direccion_fiscal')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ticket_termico_plantillas')) {
            Schema::create('ticket_termico_plantillas', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 60)->unique();
                $table->string('nombre', 120);
                $table->unsignedSmallInteger('ancho_mm');
                $table->string('tipo_impresion', 40)->default('browser');
                $table->boolean('activa')->default(true);
                $table->json('configuracion_json')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('empresa_configuraciones')) {
            DB::table('empresa_configuraciones')->updateOrInsert(
                ['codigo' => 'principal'],
                [
                    'nombre_comercial' => null,
                    'razon_social' => null,
                    'documento_fiscal' => null,
                    'telefono_principal' => null,
                    'telefono_secundario' => null,
                    'email' => null,
                    'sitio_web' => null,
                    'ciudad' => null,
                    'estado_region' => null,
                    'pais' => 'Venezuela',
                    'slogan' => null,
                    'logo_path' => null,
                    'direccion_fiscal' => null,
                    'activo' => 1,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        if (Schema::hasTable('ticket_termico_plantillas')) {
            foreach ([58, 80] as $width) {
                $code = sprintf('ticket_%smm', $width);
                DB::table('ticket_termico_plantillas')->updateOrInsert(
                    ['codigo' => $code],
                    [
                        'nombre' => sprintf('Ticket %s mm', $width),
                        'ancho_mm' => $width,
                        'tipo_impresion' => 'browser',
                        'activa' => 1,
                        'configuracion_json' => json_encode($this->defaultTicketTemplateConfig($width), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_termico_plantillas');
        Schema::dropIfExists('empresa_configuraciones');
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultTicketTemplateConfig(int $width): array
    {
        $isSmall = $width <= 58;

        return [
            'impresion' => [
                'copias' => 1,
                'auto_imprimir' => false,
                'abrir_gaveta' => false,
                'corte_final' => true,
                'etiqueta_copia' => 'COPIA',
            ],
            'encabezado' => [
                'mostrar_logo' => true,
                'alineacion' => 'center',
                'mostrar_nombre_comercial' => true,
                'mostrar_razon_social' => !$isSmall,
                'mostrar_documento_fiscal' => true,
                'mostrar_telefonos' => true,
                'mostrar_email' => false,
                'mostrar_sitio_web' => false,
                'mostrar_direccion' => true,
                'mostrar_sucursal' => true,
                'mostrar_fecha_hora' => true,
                'mostrar_numero_documento' => true,
                'linea_personalizada' => '',
            ],
            'detalle' => [
                'mostrar_cliente' => true,
                'mostrar_cajero' => true,
                'mostrar_sku' => !$isSmall,
                'mostrar_precio_unitario' => true,
                'mostrar_descuentos' => true,
                'mostrar_formas_pago' => true,
                'mostrar_cambio' => true,
                'mostrar_impuestos' => true,
                'mostrar_igtf' => true,
                'mostrar_totales_alternos' => true,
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
                'mostrar_gracias' => true,
                'mensaje_gracias' => 'Gracias por su compra',
                'nota_legal' => '',
                'mostrar_qr' => false,
                'texto_qr' => '',
                'mostrar_linea_corte' => true,
                'mostrar_etiqueta_copia' => false,
            ],
        ];
    }
};
