<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaPedidoItem extends Model
{
    protected $table = 'tienda_pedido_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pedido_id',
        'producto_id',
        'descripcion',
        'sku',
        'precio_unitario_ves',
        'precio_unitario_usd',
        'cantidad',
        'total_ves',
        'total_usd',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_unitario_ves' => 'decimal:4',
            'precio_unitario_usd' => 'decimal:4',
            'cantidad' => 'decimal:4',
            'total_ves' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
