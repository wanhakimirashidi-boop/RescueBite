<?php

use App\Models\User;
use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\VendorOutlet;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertSoftDeleted($user);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('a vendor cannot delete their account while a pickup is unclaimed', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $consumer = User::factory()->create(['role' => 'consumer']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Profile Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $listing = FoodListing::create([
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Profile Meal',
        'category' => 'Meals',
        'quantity' => 1,
        'discounted_price' => 5,
        'original_price' => 10,
        'expiry_time' => now()->addHour(),
        'status' => 'active',
    ]);
    $reservation = Reservation::create([
        'consumer_id' => $consumer->id,
        'food_listing_id' => $listing->id,
        'verify_code' => 'RB-PROFILE',
        'status' => 'reserved',
    ]);

    $this->actingAs($vendor)->followingRedirects()
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSee('Your account cannot be deleted while you have unclaimed reservations.');
    $this->assertAuthenticatedAs($vendor);
    $this->assertNotSoftDeleted($vendor);
    $this->assertNotSoftDeleted($listing);
    $reservation->update(['status' => 'claimed', 'claimed_at' => now()]);
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
    $this->assertGuest();
    $this->assertSoftDeleted($vendor);
    $this->assertSoftDeleted($listing);
    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'claimed']);
});
