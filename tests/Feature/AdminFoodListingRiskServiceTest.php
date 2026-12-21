<?php

use App\Services\AdminFoodListingRiskService;
use App\Services\FoodListingModelStorageService;
use App\Services\FoodListingRiskPredictionService;
use Rubix\ML\Classifiers\ClassificationTree;

test('admin predictions report when no model is available', function () {
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldReceive('load')->once()->andReturn(null);
    $predictionService = Mockery::mock(FoodListingRiskPredictionService::class);
    $predictionService->shouldNotReceive('predict');

    $service = new AdminFoodListingRiskService($storageService, $predictionService);

    expect($service->getPredictions())->toBe(['model_available' => false, 'saved_evaluation' => null, 'predictions' => []]);
});

test('admin predictions can return an empty list when a model exists', function () {
    $storageService = Mockery::mock(FoodListingModelStorageService::class);
    $storageService->shouldReceive('load')->once()->andReturn(new ClassificationTree());
    $predictionService = Mockery::mock(FoodListingRiskPredictionService::class);
    $predictionService->shouldNotReceive('predict');

    $service = new AdminFoodListingRiskService($storageService, $predictionService);

    expect($service->getPredictions())->toBe(['model_available' => true, 'saved_evaluation' => null, 'predictions' => []]);
});
