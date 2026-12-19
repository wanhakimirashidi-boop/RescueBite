<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'unsold_quantity',
        'outcome_recorded_at',
        'eligible_for_training',
    ];

    // cast: read them as integers, decimals, or datetimes
    protected $casts = [
        'original_price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
        'pickup_start_at' => 'datetime',
        'pickup_deadline_at' => 'datetime',
        'unsold_quantity' => 'integer',
        'outcome_recorded_at' => 'datetime',
        'eligible_for_training' => 'boolean',
    ];


    // ML Snapshot belongs to a FoodListing
    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class)->withTrashed(); // Include soft-deleted FoodListings in the relationship
    }
}
