<?php

use App\Services\FoodListingModelTrainingService;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;

test('training requires enough examples of both outcomes', function () {
    $trainingService = new FoodListingModelTrainingService();
    $smallDataset = new Labeled([[1.0], [8.0]], ['no_unsold_quantity', 'has_unsold_quantity']);
    $oneOutcomeDataset = new Labeled(array_fill(0, 20, [1.0]), array_fill(0, 20, 'no_unsold_quantity'));

    expect($trainingService->train($smallDataset))->toBeNull();
    expect($trainingService->train($oneOutcomeDataset))->toBeNull();
});

test('a decision tree can train on a balanced synthetic dataset', function () {
    $samples = [];
    $labels = [];

    for ($exampleNumber = 0; $exampleNumber < 20; $exampleNumber++) {
        if ($exampleNumber < 10) {
            $samples[] = [1.0];
            $labels[] = 'no_unsold_quantity';
        } else {
            $samples[] = [8.0];
            $labels[] = 'has_unsold_quantity';
        }
    }

    $trainingService = new FoodListingModelTrainingService();
    $decisionTree = $trainingService->train(new Labeled($samples, $labels));

    expect($decisionTree)->not->toBeNull();
    expect($decisionTree->trained())->toBeTrue();
});


test('the tree considers all five listing features during training', function () {
    $samples = [];
    $labels = [];

    for ($listingNumber = 0; $listingNumber < 20; $listingNumber++) {
        $quantity = 1.0;
        $label = 'no_unsold_quantity';

        if ($listingNumber >= 10) {
            $quantity = 8.0;
            $label = 'has_unsold_quantity';
        }

        $samples[] = ['Food', $quantity, 10.0, 5.0, 1];
        $labels[] = $label;
    }

    $decisionTree = (new FoodListingModelTrainingService())->train(new Labeled($samples, $labels));

    expect($decisionTree->params()['max features'])->toBe(5);
    expect($decisionTree->predict(new Unlabeled([
        ['Food', 1.0, 10.0, 5.0, 1],
        ['Food', 8.0, 10.0, 5.0, 1],
    ])))->toBe(['no_unsold_quantity', 'has_unsold_quantity']);
});
