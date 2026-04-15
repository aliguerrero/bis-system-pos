<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'tipo',
        'moneda',
        'icono_path',
        'activo',
        'permite_cambio',
        'usa_en_caja',
        'usa_en_apertura_caja',
        'requiere_declaracion_cierre',
        'participa_arqueo_caja',
        'abre_gaveta',
        'orden_caja',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'permite_cambio' => 'boolean',
            'usa_en_caja' => 'boolean',
            'usa_en_apertura_caja' => 'boolean',
            'requiere_declaracion_cierre' => 'boolean',
            'participa_arqueo_caja' => 'boolean',
            'abre_gaveta' => 'boolean',
            'orden_caja' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function cuentasFinancieras(): BelongsToMany
    {
        return $this->belongsToMany(
            CuentaFinanciera::class,
            'cuenta_financiera_metodo_pago',
            'metodo_pago_id',
            'cuenta_financiera_id'
        )->withPivot(['orden', 'es_predeterminada'])->withTimestamps();
    }
}
