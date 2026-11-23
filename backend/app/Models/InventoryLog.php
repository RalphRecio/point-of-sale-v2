<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryLog extends Model
{
    use HasFactory;

    protected $table = 'inventory_log';

    protected $fillable = [
        'product_id',
        'change_type',
        'quantity_changed',
        'changed_at',
    ];
}
