<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One entry in the audit trail. Written through App\Support\Audit; never updated or deleted. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'action', 'subject_type', 'subject_id',
        'description', 'details', 'ip_address', 'device', 'created_at',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];
}
