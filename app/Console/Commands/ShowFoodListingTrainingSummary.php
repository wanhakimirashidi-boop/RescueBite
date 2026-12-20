<?php

namespace App\Console\Commands;

use App\Models\FoodListingPredictionSnapshot;
use Illuminate\Console\Command;

// to show the number of eligible listing outcomes available for training
class ShowFoodListingTrainingSummary extends Command
{
    protected $signature = 'food-listings:training-summary';

    protected $description = 'Shows the number of eligible listing outcomes available for training';

    public function handle(): int
    {
        $eligibleOutcomes = FoodListingPredictionSnapshot::where('eligible_for_training', true)
            ->whereNotNull('outcome_recorded_at')
            ->whereNotNull('unsold_quantity');

        // count the number how many sold and unsold quantity
        $NoUnsoldCount = (clone $eligibleOutcomes)->where('unsold_quantity', 0)->count();
        $UnsoldCount = (clone $eligibleOutcomes)->where('unsold_quantity', '>', 0)->count();
        $totalCount = $NoUnsoldCount + $UnsoldCount;

        $this->info('Eligible recorded outcomes: ' . $totalCount);
        $this->line('No portions left: ' . $NoUnsoldCount);
        $this->line('At least one portion left: ' . $UnsoldCount);

        return Command::SUCCESS;
    }
}
