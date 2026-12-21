<?php

namespace App\Console\Commands;

use App\Models\FoodListingPredictionSnapshot;
use App\Services\FoodListingTrainingDataService;
use Illuminate\Console\Command;

// to show the number of eligible listing outcomes available for training
class ShowFoodListingTrainingSummary extends Command
{
    protected $signature = 'food-listings:training-summary';

    protected $description = 'Shows the number of eligible listing outcomes available for training';

    public function handle(FoodListingTrainingDataService $trainingDataService): int
    {
        $eligibleOutcomes = FoodListingPredictionSnapshot::where('eligible_for_training', true)
            ->whereNotNull('outcome_recorded_at')
            ->whereNotNull('unsold_quantity');

        // COUNT how many items has been completely reserved & not/partially reserved & display the counts
        $NoUnsoldCount = (clone $eligibleOutcomes)
            ->where('unsold_quantity', 0)
            ->count();
        $UnsoldCount = (clone $eligibleOutcomes)
            ->where('unsold_quantity', '>', 0)
            ->count();
        $totalCount = $NoUnsoldCount + $UnsoldCount;

        // COUNT each eligible_for_training (1) and has NULL on outcome_recorded_at
        $pendingOutcomeCount = FoodListingPredictionSnapshot::where('eligible_for_training', true)
            ->whereNull('outcome_recorded_at')
            ->count();
        
        // COUNT each eligible_for_training (0)
        $ineligibleCount = FoodListingPredictionSnapshot::where('eligible_for_training', false)
            ->count();

        $this->info('Eligible recorded outcomes: ' . $totalCount);
        $this->line('No quantity left unreserved: ' . $NoUnsoldCount);
        $this->line('Some quantity left unreserved: ' . $UnsoldCount);
        $this->line('Eligible snapshots waiting for an outcome: ' . $pendingOutcomeCount);
        $this->line('Snapshots not eligible for training: ' . $ineligibleCount);

        $trainingExamples = $trainingDataService->getTrainingExamples();
        $matchingFeatures = $trainingDataService->summarizeMatchingFeatures($trainingExamples);

        $this->line('Matching-input groups with both outcomes: ' . $matchingFeatures['mixed_group_count']);
        $this->line('Listings in those groups: ' . $matchingFeatures['mixed_listing_count']);
        $this->line('Matching inputs can have different outcomes; this does not automatically mean the data is incorrect.');

        return Command::SUCCESS;
    }
}
