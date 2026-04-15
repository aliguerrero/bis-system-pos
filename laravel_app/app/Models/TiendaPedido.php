<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaPedido extends Model
{
    protected $table = 'tienda_pedidos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'carrito_id',
        'sucursal_id',
        'cliente_id',
        'public_token',
        'estado',
        'tipo_entrega',
        'payment_status',
        'delivery_payment_mode',
        'tienda_cuenta_cobro_id',
        'metodo_pago_id',
        'banco_id',
        'delivery_perfil_id',
        'cliente_documento',
        'cliente_nombre',
        'cliente_telefono',
        'cliente_direccion',
        'tipo_operacion',
        'referencia_last6',
        'subtotal_ves',
        'subtotal_usd',
        'delivery_costo_ves',
        'delivery_costo_usd',
        'total_ves',
        'total_usd',
        'delivery_latitud',
        'delivery_longitud',
        'delivery_referencia',
        'delivery_distancia_km',
        'delivery_eta_minutos',
        'pago_reportado_at',
        'asignado_at',
        'tomado_at',
        'en_ruta_at',
        'entregado_at',
        'finalizado_at',
        'meta_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal_ves' => 'decimal:2',
            'subtotal_usd' => 'decimal:2',
            'delivery_costo_ves' => 'decimal:2',
            'delivery_costo_usd' => 'decimal:2',
            'total_ves' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'delivery_latitud' => 'decimal:8',
            'delivery_longitud' => 'decimal:8',
            'delivery_distancia_km' => 'decimal:3',
            'delivery_eta_minutos' => 'integer',
            'pago_reportado_at' => 'datetime',
            'asignado_at' => 'datetime',
            'tomado_at' => 'datetime',
            'en_ruta_at' => 'datetime',
            'entregado_at' => 'datetime',
            'finalizado_at' => 'datetime',
            'meta_json' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
