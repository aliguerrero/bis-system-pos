<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaFinanciera extends Model
{
    protected $table = 'cuentas_financieras';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'institucion',
        'tipo_cuenta',
        'moneda',
        'titular',
        'documento_titular',
        'numero_cuenta',
        'telefono',
        'email',
        'descripcion',
        'saldo_inicial',
        'saldo_actual',
        'permite_saldo_negativo',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'saldo_inicial' => 'decimal:2',
            'saldo_actual' => 'decimal:2',
            'permite_saldo_negativo' => 'boolean',
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function metodosPago(): BelongsToMany
    {
        return $this->belongsToMany(
            MetodoPago::class,
            'cuenta_financiera_metodo_pago',
            'cuenta_financiera_id',
            'metodo_pago_id'
        )->withPivot(['orden', 'es_predeterminada'])->withTimestamps();
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(CuentaFinancieraMovimiento::class, 'cuenta_financiera_id');
    }
}
