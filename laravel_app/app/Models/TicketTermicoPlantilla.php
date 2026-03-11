<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketTermicoPlantilla extends Model
{
    protected $table = 'ticket_termico_plantillas';

    protected $fillable = [
        'codigo',
        'nombre',
        'ancho_mm',
        'tipo_impresion',
        'activa',
        'configuracion_json',
    ];

    protected $casts = [
        'activa' => 'boolean',
        'configuracion_json' => 'array',
    ];
}
