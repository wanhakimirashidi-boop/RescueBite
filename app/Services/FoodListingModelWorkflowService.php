<?php

namespace App\Services;


// Connect the services into 1 workflow

class FoodListingModelWorkflowService
{
    protected $trainingDataService;
    protected $evaluationService;
    protected $trainingService;
    protected $storageService;

    public function __construct(
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelEvaluationService $evaluationService,
        FoodListingModelTrainingService $trainingService,
        FoodListingModelStorageService $storageService
    ) {
        $this->trainingDataService = $trainingDataService;
        $this->evaluationService = $evaluationService;
        $this->trainingService = $trainingService;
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
            || $evaluationResult['test_unsold_count'] < 2
            || $evaluationResult['correct_no_unsold_predictions'] < 1
            || $evaluationResult['correct_unsold_predictions'] < 1
            || $evaluationResult['correct_predictions'] <= $evaluationResult['correct_baseline_predictions']) {
            return 'evaluation_inconclusive';
        }

        $trainingDataset = $this->trainingDataService->makeLabeledDataset($trainingExamples);
        $decisionTree = $this->trainingService->train($trainingDataset);

        // validation 3: if Tree doesnt get more test answers correct than baseline
        if (!$decisionTree) {
            return 'insufficient_data';
        }

        $this->storageService->save($decisionTree);

        return 'model_saved';
    }
}
