<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $fillable = ['uuid', 'name', 'prefix', 'key_hash', 'is_active', 'pending_sales', 'last_seen_at'];

    protected $hidden = ['key_hash'];

    protected $casts = ['is_active' => 'boolean', 'last_seen_at' => 'datetime'];
}
