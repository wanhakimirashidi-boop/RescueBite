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
        'test_no_unsold_count' => 3,
        'test_unsold_count' => 3,
        'correct_predictions' => 4,
        'matching_input_max_correct' => 5,
        'correct_no_unsold_predictions' => 3,
        'correct_unsold_predictions' => 1,
        'correct_baseline_predictions' => 3,
        'baseline_label' => 'no_unsold_quantity',
    ]);
    $this->app->instance(FoodListingModelEvaluationService::class, $evaluationService);

    $this->artisan('food-listings:evaluate-risk-model')
        ->expectsOutput('Training examples: 24')
        ->expectsOutput('Test examples: 6')
        ->expectsOutput('Test listings with no quantity left unreserved: 3')
        ->expectsOutput('Test listings with some quantity left unreserved: 3')
        ->expectsOutput('Decision tree correct: 4 of 6')
        ->expectsOutput('Correctly identified no quantity left unreserved: 3 of 3')
        ->expectsOutput('Correctly identified some quantity left unreserved: 1 of 3')
        ->expectsOutput('Baseline correct: 3 of 6')
        ->expectsOutput('Maximum possible with matching test inputs: 5 of 6')
        ->assertSuccessful();
});

test('the demonstration evaluates generated examples without saving snapshots', function () {
    $this->artisan('food-listings:demonstrate-risk-evaluation')
        ->expectsOutput('DEMONSTRATION ONLY: Generated examples are not real listing history.')
        ->expectsOutput('Generated examples: 50')
        ->expectsOutput('Training examples: 40')
        ->expectsOutput('Test examples: 10')
        ->expectsOutputToContain('Correctly identified no quantity left unreserved:')
        ->expectsOutputToContain('Correctly identified some quantity left unreserved:')
        ->expectsOutput('These results do not measure accuracy on real RescueBite data.')
        ->assertSuccessful();

    $this->assertDatabaseCount('food_listing_prediction_snapshots', 0);
    $this->assertDatabaseCount('food_listings', 0);
});


test('the evaluation command warns when matching inputs cannot beat the baseline', function () {
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn([]);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with([])->andReturn([
        'training_count' => 24,
        'test_count' => 6,
        'test_no_unsold_count' => 3,
        'test_unsold_count' => 3,
        'correct_predictions' => 3,
        'matching_input_max_correct' => 3,
        'correct_no_unsold_predictions' => 3,
        'correct_unsold_predictions' => 0,
        'correct_baseline_predictions' => 3,
        'baseline_label' => 'no_unsold_quantity',
    ]);
    $this->app->instance(FoodListingModelEvaluationService::class, $evaluationService);

    $this->artisan('food-listings:evaluate-risk-model')
        ->expectsOutput('Maximum possible with matching test inputs: 3 of 6')
        ->expectsOutput('These test inputs cannot produce a score above the baseline with a deterministic model.')
        ->assertSuccessful();
});
