<?php

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\FoodListingOutcomeService;
use App\Services\FoodListingTrainingDataService;
use App\Services\FoodListingRiskPredictionService;
use App\Services\FoodListingModelTrainingService;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\Datasets\Labeled;

function createOutcomeTestListing($deadline, $quantity, $eligibleForTraining = true)
{
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Outcome Test Outlet',
        'outlet_location' => 'Test Location',
    ]);

    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Outcome Test Meal',
        'category' => 'Food',
        'quantity' => $quantity,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $deadline->copy()->subHour(),
        'expiry_time' => $deadline,
        'status' => 'active',
    ]);

    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $listing->id,
        'category' => $listing->category,
        'initial_quantity' => 5,
        'original_price' => $listing->original_price,
        'discounted_price' => $listing->discounted_price,
        'pickup_start_at' => $listing->pickup_start_at,
        'pickup_deadline_at' => $listing->expiry_time,
        'eligible_for_training' => $eligibleForTraining,
    ]);

    return $listing;
}

test('an eligible listing records remaining quantity only once after its deadline', function () {
    $listing = createOutcomeTestListing(now()->subMinute(), 2); // createOutcomeTestListing is a helper function (FoodListingOutcomeService.php) that creates a listing and its snapshot with the specified deadline and quantity
    $service = app(FoodListingOutcomeService::class);

    expect($service->recordOutcome($listing))->toBeTrue();
    expect($service->recordOutcome($listing))->toBeFalse();
    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $listing->id,
        'unsold_quantity' => 2,
    ]);
});

test('a zero quantity is recorded as an outcome', function () {
    $listing = createOutcomeTestListing(now()->subMinute(), 0);

    expect(app(FoodListingOutcomeService::class)->recordOutcome($listing))->toBeTrue();
    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $listing->id,
        'unsold_quantity' => 0,
    ]);
});

test('future and ineligible listings do not record outcomes', function () {
    $futureListing = createOutcomeTestListing(now()->addHour(), 2);
    $ineligibleListing = createOutcomeTestListing(now()->subMinute(), 2, false);
    $service = app(FoodListingOutcomeService::class);

    expect($service->recordOutcome($futureListing))->toBeFalse();
    expect($service->recordOutcome($ineligibleListing))->toBeFalse();
    expect(FoodListingPredictionSnapshot::whereNotNull('outcome_recorded_at')->count())->toBe(0);
});

test('changed deadlines and archived listings do not record outcomes', function () {
    $changedListing = createOutcomeTestListing(now()->subHour(), 2);
    $changedListing->update(['expiry_time' => now()->subMinute()]);
    $archivedListing = createOutcomeTestListing(now()->subMinute(), 2);
    $archivedListing->delete();
    $service = app(FoodListingOutcomeService::class);

    expect($service->recordOutcome($changedListing))->toBeFalse();
    expect($service->recordOutcome($archivedListing))->toBeFalse();
    expect(FoodListingPredictionSnapshot::whereNotNull('outcome_recorded_at')->count())->toBe(0);
});

test('the outcome command records only the selected listing without changing its status', function () {
    $selectedListing = createOutcomeTestListing(now()->subMinute(), 2);
    $otherListing = createOutcomeTestListing(now()->subMinute(), 1);

    $this->artisan('food-listings:record-outcome', ['listingId' => $selectedListing->id])
        ->assertSuccessful();

    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $selectedListing->id,
        'unsold_quantity' => 2,
    ]);
    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $otherListing->id,
        'unsold_quantity' => null,
    ]);
    expect($selectedListing->fresh()->status)->toBe('active');
});

test('the outcome command rejects invalid and missing listing IDs', function () {
    $this->artisan('food-listings:record-outcome', ['listingId' => 'invalid'])->assertFailed();
    $this->artisan('food-listings:record-outcome', ['listingId' => '999999'])->assertFailed();
});

test('the due outcomes command records eligible snapshots without changing listing statuses', function () {
    $dueListing = createOutcomeTestListing(now()->subMinute(), 2);
    $futureListing = createOutcomeTestListing(now()->addHour(), 1);
    $ineligibleListing = createOutcomeTestListing(now()->subMinute(), 3, false);
    $archivedListing = createOutcomeTestListing(now()->subMinute(), 4);
    $archivedListing->delete();

    $this->artisan('food-listings:record-due-outcomes')->assertSuccessful();
    $this->artisan('food-listings:record-due-outcomes')->expectsOutput('0 food listing outcome(s) recorded.')->assertSuccessful();

    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $dueListing->id,
        'unsold_quantity' => 2,
    ]);
    foreach ([$futureListing, $ineligibleListing, $archivedListing] as $listing) {
        $this->assertDatabaseHas('food_listing_prediction_snapshots', [
            'food_listing_id' => $listing->id,
            'unsold_quantity' => null,
        ]);
    }
    expect($dueListing->fresh()->status)->toBe('active');
});

test('the training summary counts only eligible recorded outcomes', function () {
    $noUnsoldListing = createOutcomeTestListing(now()->subMinute(), 0);
    $unsoldListing = createOutcomeTestListing(now()->subMinute(), 2);
    $ineligibleListing = createOutcomeTestListing(now()->subMinute(), 1, false);
    createOutcomeTestListing(now()->addHour(), 1);

    $service = app(FoodListingOutcomeService::class);
    $service->recordOutcome($noUnsoldListing);
    $service->recordOutcome($unsoldListing);
    FoodListingPredictionSnapshot::where('food_listing_id', $ineligibleListing->id)->update([
        'unsold_quantity' => 1,
        'outcome_recorded_at' => now(),
    ]);

    $this->artisan('food-listings:training-summary')
        ->expectsOutput('Eligible recorded outcomes: 2')
        ->expectsOutput('No quantity left unreserved: 1')
        ->expectsOutput('Some quantity left unreserved: 1')
        ->expectsOutput('Eligible snapshots waiting for an outcome: 1')
        ->expectsOutput('Snapshots not eligible for training: 1')
        ->expectsOutput('Matching-input groups with both outcomes: 1')
        ->expectsOutput('Listings in those groups: 2')
        ->assertSuccessful();
});

test('training examples separate creation details from recorded outcomes', function () {
    $noUnsoldListing = createOutcomeTestListing(now()->subMinute(), 0);
    $unsoldListing = createOutcomeTestListing(now()->subMinute(), 2);
    createOutcomeTestListing(now()->addHour(), 1);
    $ineligibleListing = createOutcomeTestListing(now()->subMinute(), 1, false);

    $outcomeService = app(FoodListingOutcomeService::class);
    $outcomeService->recordOutcome($noUnsoldListing);
    $outcomeService->recordOutcome($unsoldListing);
    FoodListingPredictionSnapshot::where('food_listing_id', $ineligibleListing->id)->update([
        'unsold_quantity' => 1,
        'outcome_recorded_at' => now(),
    ]);

    $trainingExamples = app(FoodListingTrainingDataService::class)->getTrainingExamples();

    expect($trainingExamples)->toHaveCount(2);
    expect($trainingExamples[0]['features']['initial_quantity'])->toBe(5);
    expect($trainingExamples[0]['features'])->not->toHaveKey('unsold_quantity');
    expect($trainingExamples[0]['has_unsold_quantity'])->toBeFalse();
    expect($trainingExamples[1]['has_unsold_quantity'])->toBeTrue();
});

test('the Rubix dataset keeps samples and outcome labels in matching order', function () {
    $noUnsoldListing = createOutcomeTestListing(now()->subMinute(), 0);
    $unsoldListing = createOutcomeTestListing(now()->subMinute(), 2);
    createOutcomeTestListing(now()->addHour(), 1);

    $outcomeService = app(FoodListingOutcomeService::class);
    $outcomeService->recordOutcome($noUnsoldListing);
    $outcomeService->recordOutcome($unsoldListing);

    $dataset = app(FoodListingTrainingDataService::class)->getLabeledDataset();

    expect($dataset->numSamples())->toBe(2);
    expect($dataset->sample(0)[0])->toBe('Food');
    expect($dataset->sample(0)[1])->toBe(5.0);
    expect($dataset->labels())->toBe(['no_unsold_quantity', 'has_unsold_quantity']);
});

test('a trained tree can predict using the original listing snapshot', function () {
    $listing = createOutcomeTestListing(now()->addHour(), 3);
    $snapshot = FoodListingPredictionSnapshot::where('food_listing_id', $listing->id)->firstOrFail();
    $samples = [];
    $labels = [];

    for ($exampleNumber = 0; $exampleNumber < 20; $exampleNumber++) {
        $quantity = 1.0;
        $label = 'no_unsold_quantity';

        if ($exampleNumber >= 10) {
            $quantity = 8.0;
            $label = 'has_unsold_quantity';
        }

        $samples[] = ['Food', $quantity, 10.0, 5.0, 1];
        $labels[] = $label;
    }

    $tree = app(FoodListingModelTrainingService::class)->train(new Labeled($samples, $labels));
    $prediction = app(FoodListingRiskPredictionService::class)->predict($tree, $snapshot);

    expect($prediction)->toBeIn(['no_unsold_quantity', 'has_unsold_quantity']);
    expect($snapshot->initial_quantity)->toBe(5);
    expect($listing->quantity)->toBe(3);
});

test('prediction skips untrained models and listings that cannot be predicted', function () {
    $listing = createOutcomeTestListing(now()->addHour(), 2);
    $snapshot = FoodListingPredictionSnapshot::where('food_listing_id', $listing->id)->firstOrFail();
    $predictionService = app(FoodListingRiskPredictionService::class);

    expect($predictionService->predict(new ClassificationTree(), $snapshot))->toBeNull();

    $samples = array_merge(array_fill(0, 10, [1.0]), array_fill(0, 10, [8.0]));
    $labels = array_merge(array_fill(0, 10, 'no_unsold_quantity'), array_fill(0, 10, 'has_unsold_quantity'));
    $tree = app(FoodListingModelTrainingService::class)->train(new Labeled($samples, $labels));

    $snapshot->eligible_for_training = false;
    expect($predictionService->predict($tree, $snapshot))->toBeNull();

    $snapshot->eligible_for_training = true;
    $snapshot->pickup_deadline_at = now()->subMinute();
    expect($predictionService->predict($tree, $snapshot))->toBeNull();

    $snapshot->pickup_deadline_at = $listing->expiry_time;
    $listing->quantity = 0;
    $snapshot->setRelation('foodListing', $listing);
    expect($predictionService->predict($tree, $snapshot))->toBeNull();
});


test('matching feature summary excludes groups with only one outcome', function () {
    $features = [
        'category' => 'Food',
        'initial_quantity' => 5,
        'original_price' => 10.0,
        'discounted_price' => 5.0,
        'pickup_day_of_week' => 1,
    ];
    $otherFeatures = $features;
    $otherFeatures['initial_quantity'] = 8;

    $trainingExamples = [
        ['features' => $features, 'has_unsold_quantity' => false],
        ['features' => $features, 'has_unsold_quantity' => true],
        ['features' => $features, 'has_unsold_quantity' => true],
        ['features' => $otherFeatures, 'has_unsold_quantity' => true],
    ];

    $summary = app(FoodListingTrainingDataService::class)->summarizeMatchingFeatures($trainingExamples);

    expect($summary)->toBe(['mixed_group_count' => 1, 'mixed_listing_count' => 3]);
    expect(app(FoodListingTrainingDataService::class)->summarizeMatchingFeatures([]))
        ->toBe(['mixed_group_count' => 0, 'mixed_listing_count' => 0]);
});
