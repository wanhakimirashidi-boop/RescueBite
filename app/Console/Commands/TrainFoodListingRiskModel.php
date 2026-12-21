<?php

namespace App\Console\Commands;

use App\Services\FoodListingModelWorkflowService;
use Illuminate\Console\Command;

class TrainFoodListingRiskModel extends Command
{
    protected $signature = 'food-listings:train-risk-model';

    protected $description = 'Evaluates, trains, and saves the unsold-risk model when its checks pass';

    // Runs the model workflow for the recorded listing snapshots
    public function handle(FoodListingModelWorkflowService $modelWorkflowService): int
    {
        $trainingResult = $modelWorkflowService->trainAndSave();
        $workflowResult = $trainingResult['status'];

        if ($workflowResult === 'insufficient_data') {
            $this->warn('Model not saved: not enough suitable recorded examples.');

            return Command::FAILURE;
        }

        if ($workflowResult === 'insufficient_test_examples') {
            $this->warn('Model not saved: evaluation needs at least 10 test listings, including at least 2 of each outcome.');

            return Command::FAILURE;
        }

        if ($workflowResult === 'matching_inputs_limit') {
            $this->warn('Model not saved: matching test inputs with different outcomes cannot beat the baseline on this test.');

            return Command::FAILURE;
        }

        if ($workflowResult === 'missed_outcome') {
            $this->warn('Model not saved: the tree did not correctly identify both outcomes in the test listings.');

            return Command::FAILURE;
        }

        if ($workflowResult === 'baseline_not_exceeded') {
            $this->warn('Model not saved: the tree did not get more test listings correct than the baseline.');

            return Command::FAILURE;
        }

        if ($workflowResult !== 'model_saved') {
            $this->error('Model not saved: the workflow returned an unexpected result.');

            return Command::FAILURE;
        }

        $this->info('Model trained and saved to private storage.');
        $this->line('Passing the initial checks does not guarantee real-world accuracy.');

        return Command::SUCCESS;
    }
}
