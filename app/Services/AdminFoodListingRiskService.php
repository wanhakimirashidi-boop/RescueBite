<?php

namespace App\Services;

use App\MachineLearning\FoodListingRiskTree;
use App\Models\FoodListingPredictionSnapshot;
use Rubix\ML\Classifiers\ClassificationTree;

class AdminFoodListingRiskService
{
    protected $modelStorageService;
    protected $predictionService;

    public function __construct(
        FoodListingModelStorageService $modelStorageService,
        FoodListingRiskPredictionService $predictionService
    ) {
        $this->modelStorageService = $modelStorageService;
        $this->predictionService = $predictionService;
    }

    // Prepares predictions for active listings, optionally limited to one outlet
    public function getPredictions($outletId = null): array
    {
        // load the saved $decisionTree (has_unsold OR no_unsold_quantity)
        $decisionTree = $this->modelStorageService->load();

        if (!$decisionTree) {
            return ['model_available' => false, 'saved_evaluation' => null, 'predictions' => []];
        }

        // read COUNTS from the saved tree
        $savedEvaluation = null;

        if ($decisionTree instanceof FoodListingRiskTree) {
            $savedEvaluation = $decisionTree->getEvaluationMetrics();
        }

        $predictions = $this->getPredictionsForTree($decisionTree, $outletId);

        // return the listing and its predicted answer
        return ['model_available' => true, 'saved_evaluation' => $savedEvaluation, 'predictions' => $predictions];
    }

    // Uses an existing tree for eligible listings, including the experimental preview.
    public function getPredictionsForTree(ClassificationTree $decisionTree, $outletId = null, $listingLimit = null): array
    {
        // find eligible active lisitng snapshots
        $snapshots = FoodListingPredictionSnapshot::with('foodListing.vendorOutlet')
            ->where('eligible_for_training', true)
            ->whereNull('outcome_recorded_at')
            ->where('pickup_deadline_at', '>', now())
            ->whereHas('foodListing', function ($listingQuery) use ($outletId) {
                $listingQuery->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->where('quantity', '>', 0);

                if ($outletId) {
                    $listingQuery->where('vendor_outlet_id', $outletId);
                }
            })
            ->orderBy('pickup_deadline_at')
            ->orderBy('id');

        if ($listingLimit) {
            $snapshots->limit($listingLimit);
        }

        $snapshots = $snapshots->get();


        $predictions = [];

        // ask prediction service about each snapshot
        foreach ($snapshots as $snapshot) {
            $prediction = $this->predictionService->predict($decisionTree, $snapshot);

            if ($prediction) {
                $predictions[] = [
                    'food_listing' => $snapshot->foodListing,
                    'initial_quantity' => $snapshot->initial_quantity,
                    'prediction' => $prediction,
                ];
            }
        }

        return $predictions;
    }
}
