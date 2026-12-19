<?php

use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\ReservationService;

function createCancellationReservation($deadline)
{
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Cancellation Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Cancellation Meal',
        'category' => 'Meals',
        'quantity' => 0,
        'discounted_price' => 5,
        'original_price' => 10,
        'expiry_time' => $deadline,
        'status' => 'active',
    ]);
    $reservation = Reservation::create([
        'consumer_id' => $consumer->id,
        'food_listing_id' => $listing->id,
        'verify_code' => 'RB-CANCEL',
        'status' => 'reserved',
    ]);

    return [$vendor, $consumer, $listing, $reservation];
}

test('a consumer can cancel once and the portion becomes available again', function () {
    [$vendor, $consumer, $listing, $reservation] = createCancellationReservation(now()->addHour());

    $this->actingAs($consumer)->get(route('consumer.rescues'))->assertSee('Cancel Reservation');
    $this->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('success');
    expect($reservation->fresh()->status)->toBe('cancelled');
    expect($listing->fresh()->quantity)->toBe(1);
    $this->get(route('consumer.rescues'))->assertDontSee('RB-CANCEL');
    $this->get(route('consumer.rescues.history'))->assertSee('Cancelled');
    $this->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('error');
    expect($listing->fresh()->quantity)->toBe(1);
    $this->actingAs($vendor)->post(route('vendor.verify-code.store'), ['verify_code' => 'RB-CANCEL'])->assertSessionHas('error');
});

test('other consumers cannot cancel a reservation', function () {
    [$vendor, $consumer, $listing, $reservation] = createCancellationReservation(now()->addHour());
    $otherConsumer = User::factory()->create(['role' => 'consumer']);

    $this->actingAs($otherConsumer)->patch(route('consumer.reservations.cancel', $reservation))->assertForbidden();
    expect($reservation->fresh()->status)->toBe('reserved');
    expect($listing->fresh()->quantity)->toBe(0);
});

test('claimed reservations and reservations past their deadline cannot be cancelled', function () {
    [$vendor, $consumer, $listing, $reservation] = createCancellationReservation(now()->addHour());
    $reservation->update(['status' => 'claimed', 'claimed_at' => now()]);
    $this->actingAs($consumer)->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('error');
    $reservation->update(['status' => 'reserved']);
    $listing->update(['expiry_time' => now()->subMinute()]);
    $this->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('error');
    expect($reservation->fresh()->status)->toBe('reserved');
    expect($listing->fresh()->quantity)->toBe(0);
});

test('cancelling an archived listing does not restore stock', function () {
    [$vendor, $consumer, $listing, $reservation] = createCancellationReservation(now()->addHour());
    $listing->delete();
    $this->actingAs($consumer)->patch(route('consumer.reservations.cancel', $reservation))->assertSessionHas('success');
    expect($reservation->fresh()->status)->toBe('cancelled');
    expect($listing->fresh()->quantity)->toBe(0);
});
