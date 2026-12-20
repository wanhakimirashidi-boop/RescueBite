<?php

use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingTrainingDataService;

test('the evaluation command explains when examples are insufficient', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn(null);
    $this->app->instance(FoodListingModelEvaluationService::class, $evaluationService);

    $this->artisan('food-listings:evaluate-risk-model')
        ->expectsOutput('Eligible recorded examples: 0')
        ->expectsOutput('Not enough suitable examples to evaluate the model.')
        ->assertSuccessful();
});

test('the evaluation command displays the tree and baseline results', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'training_count' => 24,
        'test_count' => 6,
        'correct_predictions' => 4,
        'correct_baseline_predictions' => 3,
        'baseline_label' => 'no_unsold_quantity',
    ]);
    $this->app->instance(FoodListingModelEvaluationService::class, $evaluationService);

    $this->artisan('food-listings:evaluate-risk-model')
        ->expectsOutput('Training examples: 24')
        ->expectsOutput('Test examples: 6')
        ->expectsOutput('Decision tree correct: 4 of 6')
        ->expectsOutput('Baseline correct: 3 of 6')
        ->assertSuccessful();
});
