<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'sale_id',
        'amount',
        'payment_method',
        'payment_date',
        'created_at',
        'updated_at',
    ];

    public function sales()
    {
        return $this->belongsTo(Sales::class, 'sale_id');
    }
}
