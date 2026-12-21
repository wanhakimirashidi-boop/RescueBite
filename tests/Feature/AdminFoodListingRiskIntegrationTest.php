<?php

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\FoodListingModelStorageService;
use App\Services\FoodListingModelTrainingService;
use Illuminate\Support\Facades\Storage;
use Rubix\ML\Datasets\Labeled;

test('admin predictions load a saved tree and respect the outlet filter', function () {
    Storage::fake('local');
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
    $tree->setEvaluationMetrics([
        'test_count' => 10,
        'correct_predictions' => 8,
        'correct_baseline_predictions' => 5,
    ]);
    app(FoodListingModelStorageService::class)->save($tree);

    $outlets = [];
    foreach (['Selected', 'Other'] as $outletName) {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $outlet = VendorOutlet::create([
            'user_id' => $vendor->id,
            'outlet_name' => $outletName . ' Outlet',
            'outlet_location' => 'Test Location',
        ]);
        $deadline = now()->addHour();
        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => $outletName . ' Meal',
            'category' => 'Food',
            'quantity' => 5,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => now()->addMinutes(10),
            'expiry_time' => $deadline,
            'status' => 'active',
        ]);
        FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => 9,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $listing->pickup_start_at,
            'pickup_deadline_at' => $deadline,
            'eligible_for_training' => true,
        ]);
        $outlets[] = $outlet;
    }

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->get(route('admin.reports', ['outlet_id' => $outlets[0]->id]))
        ->assertOk()
        ->assertSee('Saved model test results')
        ->assertSee('Correct predictions: 8 of 10 listings.')
        ->assertSee('Selected Meal')
        ->assertSee('<td>9</td>', false)
        ->assertSee('<td>5</td>', false)
        ->assertDontSee('Other Meal')
        ->assertSee('quantity left unreserved');
});

test('an admin can train, save, and display predictions through the complete workflow', function () {
    Storage::fake('local');
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Integration Outlet',
        'outlet_location' => 'Integration Location',
    ]);

    for ($listingNumber = 0; $listingNumber < 50; $listingNumber++) {
        $createdAt = now()->subDays(60)->addHours($listingNumber * 2);
        $pickupDeadline = $createdAt->copy()->addMinutes(30);
        $initialQuantity = 2;
        $unsoldQuantity = 0;

        if ($listingNumber % 2 === 1) {
            $initialQuantity = 8;
            $unsoldQuantity = 2;
        }

        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Historical Meal ' . $listingNumber,
            'category' => 'Food',
            'quantity' => $unsoldQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $createdAt->copy()->addMinutes(10),
            'expiry_time' => $pickupDeadline,
            'status' => 'expired',
        ]);

        $snapshot = FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => $initialQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $listing->pickup_start_at,
            'pickup_deadline_at' => $pickupDeadline,
            'unsold_quantity' => $unsoldQuantity,
            'outcome_recorded_at' => $pickupDeadline->copy()->addMinute(),
            'eligible_for_training' => true,
        ]);
        $snapshot->created_at = $createdAt;
        $snapshot->save();
    }

    $pickupDeadline = now()->addHour();
    $activeListing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Active Integration Meal',
        'category' => 'Food',
        'quantity' => 8,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => now()->addMinutes(10),
        'expiry_time' => $pickupDeadline,
        'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $activeListing->id,
        'category' => 'Food',
        'initial_quantity' => 8,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $activeListing->pickup_start_at,
        'pickup_deadline_at' => $pickupDeadline,
        'eligible_for_training' => true,
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.train-risk-model'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_training_success');

    Storage::disk('local')->assertExists('prediction-models/food-listing-risk.rbx');
    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Saved model test results')
        ->assertSee('Correct predictions: 10 of 10 listings.')
        ->assertSee('Active Integration Meal')
        ->assertSee('Predicted: Some quantity left unreserved');
});


test('the experimental preview uses an evaluated tree without saving a model', function () {
    Storage::fake('local');
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Preview Outlet',
        'outlet_location' => 'Test Location',
    ]);

    for ($listingNumber = 0; $listingNumber < 50; $listingNumber++) {
        $createdAt = now()->subDays(60)->addHours($listingNumber * 2);
        $pickupDeadline = $createdAt->copy()->addMinutes(30);
        $initialQuantity = 2;
        $unsoldQuantity = 0;

        if ($listingNumber % 2 === 1) {
            $unsoldQuantity = 1;
            if ($listingNumber < 40) {
                $initialQuantity = 8;
            }
        }

        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Past Preview Meal ' . $listingNumber,
            'category' => 'Food',
            'quantity' => $unsoldQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $createdAt->copy()->addMinutes(10),
            'expiry_time' => $pickupDeadline,
            'status' => 'expired',
        ]);
        $snapshot = FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => $initialQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $listing->pickup_start_at,
            'pickup_deadline_at' => $pickupDeadline,
            'unsold_quantity' => $unsoldQuantity,
            'outcome_recorded_at' => $pickupDeadline->copy()->addMinute(),
            'eligible_for_training' => true,
        ]);
        $snapshot->created_at = $createdAt;
        $snapshot->save();
    }

    $deadline = now()->addHour();
    $activeListing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Preview Active Meal',
        'category' => 'Food',
        'quantity' => 3,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => now()->addMinutes(10),
        'expiry_time' => $deadline,
        'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $activeListing->id,
        'category' => 'Food',
        'initial_quantity' => 8,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $activeListing->pickup_start_at,
        'pickup_deadline_at' => $deadline,
        'eligible_for_training' => true,
    ]);

    $pastDeadline = now()->subHour();
    $pastListing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Past Deadline Preview Meal',
        'category' => 'Food',
        'quantity' => 2,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $pastDeadline->copy()->subHour(),
        'expiry_time' => $pastDeadline,
        'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $pastListing->id,
        'category' => 'Food',
        'initial_quantity' => 2,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $pastListing->pickup_start_at,
        'pickup_deadline_at' => $pastDeadline,
        'eligible_for_training' => true,
    ]);

    $otherVendor = User::factory()->create(['role' => 'vendor']);
    $otherOutlet = VendorOutlet::create([
        'user_id' => $otherVendor->id,
        'outlet_name' => 'Other Preview Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $otherListing = FoodListing::create([
        'vendor_outlet_id' => $otherOutlet->id,
        'item_name' => 'Other Outlet Preview Meal',
        'category' => 'Food',
        'quantity' => 3,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => now()->addMinutes(10),
        'expiry_time' => $deadline,
        'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $otherListing->id,
        'category' => 'Food',
        'initial_quantity' => 3,
        'original_price' => 10,
        'discounted_price' => 5,
        'pickup_start_at' => $otherListing->pickup_start_at,
        'pickup_deadline_at' => $deadline,
        'eligible_for_training' => true,
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $reportFilters = ['from_date' => '2026-11-01', 'to_date' => '2026-11-30', 'outlet_id' => $outlet->id];
    $this->actingAs($admin)->post(route('admin.reports.preview-risk-model'), $reportFilters)
        ->assertRedirect(route('admin.reports', $reportFilters))
        ->assertSessionHas('risk_experimental_preview');

    Storage::disk('local')->assertMissing('prediction-models/food-listing-risk.rbx');
    $this->actingAs($admin)->get(route('admin.reports', $reportFilters))
        ->assertOk()
        ->assertSee('Experimental preview — demonstration only')
        ->assertSee('Correct predictions')
        ->assertSee('Baseline correct')
        ->assertSee('5 of 10')
        ->assertSee('Preview Active Meal')
        ->assertDontSee('Past Deadline Preview Meal')
        ->assertDontSee('Other Outlet Preview Meal')
        ->assertSee('Prediction at Pickup Deadline')
        ->assertSee('Some unreserved')
        ->assertSee('Do not use them for decisions.');

    // An existing saved model must remain unchanged after another preview.
    $savedSamples = array_merge(
        array_fill(0, 10, ['Food', 2.0, 10.0, 5.0, 1]),
        array_fill(0, 10, ['Food', 8.0, 10.0, 5.0, 1])
    );
    $savedLabels = array_merge(
        array_fill(0, 10, 'no_unsold_quantity'),
        array_fill(0, 10, 'has_unsold_quantity')
    );
    $savedTree = app(FoodListingModelTrainingService::class)->train(new Labeled($savedSamples, $savedLabels));
    app(FoodListingModelStorageService::class)->save($savedTree);
    $modelPath = 'prediction-models/food-listing-risk.rbx';
    $originalModelContents = Storage::disk('local')->get($modelPath);

    $this->actingAs($admin)->post(route('admin.reports.preview-risk-model'), $reportFilters)
        ->assertRedirect(route('admin.reports', $reportFilters))
        ->assertSessionHas('risk_experimental_preview');

    expect(Storage::disk('local')->get($modelPath))->toBe($originalModelContents);
});
