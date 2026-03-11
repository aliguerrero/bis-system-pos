<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaCarrito extends Model
{
    protected $table = 'tienda_carritos';

    protected $fillable = [
        'scope_token',
        'estado',
        'sucursal_origen_id',
        'equipo_origen_id',
        'cliente_id',
        'cliente_documento',
        'cliente_nombre',
        'expires_at',
        'lock_equipo_id',
        'lock_expires_at',
        'venta_id',
        'meta_json',
    ];

    protected $casts = [
        'sucursal_origen_id' => 'integer',
        'equipo_origen_id' => 'integer',
        'cliente_id' => 'integer',
        'lock_equipo_id' => 'integer',
        'venta_id' => 'integer',
        'meta_json' => 'array',
        'expires_at' => 'datetime',
        'lock_expires_at' => 'datetime',
    ];
}
