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