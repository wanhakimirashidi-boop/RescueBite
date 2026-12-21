<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'consumer_id',
        'food_listing_id',
        'quantity',
        'verify_code',
        'status',
        'claimed_at',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
        'quantity' => 'integer',
    ];

    public function consumer(): BelongsTo
    {
        // withTrashed will include SoftDelete hidden data into relationships
        return $this->belongsTo(User::class, 'consumer_id')->withTrashed();
    }

    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class)->withTrashed();
    }

}
