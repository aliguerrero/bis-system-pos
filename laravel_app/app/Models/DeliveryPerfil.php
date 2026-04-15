<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryPerfil extends Model
{
    protected $table = 'delivery_perfiles';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sucursal_id',
        'activo',
        'disponible',
        'vehiculo_tipo',
        'vehiculo_descripcion',
        'vehiculo_placa',
        'vehiculo_foto_path',
        'costo_km_operativo',
        'ultimo_ping_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'disponible' => 'boolean',
            'costo_km_operativo' => 'decimal:2',
            'ultimo_ping_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
