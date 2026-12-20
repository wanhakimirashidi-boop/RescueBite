<?php

use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingModelStorageService;
use App\Services\FoodListingModelTrainingService;
use App\Services\FoodListingModelWorkflowService;
use App\Services\FoodListingTrainingDataService;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Labeled;

test('the workflow does not train or save when evaluation is unavailable', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $trainingDataService->shouldNotReceive('makeLabeledDataset');

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn(null);

    $trainingService = Mockery::mock(FoodListingModelTrainingService::class);
    $trainingService->shouldNotReceive('train');
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $trainingService, $storageService);

    expect($workflow->trainAndSave())->toBe('insufficient_data');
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
    ]);

    $trainingService = Mockery::mock(FoodListingModelTrainingService::class);
    $trainingService->shouldNotReceive('train');
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $trainingService, $storageService);

    expect($workflow->trainAndSave())->toBe('evaluation_inconclusive');
});

test('the workflow trains and saves after the initial evaluation checks pass', function () {
    $trainingExamples = [['example' => 'recorded listing']];
    $dataset = new Labeled([[1.0]], ['no_unsold_quantity']);
    $decisionTree = new ClassificationTree();

    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn($trainingExamples);
    $trainingDataService->shouldReceive('makeLabeledDataset')->once()->with($trainingExamples)->andReturn($dataset);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with($trainingExamples)->andReturn([
        'test_count' => 10,
        'test_no_unsold_count' => 5,
        'test_unsold_count' => 5,
        'correct_no_unsold_predictions' => 4,
        'correct_unsold_predictions' => 3,
        'correct_predictions' => 7,
        'correct_baseline_predictions' => 5,
    ]);

    $trainingService = Mockery::mock(FoodListingModelTrainingService::class);
    $trainingService->shouldReceive('train')->once()->with($dataset)->andReturn($decisionTree);
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldReceive('save')->once()->with($decisionTree);

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $trainingService, $storageService);

    expect($workflow->trainAndSave())->toBe('model_saved');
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
    ]);

    $trainingService = Mockery::mock(FoodListingModelTrainingService::class);
    $trainingService->shouldNotReceive('train');
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldNotReceive('save');

    $workflow = new FoodListingModelWorkflowService($trainingDataService, $evaluationService, $trainingService, $storageService);

    expect($workflow->trainAndSave())->toBe('evaluation_inconclusive');
});