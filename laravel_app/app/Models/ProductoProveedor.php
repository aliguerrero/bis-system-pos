<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoProveedor extends Model
{
    protected $table = 'producto_proveedores';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'producto_id',
        'proveedor_id',
        'codigo_proveedor',
        'costo_referencia',
        'moneda',
        'plazo_entrega_dias',
        'es_principal',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'producto_id' => 'integer',
            'proveedor_id' => 'integer',
            'costo_referencia' => 'decimal:6',
            'plazo_entrega_dias' => 'integer',
            'es_principal' => 'boolean',
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}

