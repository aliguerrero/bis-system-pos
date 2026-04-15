<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventario_etiqueta_configuraciones')) {
            Schema::create('inventario_etiqueta_configuraciones', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->unsignedTinyInteger('version')->default(1);
                $table->json('configuracion_json')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        DB::table('inventario_etiqueta_configuraciones')->updateOrInsert(
            ['codigo' => 'global'],
            [
                'version' => 1,
                'configuracion_json' => json_encode([
                    'version' => 1,
                    'formato' => 'a4',
                    'layout' => [
                        'label_width_mm' => 50,
                        'label_height_mm' => 30,
                        'margin_top_mm' => 8,
                        'margin_right_mm' => 8,
                        'margin_bottom_mm' => 8,
                        'margin_left_mm' => 8,
                        'gap_h_mm' => 3,
                        'gap_v_mm' => 3,
                        'columns' => 4,
                        'thermal_orientation' => 'horizontal',
                        'align' => 'left',
                        'font_family' => 'Arial',
                        'font_size_pt' => 10,
                        'title_size_pt' => 11,
                        'price_size_pt' => 12,
                        'logo_width_mm' => 14,
                        'code_size_px' => 120,
                    ],
                    'contenido' => [
                        'mostrar_logo' => true,
                        'mostrar_empresa' => true,
                        'mostrar_producto' => true,
                        'mostrar_sku' => true,
                        'mostrar_precio' => true,
                        'mostrar_moneda' => true,
                        'mostrar_codigo' => true,
                        'codigo_tipo' => 'qr',
                        'texto_adicional' => '',
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_etiqueta_configuraciones');
    }
};
