<?php

use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingModelStorageService;
use App\Services\FoodListingModelWorkflowService;
use App\Services\FoodListingTrainingDataService;
use App\MachineLearning\FoodListingRiskTree;

test('the workflow does not train or save when evaluation is unavailable', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $trainingDataService->shouldNotReceive('makeLabeledDataset');

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn(null);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    expect($workflow->trainAndSave()['status'])->toBe('insufficient_data');
});

test('the workflow does not save when the tree does not beat the baseline', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $trainingDataService->shouldNotReceive('makeLabeledDataset');

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'test_count' => 10,
        'test_no_unsold_count' => 5,
        'test_unsold_count' => 5,
        'correct_no_unsold_predictions' => 3,
        'correct_unsold_predictions' => 2,
        'correct_predictions' => 5,
        'correct_baseline_predictions' => 5,
        'matching_input_max_correct' => 10,
    ]);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    expect($workflow->trainAndSave()['status'])->toBe('baseline_not_exceeded');
});

test('the workflow saves the evaluated tree after the initial checks pass', function () {
    $trainingExamples = [['example' => 'recorded listing']];
    $decisionTree = new FoodListingRiskTree();

    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn($trainingExamples);
    $trainingDataService->shouldNotReceive('makeLabeledDataset');

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with($trainingExamples)->andReturn([
        'test_count' => 10,
        'test_no_unsold_count' => 5,
        'test_unsold_count' => 5,
        'correct_no_unsold_predictions' => 4,
        'correct_unsold_predictions' => 3,
        'correct_predictions' => 7,
        'correct_baseline_predictions' => 5,
        'matching_input_max_correct' => 10,
        'decision_tree' => $decisionTree,
    ]);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldReceive('save')->once()->with(Mockery::on(function ($savedTree) use ($decisionTree) {
        return $savedTree === $decisionTree;
    }));

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    $trainingResult = $workflow->trainAndSave();

    expect($trainingResult['status'])->toBe('model_saved');
    expect($trainingResult['evaluation'])->not->toHaveKey('decision_tree');
    expect($trainingResult['evaluation']['correct_predictions'])->toBe(7);
    expect($decisionTree->getEvaluationMetrics())->toBe($trainingResult['evaluation']);
});


test('the workflow does not save when the tree misses an entire outcome', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $trainingDataService->shouldNotReceive('makeLabeledDataset');

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'test_count' => 10,
        'test_no_unsold_count' => 8,
        'test_unsold_count' => 2,
        'correct_no_unsold_predictions' => 8,
        'correct_unsold_predictions' => 0,
        'correct_predictions' => 8,
        'correct_baseline_predictions' => 2,
        'matching_input_max_correct' => 10,
    ]);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    expect($workflow->trainAndSave()['status'])->toBe('missed_outcome');
});

test('the workflow does not save when the test group is too small', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'test_count' => 9,
        'test_no_unsold_count' => 5,
        'test_unsold_count' => 4,
    ]);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    expect($workflow->trainAndSave()['status'])->toBe('insufficient_test_examples');
});


test('the workflow reports when matching test inputs cannot beat the baseline', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'test_count' => 19,
        'test_no_unsold_count' => 11,
        'test_unsold_count' => 8,
        'matching_input_max_correct' => 11,
        'correct_baseline_predictions' => 11,
    ]);

    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');
    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $storageService);

    $trainingResult = $workflow->trainAndSave();

    expect($trainingResult['status'])->toBe('matching_inputs_limit');
    expect($trainingResult['evaluation']['matching_input_max_correct'])->toBe(11);
});
