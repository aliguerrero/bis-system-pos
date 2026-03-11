<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Producto extends Model
{
    protected $table = 'productos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'nombre',
        'descripcion',
        'imagen',
        'unidad',
        'impuesto_id',
        'categoria_id',
        'tipo_producto',
        'modo_composicion',
        'moneda',
        'costo_base',
        'margen_ganancia_pct',
        'redondear_precio',
        'redondeo_precision',
        'precio_base',
        'stock_min',
        'stock_max',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'costo_base' => 'decimal:4',
            'margen_ganancia_pct' => 'decimal:4',
            'redondear_precio' => 'boolean',
            'redondeo_precision' => 'decimal:4',
            'precio_base' => 'decimal:4',
            'stock_min' => 'decimal:4',
            'stock_max' => 'decimal:4',
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(Proveedor::class, 'producto_proveedores', 'producto_id', 'proveedor_id')
            ->withPivot([
                'codigo_proveedor',
                'costo_referencia',
                'moneda',
                'plazo_entrega_dias',
                'es_principal',
                'activo',
            ])
            ->withTimestamps();
    }
}
