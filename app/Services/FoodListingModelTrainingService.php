<?php

namespace App\Services;

use App\MachineLearning\FoodListingRiskTree;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Labeled;

// ONLINE REPO: Rubix for Dicision Tree

class FoodListingModelTrainingService
{
    // Trains a small decision tree only when both outcomes have enough examples
    public function train(Labeled $trainingDataset): ?ClassificationTree
    {
        $labels = $trainingDataset->labels();
        $noUnsoldCount = 0;
        $unsoldCount = 0;

        // Count examples with each answers (no_unsold_quantity & has_unsold_quantity)
        foreach ($labels as $label) {
            if ($label === 'no_unsold_quantity') {
                $noUnsoldCount++;
            } elseif ($label === 'has_unsold_quantity') {
                $unsoldCount++;
            } else {
                return null;
            }
        }

        // return null if dataset has < 20 examples or < 5 of answers(no_unsold_quantity & has_unsold_quantity)
        if ($trainingDataset->numSamples() < 20 || $noUnsoldCount < 5 || $unsoldCount < 5) {
            return null;
        }

        // Otherwise, create a decision tree & call Rubix's train() method
        // Consider every dataset feature at each split instead of Rubix's random subset.
        $featureCount = $trainingDataset->numFeatures();
        $decisionTree = new FoodListingRiskTree(3, 5, 1e-7, $featureCount);
        $decisionTree->train($trainingDataset);

        return $decisionTree;
    }
}
