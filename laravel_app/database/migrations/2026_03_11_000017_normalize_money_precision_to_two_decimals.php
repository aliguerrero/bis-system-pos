<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            'productos' => ['precio_base', 'costo_base'],
            'servicios' => ['tarifa'],
            'lista_precios_items' => ['precio'],
            'producto_proveedores' => ['costo_referencia'],
            'ventas_detalle' => ['precio_unitario', 'descuento', 'total'],
            'tienda_carrito_items' => ['precio_unitario', 'total'],
            'tasas_cambio' => ['valor'],
            'ventas' => ['subtotal', 'iva', 'igtf', 'total', 'tasa_valor_aplicada'],
            'pagos' => ['monto', 'tasa_valor_aplicada'],
            'ventas_credito' => ['tasa_emision_usd_ves'],
            'ventas_credito_abonos' => ['monto', 'tasa_valor_aplicada', 'monto_ves', 'monto_usd_equivalente'],
            'pos_caja_sesiones' => ['monto_apertura_usd_tasa_ves', 'monto_cierre_usd_tasa_ves'],
            'pos_caja_sesion_detalles' => [
                'monto_apertura',
                'tasa_apertura_ves',
                'monto_apertura_ves',
                'monto_teorico',
                'monto_teorico_ves',
                'monto_cierre_declarado',
                'monto_cierre_declarado_ves',
                'tasa_cierre_ves',
            ],
        ];

        foreach ($targets as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }

                DB::statement(
                    'UPDATE `' . $table . '` SET `' . $column . '` = ROUND(`' . $column . '`, 2) WHERE `' . $column . '` IS NOT NULL'
                );
            }
        }
    }

    public function down(): void
    {
        // No reversible sin historico de precision anterior.
    }
};

