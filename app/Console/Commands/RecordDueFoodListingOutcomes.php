<?php

namespace App\Console\Commands;

use App\Models\FoodListingPredictionSnapshot;
use App\Services\FoodListingOutcomeService;
use Illuminate\Console\Command;

// Record the unsold outcomes for all eligible listings AFTER their pickup deadlines
class RecordDueFoodListingOutcomes extends Command
{
    protected $signature = 'food-listings:record-due-outcomes';

    protected $description = 'Records eligible listing outcomes after their pickup deadlines';

    public function handle(FoodListingOutcomeService $foodListingOutcomeService): int
    {
        $recordedOutcomeCount = 0;

        FoodListingPredictionSnapshot::with('foodListing')
            ->where('eligible_for_training', true)
            ->whereNull('outcome_recorded_at')
            ->where('pickup_deadline_at', '<=', now())
            ->chunkById(100, function ($snapshots) use ($foodListingOutcomeService, &$recordedOutcomeCount) {   // chunkById used to process large datasets in smaller chunks to avoid memory issues
                foreach ($snapshots as $snapshot) {
                    if (!$snapshot->foodListing) {
                        continue;
                    }

                    if ($foodListingOutcomeService->recordOutcome($snapshot->foodListing)) {
                        $recordedOutcomeCount++;
                    }
                }
            });

        // recordedOutcomeCount = number of eligible listings that had their outcomes recorded after pickup deadlines
        $this->info($recordedOutcomeCount . ' food listing outcome(s) recorded.');

        return Command::SUCCESS;
    }
}
