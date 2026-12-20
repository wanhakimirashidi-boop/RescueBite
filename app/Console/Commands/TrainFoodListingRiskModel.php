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
        $workflowResult = $modelWorkflowService->trainAndSave();

        if ($workflowResult === 'insufficient_data') {
            $this->warn('Model not saved: not enough suitable recorded examples.');

            return Command::FAILURE;
        }

        if ($workflowResult === 'evaluation_inconclusive') {
            $this->warn('Model not saved: the evaluation checks did not pass.');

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
