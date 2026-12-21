<?php

use App\Models\FoodListing;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\AdminFoodListingRiskService;

test('the admin report explains when the prediction model is unavailable', function () {
    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with(null)
        ->andReturn(['model_available' => false, 'predictions' => []]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Predictions are unavailable because a trained model could not be loaded.')
        ->assertSee('Estimates show whether any quantity may remain unreserved at the pickup deadline.')
        ->assertSee('They do not predict the exact quantity or whether reserved food will be collected.');
});

test('the admin report passes the outlet filter and displays a predicted outcome', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Risk Test Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $listing = new FoodListing(['item_name' => 'Risk Test Meal', 'expiry_time' => now()->addHour()]);
    $listing->setRelation('vendorOutlet', $outlet);

    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with((string) $outlet->id)
        ->andReturn(['model_available' => true, 'predictions' => [
            ['food_listing' => $listing, 'initial_quantity' => 9, 'prediction' => 'has_unsold_quantity'],
        ]]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['outlet_id' => $outlet->id]))
        ->assertOk()
        ->assertSee('Risk Test Meal')
        ->assertSee('Predicted: Some quantity left unreserved');
});


test('the unavailable model message counts recorded outcomes across all outlets', function () {
    $outlets = [];

    foreach ([0, 2, 1] as $index => $unsoldQuantity) {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $outlet = VendorOutlet::create([
            'user_id' => $vendor->id,
            'outlet_name' => 'Outcome Outlet ' . $index,
            'outlet_location' => 'Test Location',
        ]);
        $deadline = now()->subHour();
        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Outcome Meal ' . $index,
            'category' => 'Food',
            'quantity' => $unsoldQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'expiry_time' => $deadline,
            'status' => 'expired',
        ]);
        $eligibleForTraining = true;
        if ($index === 2) {
            $eligibleForTraining = false;
        }
        \App\Models\FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => 5,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $deadline->copy()->subHour(),
            'pickup_deadline_at' => $deadline,
            'unsold_quantity' => $unsoldQuantity,
            'outcome_recorded_at' => now(),
            'eligible_for_training' => $eligibleForTraining,
        ]);
        $outlets[] = $outlet;
    }

    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with((string) $outlets[0]->id)
        ->andReturn(['model_available' => false, 'predictions' => []]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['outlet_id' => $outlets[0]->id]))
        ->assertOk()
        ->assertSee('Eligible recorded outcomes across all outlets: 2')
        ->assertSee('1 with no quantity left unreserved')
        ->assertSee('1 with some quantity left unreserved');
});

test('the admin report remains available when the model file is unreadable', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    \Illuminate\Support\Facades\Storage::disk('local')->put('prediction-models/food-listing-risk.rbx', 'invalid model content');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Predictions are unavailable because a trained model could not be loaded.');
});