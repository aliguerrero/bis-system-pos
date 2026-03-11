<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'rif',
        'razon_social',
        'email',
        'telefono',
        'direccion',
        'categoria',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'producto_proveedores', 'proveedor_id', 'producto_id')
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
