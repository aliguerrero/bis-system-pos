<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiendaCuentaCobro extends Model
{
    protected $table = 'tienda_cuentas_cobro';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sucursal_id',
        'metodo_pago_id',
        'banco_id',
        'alias',
        'titular',
        'numero_cuenta',
        'telefono',
        'email',
        'instrucciones',
        'activo',
        'orden',
        'meta_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'orden' => 'integer',
            'meta_json' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
