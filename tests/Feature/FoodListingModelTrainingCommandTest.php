<?php

use App\Services\FoodListingModelWorkflowService;

test('the training command reports insufficient data', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn(['status' => 'insufficient_data', 'evaluation' => null]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput('Model not saved: not enough suitable recorded examples.')
        ->assertFailed();
});

test('the training command explains why evaluation did not pass', function (string $workflowResult, string $expectedMessage) {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn(['status' => $workflowResult, 'evaluation' => []]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput($expectedMessage)
        ->assertFailed();
})->with([
    ['insufficient_test_examples', 'Model not saved: evaluation needs at least 10 test listings, including at least 2 of each outcome.'],
    ['matching_inputs_limit', 'Model not saved: matching test inputs with different outcomes cannot beat the baseline on this test.'],
    ['missed_outcome', 'Model not saved: the tree did not correctly identify both outcomes in the test listings.'],
    ['baseline_not_exceeded', 'Model not saved: the tree did not get more test listings correct than the baseline.'],
]);

test('the training command reports when a model was saved', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn(['status' => 'model_saved', 'evaluation' => []]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput('Model trained and saved to private storage.')
        ->expectsOutput('Passing the initial checks does not guarantee real-world accuracy.')
        ->assertSuccessful();
});
