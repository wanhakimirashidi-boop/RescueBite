<?php

namespace App\Services;

use Rubix\ML\Datasets\Unlabeled;

class FoodListingModelEvaluationService
{
    protected $trainingDataService;
    protected $modelTrainingService;

    public function __construct(
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelTrainingService $modelTrainingService
    ) {
        $this->trainingDataService = $trainingDataService;
        $this->modelTrainingService = $modelTrainingService;
    }

// FLOW IS: Get $traningExample (snapshot), $testLabels (real answers), $predictions (tree's answers), and $baselineLabel (common answers)


    // Takes the oldest examples as candidate for training
    public function evaluate(array $trainingExamples): ?array
    {
        // trainingExamples: completed listing snapshots (sort old ot new) from FoodListingTrainingDataService.php
        $exampleCount = count($trainingExamples);

        // exampleCount holds "COUNT" value from each snapshots
        if ($exampleCount < 25) {
            return null;
        }

        // check snapshot against its before (i=1: compare snapshot 1 with snapshot 0: if 1 has older snapshot return null)
        for ($i = 1; $i < $exampleCount; $i++) {
            if ($trainingExamples[$i]['snapshot_created_at']->lessThan($trainingExamples[$i - 1]['snapshot_created_at'])) {
                return null; 
            }
        }

        // SPLIT THE EXAMPLE
        // use exampleCount = 30 as e.g: 30 * 0.8 = 24
        $trainingCount = (int) floor($exampleCount * 0.8);
        $earlierExamples = array_slice($trainingExamples, 0, $trainingCount);   // oldest examples: 24
        $testExamples = array_slice($trainingExamples, $trainingCount);         // newest examples: 6
        

        // REMOVE ANSWERS(no_unsold_quantity & has_unsold_quantity) THAT WERE NOT KNOWN YET
        // $testPeriodStart is the creation time of the first test snapshot
        $testPeriodStart = $testExamples[0]['snapshot_created_at'];
        $availableTrainingExamples = [];

        // for each older example (accept only outcome recoded before test period began)
        foreach ($earlierExamples as $earlierExample) {
            if ($earlierExample['outcome_recorded_at']->lessThan($testPeriodStart)) {
                $availableTrainingExamples[] = $earlierExample;
            }
        }   //e.g; 1st test snaptop created 10AM, Older Listing A outcome recorded at 9 AM (include) B outcome recorded at 11AM (skip)

        


        // PREPARE DATASETS & TRAIN THE TREE
        $trainingDataset = $this->trainingDataService->makeLabeledDataset($availableTrainingExamples);  // convert older listings ($availableTrainingExample) into Rubix Labeled dataset
        $testDataset = $this->trainingDataService->makeLabeledDataset($testExamples);                   // same as above but passes the NEWER $testExamples instead
        $decisionTree = $this->modelTrainingService->train($trainingDataset);                           // send only $trainingDataset to the ModelTrainingService.php

        // if not enough training exmples, return null
        if (!$decisionTree) {
            return null;
        }

        // GET THE REAL TEST ANSWERS
        $trainingLabels = $trainingDataset->labels();                                   // trainingLabels: contain answers from study material
        $testLabels = $testDataset->labels();                                           // testLabels: contain real answers (no_unsold_quantity & has_unsold_quantity)
        
        // Count each recorded answer for test listings with identical model inputs.
        $matchingTestSamples = [];

        foreach ($testDataset->samples() as $i => $testSample) {
            $sampleKey = json_encode($testSample, JSON_THROW_ON_ERROR);

            if (!isset($matchingTestSamples[$sampleKey])) {
                $matchingTestSamples[$sampleKey] = [
                    'no_unsold_quantity' => 0,
                    'has_unsold_quantity' => 0,
                ];
            }

            $matchingTestSamples[$sampleKey][$testLabels[$i]]++;
        }

        // Identical inputs must receive the same answer from a deterministic model.
        $matchingInputMaxCorrect = 0;

        foreach ($matchingTestSamples as $matchingTestSample) {
            $matchingInputMaxCorrect += max(
                $matchingTestSample['no_unsold_quantity'],
                $matchingTestSample['has_unsold_quantity']
            );
        }

        // ASK THE TREE TO PREDICT ANSWERS
        $predictions = $decisionTree->predict(                                          // predictions: tree's answer (has_unsold_quantity OR no_unsold_quantity)
            new Unlabeled($testDataset->samples())  // take the listing details from test dataset. new Unlabeled pass those details to the tree without the answers
        );
        // e.g: $testLabels (real answer) = has_unsold_quantity && $predictions (tree's answer) = has_unsold_quantity
        



        // COUNT THE ANSWERS IN $trainingLabels (answer from study material)
        $noUnsoldCount = 0;
        $unsoldCount = 0;

        foreach ($trainingLabels as $trainingLabel) {
            if ($trainingLabel === 'has_unsold_quantity') {
                $unsoldCount++;
            } else {
                $noUnsoldCount++;
            }
        }

        $baselineLabel = 'no_unsold_quantity';

        if ($unsoldCount > $noUnsoldCount) {
            $baselineLabel = 'has_unsold_quantity';
        }
        // e.g; baselineLabel no_unsold_quantity = 2 listings & has_unsold_quantity = 1 listing (foreach) && $baselineLabel choose the more common (average count) answers (no_unsold_quantity)



        
        // COUNT THE CORRECT ANSWERS (no_unsold_quantity & has_unsold_quantity)
        $correctPredictions = 0;
        $correctBaselinePredictions = 0;
        $correctNoUnsoldPredictions = 0;
        $correctUnsoldPredictions = 0;
        $testNoUnsoldCount = 0;
        $testUnsoldCount = 0;

        foreach ($testLabels as $i => $testLabel) {
            if ($testLabel === 'has_unsold_quantity') {
                $testUnsoldCount++;
            } else {
                $testNoUnsoldCount++;
            }

            if ($predictions[$i] === $testLabel) {      // $predictions = tree's answer && $testLabel = real answers
                $correctPredictions++;
                if ($testLabel === 'has_unsold_quantity') {
                    $correctUnsoldPredictions++;
                } else {
                    $correctNoUnsoldPredictions++;
                }
            }
            // count the CORRECT TREE'S ANSWER

            if ($baselineLabel === $testLabel) {        // $baselineLabel = the common (AVG) answers
                $correctBaselinePredictions++;
            }
            // count the CORRECT BASELINE ANSWER
        }
        // e.g: Tree: 2 correct out of 2 && Baseline: 1 correct out of 2

        return [
            'decision_tree' => $decisionTree,
            'training_count' => $trainingDataset->numSamples(),
            'test_count' => $testDataset->numSamples(),
            'correct_predictions' => $correctPredictions,
            'matching_input_max_correct' => $matchingInputMaxCorrect,
            'correct_no_unsold_predictions' => $correctNoUnsoldPredictions,
            'correct_unsold_predictions' => $correctUnsoldPredictions,
            'correct_baseline_predictions' => $correctBaselinePredictions,
            'baseline_label' => $baselineLabel,
            'test_no_unsold_count' => $testNoUnsoldCount,
            'test_unsold_count' => $testUnsoldCount,
        ];
    }
}
