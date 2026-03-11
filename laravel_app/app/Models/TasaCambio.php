<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TasaCambio extends Model
{
    protected $table = 'tasas_cambio';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'moneda_origen',
        'moneda_destino',
        'valor',
        'fuente',
        'proveedor_auto',
        'proveedor_config_json',
        'fecha',
        'vigencia_horas',
        'aprobado',
        'actualizada_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:6',
            'fecha' => 'date',
            'vigencia_horas' => 'integer',
            'aprobado' => 'boolean',
            'created_at' => 'datetime',
            'actualizada_en' => 'datetime',
        ];
    }
}
