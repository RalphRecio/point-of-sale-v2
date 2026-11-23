<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classification extends Model
{
    use HasFactory;

    protected $table = 'classification';

    protected $fillable = [
        'description',
        'color',
    ];

    /**
     * Get the products for the classification.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
