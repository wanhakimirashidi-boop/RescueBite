<?php

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\FoodListingOutcomeService;

test('multiple portions are reserved and fully restored on cancellation', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Quantity Outlet', 'outlet_location' => 'Test Location']);
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id, 'item_name' => 'Quantity Meal', 'category' => 'Meals',
        'quantity' => 5, 'discounted_price' => 5, 'original_price' => 10,
        'expiry_time' => now()->addHour(), 'status' => 'active',
    ]);

    $this->actingAs($consumer)->post(route('consumer.reservations.store', $listing), ['quantity' => 3])->assertRedirect(route('consumer.rescues'));
    $reservation = Reservation::where('consumer_id', $consumer->id)->firstOrFail();
    expect($reservation->quantity)->toBe(3);
    expect($listing->fresh()->quantity)->toBe(2);
    $this->get(route('consumer.rescues'))->assertSee('Quantity: 3');
    $this->actingAs($vendor)->get(route('vendor.dashboard', ['list' => 'reserved']))->assertSee('Quantity: 3');

    $this->actingAs($consumer)->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('success');
    expect($listing->fresh()->quantity)->toBe(5);
    $this->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('error');
    expect($listing->fresh()->quantity)->toBe(5);
    $this->get(route('consumer.rescues.history'))->assertSee('Quantity: 3');
});

test('requested quantity must be positive and available', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Limit Outlet', 'outlet_location' => 'Test Location']);
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id, 'item_name' => 'Limit Meal', 'category' => 'Meals',
        'quantity' => 2, 'discounted_price' => 5, 'original_price' => 10,
        'expiry_time' => now()->addHour(), 'status' => 'active',
    ]);

    $this->actingAs($consumer)->post(route('consumer.reservations.store', $listing), ['quantity' => 0])->assertSessionHasErrors('quantity');
    $this->post(route('consumer.reservations.store', $listing), ['quantity' => 3])->assertSessionHasErrors('quantity');
    expect($listing->fresh()->quantity)->toBe(2);
    expect(Reservation::where('food_listing_id', $listing->id)->count())->toBe(0);
});

test('claimed portions are included in report totals', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $admin = User::factory()->create(['role' => 'admin']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Report Outlet', 'outlet_location' => 'Test Location']);
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id, 'item_name' => 'Report Meal', 'category' => 'Meals',
        'quantity' => 2, 'discounted_price' => 5, 'original_price' => 10,
        'expiry_time' => now()->addHour(), 'status' => 'active',
    ]);
    Reservation::create([
        'consumer_id' => $consumer->id, 'food_listing_id' => $listing->id, 'quantity' => 3,
        'verify_code' => 'RB-QUANTITY', 'status' => 'claimed', 'claimed_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('admin.reports'))->assertOk()->assertViewHas('reportData', function ($reportData) {
        return $reportData['itemsRescued'] == 3 && $reportData['overallRevenue'] == 15 && $reportData['overallSavings'] == 15;
    });
});
test('multiple portions leave the correct quantity for the ML outcome', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Outcome Outlet', 'outlet_location' => 'Test Location']);
    $deadline = now()->addHour();
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id, 'item_name' => 'Outcome Meal', 'category' => 'Meals',
        'quantity' => 5, 'discounted_price' => 5, 'original_price' => 10,
        'pickup_start_at' => now(), 'expiry_time' => $deadline, 'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $listing->id, 'category' => 'Meals', 'initial_quantity' => 5,
        'original_price' => 10, 'discounted_price' => 5, 'pickup_start_at' => $listing->pickup_start_at,
        'pickup_deadline_at' => $deadline, 'eligible_for_training' => true,
    ]);

    $this->actingAs($consumer)->post(route('consumer.reservations.store', $listing), ['quantity' => 3])->assertRedirect(route('consumer.rescues'));
    $this->travel(2)->hours();
    expect(app(FoodListingOutcomeService::class)->recordOutcome($listing))->toBeTrue();
    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $listing->id, 'initial_quantity' => 5, 'unsold_quantity' => 2,
    ]);
});

test('cancelling multiple portions restores the ML outcome quantity', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Cancellation Outcome Outlet', 'outlet_location' => 'Test Location']);
    $deadline = now()->addHour();
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id, 'item_name' => 'Cancellation Outcome Meal', 'category' => 'Meals',
        'quantity' => 5, 'discounted_price' => 5, 'original_price' => 10,
        'pickup_start_at' => now(), 'expiry_time' => $deadline, 'status' => 'active',
    ]);
    FoodListingPredictionSnapshot::create([
        'food_listing_id' => $listing->id, 'category' => 'Meals', 'initial_quantity' => 5,
        'original_price' => 10, 'discounted_price' => 5, 'pickup_start_at' => $listing->pickup_start_at,
        'pickup_deadline_at' => $deadline, 'eligible_for_training' => true,
    ]);

    $this->actingAs($consumer)->post(route('consumer.reservations.store', $listing), ['quantity' => 3])->assertRedirect(route('consumer.rescues'));
    $reservation = Reservation::where('consumer_id', $consumer->id)->firstOrFail();
    $this->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('success');
    $this->travel(2)->hours();
    expect(app(FoodListingOutcomeService::class)->recordOutcome($listing))->toBeTrue();
    $this->assertDatabaseHas('food_listing_prediction_snapshots', [
        'food_listing_id' => $listing->id, 'initial_quantity' => 5, 'unsold_quantity' => 5,
    ]);
});
