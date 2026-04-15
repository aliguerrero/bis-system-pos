<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotaCreditoDebito extends Model
{
    protected $table = 'notas_credito_debito';

    public const ESTADO_REGISTRADA = 'registrada';
    public const ESTADO_ANULADA = 'anulada';
    public const TIPO_CREDITO = 'credito';
    public const TIPO_DEBITO = 'debito';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'codigo',
        'documento_fiscal_id',
        'original_documento_id',
        'sucursal_id',
        'venta_id',
        'cuenta_financiera_id',
        'metodo_pago_id',
        'user_id',
        'tipo',
        'estado',
        'categoria',
        'tercero',
        'referencia',
        'motivo',
        'descripcion',
        'monto',
        'moneda',
        'monto_usd',
        'monto_ves',
        'tasa_ves',
        'fecha_operacion',
        'creado_en',
        'anulada_en',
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
            'fecha_operacion' => 'datetime',
            'creado_en' => 'datetime',
            'anulada_en' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function cuentaFinanciera(): BelongsTo
    {
        return $this->belongsTo(CuentaFinanciera::class, 'cuenta_financiera_id');
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function movimientosFinancieros(): HasMany
    {
        return $this->hasMany(CuentaFinancieraMovimiento::class, 'nota_credito_debito_id');
    }
}
