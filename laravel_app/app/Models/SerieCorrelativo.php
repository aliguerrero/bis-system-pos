<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerieCorrelativo extends Model
{
    protected $table = 'series_correlativos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sucursal_id',
        'terminal',
        'tipo_documento',
        'prefijo',
        'correlativo_actual',
        'longitud',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sucursal_id' => 'integer',
            'correlativo_actual' => 'integer',
            'longitud' => 'integer',
            'activo' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }
}
