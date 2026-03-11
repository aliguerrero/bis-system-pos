<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaConfiguracion extends Model
{
    protected $table = 'empresa_configuraciones';

    protected $fillable = [
        'codigo',
        'nombre_comercial',
        'razon_social',
        'documento_fiscal',
        'telefono_principal',
        'telefono_secundario',
        'email',
        'sitio_web',
        'instagram_url',
        'facebook_url',
        'tiktok_url',
        'whatsapp_url',
        'ciudad',
        'estado_region',
        'pais',
        'slogan',
        'logo_path',
        'direccion_fiscal',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];
}
