<?php

use App\Services\FoodListingModelStorageService;
use App\Services\FoodListingModelTrainingService;
use Illuminate\Support\Facades\Storage;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;

test('a trained model can be saved and loaded from private storage', function () {
    Storage::fake('local');
    $samples = array_merge(array_fill(0, 10, [1.0]), array_fill(0, 10, [8.0]));
    $labels = array_merge(array_fill(0, 10, 'no_unsold_quantity'), array_fill(0, 10, 'has_unsold_quantity'));
    $decisionTree = app(FoodListingModelTrainingService::class)->train(new Labeled($samples, $labels));
    $storageService = app(FoodListingModelStorageService::class);
    $testDataset = new Unlabeled([[1.0], [8.0]]);
    $originalPredictions = $decisionTree->predict($testDataset);

    $decisionTree->setEvaluationMetrics(['test_count' => 10, 'correct_predictions' => 7]);
    $storageService->save($decisionTree);
    $loadedTree = $storageService->load();

    Storage::disk('local')->assertExists('prediction-models/food-listing-risk.rbx');
    expect($loadedTree)->toBeInstanceOf(ClassificationTree::class);
    expect($loadedTree->predict($testDataset))->toBe($originalPredictions);
    expect($loadedTree->getEvaluationMetrics())->toBe(['test_count' => 10, 'correct_predictions' => 7]);
});

test('a missing model returns null and an untrained model cannot be saved', function () {
    Storage::fake('local');
    $storageService = app(FoodListingModelStorageService::class);

    expect($storageService->load())->toBeNull();
    expect(fn () => $storageService->save(new ClassificationTree()))
        ->toThrow(InvalidArgumentException::class);
    Storage::disk('local')->assertMissing('prediction-models/food-listing-risk.rbx');
});


test('an unreadable model is treated as unavailable', function () {
    Storage::fake('local');
    Storage::disk('local')->put('prediction-models/food-listing-risk.rbx', 'invalid model content');

    expect(app(FoodListingModelStorageService::class)->load())->toBeNull();
});

test('a previously saved Rubix tree without evaluation details still loads', function () {
    Storage::fake('local');
    $samples = array_merge(array_fill(0, 10, [1.0]), array_fill(0, 10, [8.0]));
    $labels = array_merge(array_fill(0, 10, 'no_unsold_quantity'), array_fill(0, 10, 'has_unsold_quantity'));
    $oldTree = new ClassificationTree(3, 5, 1e-7, 1);
    $oldTree->train(new Labeled($samples, $labels));

    $storageService = app(FoodListingModelStorageService::class);
    $storageService->save($oldTree);
    $loadedTree = $storageService->load();

    expect($loadedTree)->toBeInstanceOf(ClassificationTree::class);
    expect($loadedTree)->not->toBeInstanceOf(\App\MachineLearning\FoodListingRiskTree::class);
    expect($loadedTree->trained())->toBeTrue();
});
