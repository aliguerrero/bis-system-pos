<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoComponente extends Model
{
    protected $table = 'producto_componentes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'producto_padre_id',
        'producto_componente_id',
        'cantidad',
        'merma_pct',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'merma_pct' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
