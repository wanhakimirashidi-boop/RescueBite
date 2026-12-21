<?php

namespace App\Services;


// Connect the services into 1 workflow

class FoodListingModelWorkflowService
{
    protected $trainingDataService;
    protected $evaluationService;
    protected $storageService;

    public function __construct(
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelEvaluationService $evaluationService,
        FoodListingModelStorageService $storageService
    ) {
        $this->trainingDataService = $trainingDataService;
        $this->evaluationService = $evaluationService;
        $this->storageService = $storageService;
    }

    // Evaluates recorded listing outcomes before training and saving a model
    public function trainAndSave(): string
    {
        $trainingExamples = $this->trainingDataService->getTrainingExamples();
        $evaluationResult = $this->evaluationService->evaluate($trainingExamples);

        // validation 1: if not enough suitable examples
        if (!$evaluationResult) {
            return 'insufficient_data';
        }

        // validation 2: if group has < 10 listings, or < 2 listings of either outcome
        if ($evaluationResult['test_count'] < 10
            || $evaluationResult['test_no_unsold_count'] < 2
            || $evaluationResult['test_unsold_count'] < 2) {
            return 'insufficient_test_examples';
        }

        if ($evaluationResult['correct_no_unsold_predictions'] < 1
            || $evaluationResult['correct_unsold_predictions'] < 1) {
            return 'missed_outcome';
        }

        if ($evaluationResult['correct_predictions'] <= $evaluationResult['correct_baseline_predictions']) {
            return 'baseline_not_exceeded';
        }

        // Save the same tree that answered the evaluation questions
        $decisionTree = $evaluationResult['decision_tree'];

        // validation 3: if Tree doesnt get more test answers correct than baseline
        // Baseline comparison is checked in validation 2; this guard checks the tree exists
        if (!$decisionTree) {
            return 'insufficient_data';
        }

        $this->storageService->save($decisionTree);

        return 'model_saved';
    }
}
