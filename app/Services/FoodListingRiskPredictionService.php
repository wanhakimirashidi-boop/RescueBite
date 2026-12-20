<?php

namespace App\Services;

use App\Models\FoodListingPredictionSnapshot;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Unlabeled;

class FoodListingRiskPredictionService
{
    protected $trainingDataService;

    public function __construct(FoodListingTrainingDataService $trainingDataService)
    {
        $this->trainingDataService = $trainingDataService;
    }

    // Predicts the outcome for one listing using its creation snapshot
    public function predict(ClassificationTree $decisionTree, FoodListingPredictionSnapshot $snapshot): ?string
    {
        if (!$decisionTree->trained() || !$snapshot->eligible_for_training || $snapshot->outcome_recorded_at) {
            return null;
        }

        if (!$snapshot->pickup_deadline_at || $snapshot->pickup_deadline_at->lessThanOrEqualTo(now())) {
            return null;
        }

        $foodListing = $snapshot->foodListing;

        if (!$foodListing || $foodListing->trashed() || $foodListing->status !== 'active' || $foodListing->quantity < 1) {
            return null;
        }

        if (!$snapshot->pickup_deadline_at->equalTo($foodListing->expiry_time)) {
            return null;
        }


        $features = $this->trainingDataService->getSnapshotFeatures($snapshot);     // getSnapshotFeatures: vendor listing details
        $sample = $this->trainingDataService->makeSample($features);                // change listing details into ordered list (avoid misconfigure variable value "category != 10.5")
        $predictions = $decisionTree->predict(new Unlabeled([$sample]));            // send listing details to the trained tree without an answer (has_unsold & no_unsold)

        return $predictions[0]; // take the first answer to the list [either has_unsold OR no_unsold_quantity]
    }
}
