<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiopagoConfiguracion extends Model
{
    protected $table = 'biopago_configuraciones';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'ambito',
        'sucursal_id',
        'equipo_id',
        'proveedor',
        'modo',
        'activo',
        'permite_fallback_manual',
        'timeout_segundos',
        'cierre_operativo_hora',
        'afiliacion_codigo',
        'terminal_codigo',
        'merchant_codigo',
        'api_base_url',
        'api_usuario_enc',
        'api_clave_enc',
        'ultima_prueba_at',
        'ultima_prueba_estado',
        'ultima_prueba_mensaje',
        'observaciones',
        'meta_json',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'permite_fallback_manual' => 'boolean',
            'timeout_segundos' => 'integer',
            'ultima_prueba_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

