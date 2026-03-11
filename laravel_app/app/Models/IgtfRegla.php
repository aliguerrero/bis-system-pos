<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IgtfRegla extends Model
{
    protected $table = 'igtf_reglas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'porcentaje',
        'moneda',
        'descripcion',
        'vigencia_inicio',
        'vigencia_fin',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
