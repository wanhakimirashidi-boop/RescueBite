<?php

// ML Unsold Risk Prediction

namespace App\Services;

use App\Models\FoodListingPredictionSnapshot;
use Rubix\ML\Datasets\Labeled;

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
                'snapshot_created_at' => $snapshot->created_at,
                'outcome_recorded_at' => $snapshot->outcome_recorded_at,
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


    // ONLINE REPO: Rubix for Decision-Tree || we installed the whole package and uses their classes & composer will auto fin its dependencies
    // Converts prepared examples into the samples and labels expected by Rubix ML
    public function getLabeledDataset(): Labeled
    {
        $trainingExamples = $this->getTrainingExamples();   // getTrainingExamples contain snapshots (function above)

        return $this->makeLabeledDataset($trainingExamples);
    }

    // Builds a Rubix dataset from a selected set of prepared examples.
    public function makeLabeledDataset(array $trainingExamples): Labeled
    {
        $samples = [];
        $labels = [];

        foreach ($trainingExamples as $trainingExample) {
            $features = $trainingExample['features'];

            $samples[] = [
                $features['category'],
                (float) $features['initial_quantity'],
                $features['original_price'],
                $features['discounted_price'],
                $features['pickup_day_of_week'],
            ];

            $label = 'no_unsold_quantity';

            if ($trainingExample['has_unsold_quantity']) {
                $label = 'has_unsold_quantity';
            }

            $labels[] = $label;
        }

        // Pass these list to Rubix
        return new Labeled($samples, $labels);
    }
}
