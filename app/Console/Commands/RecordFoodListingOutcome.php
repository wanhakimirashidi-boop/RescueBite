<?php

namespace App\Console\Commands;

use App\Models\FoodListing;
use App\Services\FoodListingOutcomeService;
use Illuminate\Console\Command;

// Record the unsold outcome for one chosen listing
class RecordFoodListingOutcome extends Command
{
    protected $signature = 'food-listings:record-outcome {listingId : The ID of one food listing}';

    protected $description = 'Records the unsold outcome for one eligible food listing';

    public function handle(FoodListingOutcomeService $foodListingOutcomeService): int
    {
        $listingId = (string) $this->argument('listingId');

        // not integer
        if (!ctype_digit($listingId) || (int) $listingId < 1) {
            $this->error('Enter a valid food listing ID.');
            return Command::FAILURE;
        }

        $foodListing = FoodListing::find($listingId);

        if (!$foodListing) {
            $this->error('Food listing not found or archived.');
            return Command::FAILURE;
        }

        if (!$foodListingOutcomeService->recordOutcome($foodListing)) {
            $this->error('Outcome was not recorded. Check the pickup deadline and snapshot eligibility.');
            return Command::FAILURE;
        }

        $this->info('Outcome recorded for food listing ' . $foodListing->id . '.');

        return Command::SUCCESS;
    }
}
