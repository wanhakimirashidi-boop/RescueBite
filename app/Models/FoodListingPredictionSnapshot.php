<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodListingPredictionSnapshot extends Model
{
    protected $fillable = [
        'food_listing_id',
        'category',
        'initial_quantity',
        'original_price',
        'discounted_price',
        'pickup_start_at',
        'pickup_deadline_at',
    ];

    protected $casts = [
        'original_price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
        'pickup_start_at' => 'datetime',
        'pickup_deadline_at' => 'datetime',
    ];
}
