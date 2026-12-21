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
    public function trainAndSave(): array
    {
        $trainingExamples = $this->trainingDataService->getTrainingExamples();
        $evaluationResult = $this->evaluationService->evaluate($trainingExamples);

        // validation 1: if not enough suitable examples
        if (!$evaluationResult) {
            return ['status' => 'insufficient_data', 'evaluation' => null];
        }

        // Keep the evaluation counts separate from the trained tree.
        $evaluationMetrics = $evaluationResult;         // return $trainingResult with status & evaluation counts
        unset($evaluationMetrics['decision_tree']);

        // validation 2: if group has < 10 listings, or < 2 listings of either outcome
        if ($evaluationResult['test_count'] < 10
            || $evaluationResult['test_no_unsold_count'] < 2
            || $evaluationResult['test_unsold_count'] < 2) {
            return ['status' => 'insufficient_test_examples', 'evaluation' => $evaluationMetrics];
        }

        // Matching inputs must receive the same prediction from this tree
        if ($evaluationResult['matching_input_max_correct'] <= $evaluationResult['correct_baseline_predictions']) {
            return ['status' => 'matching_inputs_limit', 'evaluation' => $evaluationMetrics];
        }

        if ($evaluationResult['correct_no_unsold_predictions'] < 1
            || $evaluationResult['correct_unsold_predictions'] < 1) {
            return ['status' => 'missed_outcome', 'evaluation' => $evaluationMetrics];
        }

        if ($evaluationResult['correct_predictions'] <= $evaluationResult['correct_baseline_predictions']) {
            return ['status' => 'baseline_not_exceeded', 'evaluation' => $evaluationMetrics];
        }

        // Save the same tree that answered the evaluation questions
        $decisionTree = $evaluationResult['decision_tree'];

        // validation 3: if Tree doesnt get more test answers correct than baseline
        // Baseline comparison is checked in validation 2; this guard checks the tree exists
        if (!$decisionTree) {
            return ['status' => 'insufficient_data', 'evaluation' => $evaluationMetrics];
        }

        // If Tree passes it checks, attach these counts to the same tree
        $decisionTree->setEvaluationMetrics($evaluationMetrics);
        $this->storageService->save($decisionTree);

        return ['status' => 'model_saved', 'evaluation' => $evaluationMetrics];
    }
}
