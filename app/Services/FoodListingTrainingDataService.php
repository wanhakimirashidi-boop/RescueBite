<?php

// ML Unsold Risk Prediction

namespace App\Services;

use App\Models\FoodListingPredictionSnapshot;
use Rubix\ML\Datasets\Labeled;

class FoodListingTrainingDataService
{
    // Keep this order in sync with makeSample() so frozen candidates can be checked
    public const FEATURE_NAMES = ['category', 'initial_quantity', 'original_price', 'discounted_price', 'pickup_day_of_week'];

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
                'features' => $this->getSnapshotFeatures($snapshot),
                'has_unsold_quantity' => $hasUnsoldQuantity,
            ];
        }

        return $trainingExamples;
    }

    // Counts groups with the same model inputs but both recorded outcomes
    public function summarizeMatchingFeatures(array $trainingExamples): array
    {
        $featureGroups = [];

        foreach ($trainingExamples as $trainingExample) {
            $sample = $this->makeSample($trainingExample['features']);
            $featureKey = json_encode($sample, JSON_THROW_ON_ERROR);

            if (!isset($featureGroups[$featureKey])) {
                $featureGroups[$featureKey] = [
                    'listing_count' => 0,
                    'has_no_unsold' => false,
                    'has_unsold' => false,
                ];
            }

            $featureGroups[$featureKey]['listing_count']++;

            if ($trainingExample['has_unsold_quantity']) {
                $featureGroups[$featureKey]['has_unsold'] = true;
            } else {
                $featureGroups[$featureKey]['has_no_unsold'] = true;
            }
        }

        $mixedGroupCount = 0;
        $mixedListingCount = 0;

        foreach ($featureGroups as $featureGroup) {
            if ($featureGroup['has_no_unsold'] && $featureGroup['has_unsold']) {
                $mixedGroupCount++;
                $mixedListingCount += $featureGroup['listing_count'];
            }
        }

        return [
            'mixed_group_count' => $mixedGroupCount,
            'mixed_listing_count' => $mixedListingCount,
        ];
    }

    // Reads details saved when vendor created listing
    public function getSnapshotFeatures(FoodListingPredictionSnapshot $snapshot): array
    {
        return [
            'category' => $snapshot->category,
            'initial_quantity' => (int) $snapshot->initial_quantity,
            'original_price' => (float) $snapshot->original_price,
            'discounted_price' => (float) $snapshot->discounted_price,
            'pickup_day_of_week' => $snapshot->pickup_deadline_at->dayOfWeek,
        ];
    }

    // Uses the same feature IN ORDER for training examples and new predictions
    public function makeSample(array $features): array
    {
        return [
            $features['category'],
            (float) $features['initial_quantity'],
            $features['original_price'],
            $features['discounted_price'],
            $features['pickup_day_of_week'],
        ];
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

            $samples[] = $this->makeSample($features);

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
