<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosAdminRequest extends Model
{
    protected $table = 'pos_admin_requests';

    protected $fillable = [
        'action_key',
        'status',
        'requester_user_id',
        'requester_equipo_id',
        'requester_sucursal_id',
        'target_type',
        'target_id',
        'context_key',
        'title',
        'summary',
        'payload_hash',
        'payload_json',
        'expires_at',
        'approved_at',
        'approved_by_user_id',
        'rejected_at',
        'rejected_by_user_id',
        'decision_note',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
