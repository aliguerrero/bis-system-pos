<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuentaFinancieraMovimiento extends Model
{
    protected $table = 'cuentas_financieras_movimientos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cuenta_financiera_id',
        'nota_credito_debito_id',
        'user_id',
        'tipo_registro',
        'naturaleza',
        'moneda',
        'monto',
        'monto_usd',
        'monto_ves',
        'tasa_ves',
        'saldo_anterior',
        'saldo_resultante',
        'referencia',
        'descripcion',
        'fecha_operacion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'monto_usd' => 'decimal:2',
            'monto_ves' => 'decimal:2',
            'tasa_ves' => 'decimal:6',
            'saldo_anterior' => 'decimal:2',
            'saldo_resultante' => 'decimal:2',
            'fecha_operacion' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function cuentaFinanciera(): BelongsTo
    {
        return $this->belongsTo(CuentaFinanciera::class, 'cuenta_financiera_id');
    }

    public function nota(): BelongsTo
    {
        return $this->belongsTo(NotaCreditoDebito::class, 'nota_credito_debito_id');
    }
}
