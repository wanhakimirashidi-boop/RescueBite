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
        ->assertSee('Predictions are unavailable until a model has been trained and saved.');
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
            ['food_listing' => $listing, 'prediction' => 'has_unsold_quantity'],
        ]]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['outlet_id' => $outlet->id]))
        ->assertOk()
        ->assertSee('Risk Test Meal')
        ->assertSee('Predicted: Some quantity left unreserved');
});
