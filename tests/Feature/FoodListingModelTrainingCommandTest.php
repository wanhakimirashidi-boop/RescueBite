<?php

use App\Services\FoodListingModelWorkflowService;

test('the training command reports insufficient data', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn('insufficient_data');
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput('Model not saved: not enough suitable recorded examples.')
        ->assertFailed();
});

test('the training command reports an inconclusive evaluation', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn('evaluation_inconclusive');
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput('Model not saved: the evaluation checks did not pass.')
        ->assertFailed();
});

test('the training command reports when a model was saved', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn('model_saved');
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->artisan('food-listings:train-risk-model')
        ->expectsOutput('Model trained and saved to private storage.')
        ->expectsOutput('Passing the initial checks does not guarantee real-world accuracy.')
        ->assertSuccessful();
});
