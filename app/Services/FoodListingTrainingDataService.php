<?php

// ML Unsold Risk Prediction

namespace App\Services;

use App\Models\FoodListingPredictionSnapshot;

class FoodListingTrainingDataService
{
    // Prepares creation-time details and their recorded outcomes for future model training.
    public function getTrainingExamples(): array
    {
        $snapshots = FoodListingPredictionSnapshot::where('eligible_for_training', true)
            ->whereNotNull('outcome_recorded_at')
            ->whereNotNull('unsold_quantity')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $trainingExamples = [];

        // For each snapshot, create a training example with features and outcome (has_unsold_quantity)
        foreach ($snapshots as $snapshot) {
            
            // these code checks for both unsold_quantity > 0 and unsold_quantity = 0, and lastly set the boolean accordingly
            $hasUnsoldQuantity = false;

            if ($snapshot->unsold_quantity > 0) {
                $hasUnsoldQuantity = true;
            }

            // db copies & snapshot these arrays
            $trainingExamples[] = [
                'features' => [
                    'category' => $snapshot->category,
                    'initial_quantity' => (int) $snapshot->initial_quantity,
                    'original_price' => (float) $snapshot->original_price,
                    'discounted_price' => (float) $snapshot->discounted_price,
                    'pickup_day_of_week' => $snapshot->pickup_deadline_at->dayOfWeek,
                ],
                'has_unsold_quantity' => $hasUnsoldQuantity,
            ];
        }

        return $trainingExamples;
    }
}
