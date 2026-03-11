<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaCarritoItem extends Model
{
    protected $table = 'tienda_carrito_items';

    protected $fillable = [
        'carrito_id',
        'producto_id',
        'descripcion',
        'sku',
        'precio_unitario',
        'impuesto_pct',
        'cantidad',
        'total',
    ];

    protected $casts = [
        'carrito_id' => 'integer',
        'producto_id' => 'integer',
        'precio_unitario' => 'decimal:4',
        'impuesto_pct' => 'decimal:4',
        'cantidad' => 'decimal:4',
        'total' => 'decimal:2',
    ];
}
