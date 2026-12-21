<?php

use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingModelTrainingService;
use App\Services\FoodListingTrainingDataService;
use Carbon\Carbon;
use Rubix\ML\Classifiers\ClassificationTree;

test('evaluation keeps later examples for testing and excludes outcomes learned too late', function () {
    $examples = [];
    $startTime = Carbon::parse('2026-01-01 08:00:00');

    for ($exampleNumber = 0; $exampleNumber < 30; $exampleNumber++) {
        $createdAt = $startTime->copy()->addHours($exampleNumber);
        $hasUnsoldQuantity = false;
        $initialQuantity = 1;

        if ($exampleNumber % 2 === 1) {
            $hasUnsoldQuantity = true;
            $initialQuantity = 8;
        }

        $outcomeRecordedAt = $createdAt->copy()->addMinutes(30);

        if ($exampleNumber === 0) {
            $outcomeRecordedAt = $startTime->copy()->addHours(25);
        }

        $examples[] = [
            'snapshot_created_at' => $createdAt,
            'outcome_recorded_at' => $outcomeRecordedAt,
            'features' => [
                'category' => 'Food',
                'initial_quantity' => $initialQuantity,
                'original_price' => 10.0,
                'discounted_price' => 5.0,
                'pickup_day_of_week' => 1,
            ],
            'has_unsold_quantity' => $hasUnsoldQuantity,
        ];
    }

    $evaluationService = new FoodListingModelEvaluationService(
        new FoodListingTrainingDataService(),
        new FoodListingModelTrainingService()
    );
    $result = $evaluationService->evaluate($examples);

    expect($result)->not->toBeNull();
    expect($result['decision_tree'])->toBeInstanceOf(ClassificationTree::class);
    expect($result['training_count'])->toBe(23);
    expect($result['test_count'])->toBe(6);
    expect($result['matching_input_max_correct'])->toBe(6);
    expect($result['correct_predictions'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(6);
    expect($result['correct_baseline_predictions'])->toBe(3);
    expect($result['test_no_unsold_count'])->toBe(3);
    expect($result['test_unsold_count'])->toBe(3);
    expect($result['correct_no_unsold_predictions'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(3);
    expect($result['correct_unsold_predictions'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(3);
    expect($result['correct_no_unsold_predictions'] + $result['correct_unsold_predictions'])->toBe($result['correct_predictions']);
});

test('evaluation stops when too few examples are available', function () {
    $evaluationService = new FoodListingModelEvaluationService(
        new FoodListingTrainingDataService(),
        new FoodListingModelTrainingService()
    );

    expect($evaluationService->evaluate([]))->toBeNull();
});


test('matching test inputs with different outcomes limit the maximum correct predictions', function () {
    $examples = [];
    $startTime = Carbon::parse('2026-01-01 08:00:00');

    for ($exampleNumber = 0; $exampleNumber < 30; $exampleNumber++) {
        $createdAt = $startTime->copy()->addHours($exampleNumber);
        $hasUnsoldQuantity = $exampleNumber % 2 === 1;
        $initialQuantity = 1;

        if ($hasUnsoldQuantity && $exampleNumber < 24) {
            $initialQuantity = 8;
        }

        $examples[] = [
            'snapshot_created_at' => $createdAt,
            'outcome_recorded_at' => $createdAt->copy()->addMinutes(30),
            'features' => [
                'category' => 'Food',
                'initial_quantity' => $initialQuantity,
                'original_price' => 10.0,
                'discounted_price' => 5.0,
                'pickup_day_of_week' => 1,
            ],
            'has_unsold_quantity' => $hasUnsoldQuantity,
        ];
    }

    $evaluationService = new FoodListingModelEvaluationService(
        new FoodListingTrainingDataService(),
        new FoodListingModelTrainingService()
    );
    $result = $evaluationService->evaluate($examples);

    expect($result['test_count'])->toBe(6);
    expect($result['matching_input_max_correct'])->toBe(3);
});
