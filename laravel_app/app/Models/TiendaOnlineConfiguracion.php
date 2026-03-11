<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaOnlineConfiguracion extends Model
{
    protected $table = 'tienda_online_configuraciones';

    protected $fillable = [
        'codigo',
        'activa',
        'carrito_ttl_minutos',
        'mensaje_caja',
        'url_publica_base',
        'qr_template_json',
    ];

    protected $casts = [
        'activa' => 'boolean',
        'carrito_ttl_minutos' => 'integer',
        'qr_template_json' => 'array',
    ];
}
