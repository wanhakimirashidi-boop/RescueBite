<?php

namespace App\Console\Commands;

use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingTrainingDataService;
use Illuminate\Console\Command;

class EvaluateFoodListingRiskModel extends Command
{
    protected $signature = 'food-listings:evaluate-risk-model';

    protected $description = 'Evaluates unsold-risk predictions using recorded listing snapshots';

    // Get trainingExample (snapshot), $testLabels (real answers), $predictions (tree's answers), and $baselineLabel (common answers)
    public function handle(
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelEvaluationService $evaluationService 
    ): int {
        $trainingExamples = $trainingDataService->getTrainingExamples();
        $this->info('Eligible recorded examples: ' . count($trainingExamples));

        $evaluationResult = $evaluationService->evaluate($trainingExamples);

        if (!$evaluationResult) {
            $this->warn('Not enough suitable examples to evaluate the model.');
            $this->line('Evaluation needs at least 25 examples and enough earlier examples of both outcomes.');

            return Command::SUCCESS;
        }

        $this->line('Training examples: ' . $evaluationResult['training_count']);
        $this->line('Test examples: ' . $evaluationResult['test_count']);
        $this->line('Test listings with no quantity left unreserved: ' . $evaluationResult['test_no_unsold_count']);
        $this->line('Test listings with some quantity left unreserved: ' . $evaluationResult['test_unsold_count']);
        $this->line('Decision tree correct: ' . $evaluationResult['correct_predictions'] . ' of ' . $evaluationResult['test_count']);
        $this->line('Correctly identified no quantity left unreserved: ' . $evaluationResult['correct_no_unsold_predictions'] . ' of ' . $evaluationResult['test_no_unsold_count']);
        $this->line('Correctly identified some quantity left unreserved: ' . $evaluationResult['correct_unsold_predictions'] . ' of ' . $evaluationResult['test_unsold_count']);
        $this->line('Baseline correct: ' . $evaluationResult['correct_baseline_predictions'] . ' of ' . $evaluationResult['test_count']);
        $this->line('Maximum possible with matching test inputs: ' . $evaluationResult['matching_input_max_correct'] . ' of ' . $evaluationResult['test_count']);

        if ($evaluationResult['matching_input_max_correct'] <= $evaluationResult['correct_baseline_predictions']) {
            $this->warn('These test inputs cannot produce a score above the baseline with a deterministic model.');
        }
        $this->line('Baseline answer: ' . $evaluationResult['baseline_label']);
        $this->line('A small test set does not establish real-world accuracy.');

        return Command::SUCCESS;
    }
}
