<?php

use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\ReservationService;

// to test reservation, softdeletes its listing & consumer and checks reservation can still find both

function createReliabilityListing($deadline, $quantity = 1)
{
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Reliability Outlet',
        'outlet_location' => 'Test Location',
    ]);

    return FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Reliability Meal',
        'category' => 'Meals',
        'quantity' => $quantity,
        'discounted_price' => 5,
        'original_price' => 10,
        'expiry_time' => $deadline,
        'status' => 'active',
    ]);
}

test('the final portion can only be reserved once', function () {
    $listing = createReliabilityListing(now()->addHour());
    $consumer = User::factory()->create(['role' => 'consumer']);
    $service = app(ReservationService::class);

    expect($service->createReservation($consumer->id, $listing))->not->toBeNull();
    expect($service->createReservation($consumer->id, $listing))->toBeNull();
    expect($listing->fresh()->quantity)->toBe(0);
    $this->actingAs($consumer)->get(route('dashboard'))->assertDontSee('Reliability Meal');
});

test('archived listings and consumers remain available to reservation history', function () {
    $listing = createReliabilityListing(now()->addHour());
    $consumer = User::factory()->create(['role' => 'consumer']);
    $reservation = app(ReservationService::class)->createReservation($consumer->id, $listing);
    $listing->delete();
    $consumer->delete();

    $reservation->refresh();
    expect($reservation->foodListing->id)->toBe($listing->id);
    expect($reservation->consumer->id)->toBe($consumer->id);
    $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
});

test('a vendor cannot delete a listing while a pickup is unclaimed', function () {
    $listing = createReliabilityListing(now()->addHour());
    $consumer = User::factory()->create(['role' => 'consumer']);
    $reservation = app(ReservationService::class)->createReservation($consumer->id, $listing);
    $vendor = $listing->vendorOutlet->user;

    $this->actingAs($vendor)->delete(route('vendor.food-listings.destroy', $listing))
        ->assertRedirect(route('vendor.dashboard'))
        ->assertSessionHas('error');
    $this->assertNotSoftDeleted($listing);

    $this->get(route('vendor.dashboard'))->assertSee('This listing cannot be deleted while it has unclaimed reservations.');
    $this->post(route('vendor.verify-code.store'), ['verify_code' => $reservation->verify_code])
        ->assertSessionHas('success');
    $this->delete(route('vendor.food-listings.destroy', $listing))->assertSessionHas('success');
    $this->assertSoftDeleted($listing);
    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'claimed']);
});

test('a vendor can delete a listing after its pickup deadline even when expiry has not run', function () {
    $listing = createReliabilityListing(now()->subMinute());
    $consumer = User::factory()->create(['role' => 'consumer']);
    $reservation = Reservation::create([
        'consumer_id' => $consumer->id,
        'food_listing_id' => $listing->id,
        'verify_code' => 'RB-OVERDUE',
        'status' => 'reserved',
    ]);

    $this->actingAs($listing->vendorOutlet->user)
        ->delete(route('vendor.food-listings.destroy', $listing))
        ->assertSessionHas('success');
    $this->assertSoftDeleted($listing);
    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'reserved']);
});

test('pickup codes cannot be claimed at or after the deadline', function () {
    $listing = createReliabilityListing(now()->subMinute());
    $consumer = User::factory()->create(['role' => 'consumer']);
    $reservation = Reservation::create([
        'consumer_id' => $consumer->id,
        'food_listing_id' => $listing->id,
        'verify_code' => 'RB-EXPIRE',
        'status' => 'reserved',
    ]);

    $this->actingAs($listing->vendorOutlet->user)
        ->post(route('vendor.verify-code.store'), ['verify_code' => $reservation->verify_code])
        ->assertSessionHas('error');
    expect($reservation->fresh()->status)->toBe('reserved');
});

test('expiry command and report use the pickup deadline', function () {
    $listing = createReliabilityListing(now()->subDays(2));
    $consumer = User::factory()->create(['role' => 'consumer']);
    $reservation = Reservation::create([
        'consumer_id' => $consumer->id,
        'food_listing_id' => $listing->id,
        'verify_code' => 'RB-REPORT',
        'status' => 'reserved',
    ]);
    $listing->delete();
    $this->artisan('food-listings:expire')->assertSuccessful();
    expect($reservation->fresh()->status)->toBe('expired');

    $admin = User::factory()->create(['role' => 'admin']);
    $deadlineDate = $listing->expiry_time->toDateString();
    $this->actingAs($admin)->get(route('admin.reports', [
        'from_date' => $deadlineDate,
        'to_date' => $deadlineDate,
    ]))->assertOk()->assertViewHas('reportData', function ($reportData) {
        return $reportData['expiredReservationsCount'] === 1;
    });
});
