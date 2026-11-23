<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'description',
        'expiration_date',
        'cost_price',   
        'classification_id',
        'generic_name',
        'selling_price',
        'stock_quantity',
        'actual_quantity',
        'barcode',
    ];

    /** A product is expired from its expiry date onwards. */
    public function isExpired(): bool
    {
        return $this->expiration_date && $this->expiration_date <= now()->toDateString();
    }

    public function sales()
    {
        return $this->belongsTo(SaleItem::class, 'product_id');
    }

    /**
     * Get the classification that owns the product.
     */
    public function classification()
    {
        return $this->belongsTo(Classification::class);
    }
}
