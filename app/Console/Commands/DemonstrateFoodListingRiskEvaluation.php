<?php

namespace App\Console\Commands;

use App\Services\FoodListingModelEvaluationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DemonstrateFoodListingRiskEvaluation extends Command
{
    protected $signature = 'food-listings:demonstrate-risk-evaluation';

    protected $description = 'Demonstrates model evaluation using generated examples in memory';

    // Creates example snapshots in memory and evaluates them without changing the database.
    public function handle(FoodListingModelEvaluationService $evaluationService): int
    {
        $trainingExamples = [];
        $firstCreatedAt = Carbon::parse('2026-01-01 08:00:00');

        for ($exampleNumber = 0; $exampleNumber < 50; $exampleNumber++) {
            $snapshotCreatedAt = $firstCreatedAt->copy()->addDays($exampleNumber);
            $pickupDeadline = $snapshotCreatedAt->copy()->addHours(2);
            $initialQuantity = ($exampleNumber % 10) + 1;
            $category = 'Food';
            $hasUnsoldQuantity = false;

            if ($exampleNumber % 2 === 1) {
                $category = 'Pastries';
            }

            if ($initialQuantity >= 6) {
                $hasUnsoldQuantity = true;
            }

            $trainingExamples[] = [
                'snapshot_created_at' => $snapshotCreatedAt,
                'outcome_recorded_at' => $pickupDeadline->copy()->addMinutes(1),
                'features' => [
                    'category' => $category,
                    'initial_quantity' => $initialQuantity,
                    'original_price' => 10.0,
                    'discounted_price' => 5.0,
                    'pickup_day_of_week' => $pickupDeadline->dayOfWeek,
                ],
                'has_unsold_quantity' => $hasUnsoldQuantity,
            ];
        }

        $this->warn('DEMONSTRATION ONLY: Generated examples are not real listing history.');
        $evaluationResult = $evaluationService->evaluate($trainingExamples);

        if (!$evaluationResult) {
            $this->error('The demonstration examples could not be evaluated.');

            return Command::FAILURE;
        }

        $this->line('Generated examples: ' . count($trainingExamples));
        $this->line('Training examples: ' . $evaluationResult['training_count']);
        $this->line('Test examples: ' . $evaluationResult['test_count']);
        $this->line('Decision tree correct: ' . $evaluationResult['correct_predictions'] . ' of ' . $evaluationResult['test_count']);
        $this->line('Correctly identified no quantity left unreserved: ' . $evaluationResult['correct_no_unsold_predictions'] . ' of ' . $evaluationResult['test_no_unsold_count']);
        $this->line('Correctly identified some quantity left unreserved: ' . $evaluationResult['correct_unsold_predictions'] . ' of ' . $evaluationResult['test_unsold_count']);
        $this->line('Baseline correct: ' . $evaluationResult['correct_baseline_predictions'] . ' of ' . $evaluationResult['test_count']);
        $this->line('These results do not measure accuracy on real RescueBite data.');

        return Command::SUCCESS;
    }
}
