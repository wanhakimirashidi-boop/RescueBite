<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use Illuminate\Support\Facades\DB;

class FoodListingOutcomeService
{
    // Records the remaining listing for one eligible listing after its pickup deadline
    public function recordOutcome(FoodListing $foodListing): bool
    {
        // lockedListing prevents others from inteferring 
        return DB::transaction(function () use ($foodListing) {
            $lockedListing = FoodListing::whereKey($foodListing->id)->lockForUpdate()->first();

            // return 0 if listing not found or not expired (pickup deadline)
            if (!$lockedListing || $lockedListing->expiry_time->isFuture()) {
                return false;
            }


            $snapshot = FoodListingPredictionSnapshot::where('food_listing_id', $lockedListing->id)
                ->lockForUpdate()
                ->first();

            // return 0 if snapshot not found, not eligible for training, or outcome already recorded
            if (!$snapshot || !$snapshot->eligible_for_training || $snapshot->outcome_recorded_at) {
                return false;
            }

            // return 0 if snapshot "pickup deadline != pickup deadline" (expiry_time is food_listing_prediction_snapshots table, NOT item expiry)
            if (!$snapshot->pickup_deadline_at->equalTo($lockedListing->expiry_time)) {
                return false;
            }

            $snapshot->update([
                'unsold_quantity' => $lockedListing->quantity,
                'outcome_recorded_at' => now(),
            ]);

            return true;
        });
    }
}
