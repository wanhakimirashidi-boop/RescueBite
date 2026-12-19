<?php

use App\Models\FoodListing;
use App\Models\User;
use App\Models\VendorOutlet;

test('dashboard search finds available food by item or outlet name', function () {
    $consumer = User::factory()->create(['role' => 'consumer']);
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Sunrise Bakery',
        'outlet_location' => 'Test Location',
    ]);

    $listingDetails = [
        'vendor_outlet_id' => $outlet->id,
        'item_name' => 'Chocolate Bun',
        'category' => 'Bakery',
        'quantity' => 1,
        'discounted_price' => 5,
        'original_price' => 10,
        'pickup_start_at' => now(),
        'expiry_time' => now()->addDay(),
        'status' => 'active',
    ];

    FoodListing::create($listingDetails);
    $listingDetails['item_name'] = 'Expired Bun';
    $listingDetails['expiry_time'] = now()->subDay();
    FoodListing::create($listingDetails);
    $listingDetails['item_name'] = 'Sold Out Bun';
    $listingDetails['expiry_time'] = now()->addDay();
    $listingDetails['quantity'] = 0;
    FoodListing::create($listingDetails);

    $this->actingAs($consumer)
        ->get(route('dashboard', ['search' => 'Chocolate']))
        ->assertOk()
        ->assertSee('Chocolate Bun')
        ->assertDontSee('Expired Bun')
        ->assertDontSee('Sold Out Bun');

    $this->get(route('dashboard', ['search' => 'Sunrise']))
        ->assertOk()
        ->assertSee('Chocolate Bun')
        ->assertDontSee('Expired Bun')
        ->assertDontSee('Sold Out Bun');

    $this->get(route('dashboard', ['search' => 'No matching meal']))
        ->assertOk()
        ->assertDontSee('Chocolate Bun')
        ->assertSee('No food listings match your search and selected filters.');
});

test('dashboard search works with filters and keeps them in navigation', function () {
    $consumer = User::factory()->create(['role' => 'consumer']);
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Market Cafe',
        'outlet_location' => 'Test Location',
    ]);

    for ($listingNumber = 1; $listingNumber <= 17; $listingNumber++) {
        FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Rice Meal ' . $listingNumber,
            'category' => 'Meals',
            'quantity' => 1,
            'discounted_price' => 5,
            'original_price' => 10,
            'pickup_start_at' => now(),
            'expiry_time' => now()->addDay(),
            'status' => 'active',
        ]);
    }

    $response = $this->actingAs($consumer)->get(route('dashboard', [
        'search' => 'Rice',
        'outlet' => $outlet->id,
        'category' => 'Meals',
        'pickup' => 'today',
    ]));

    $response->assertOk()
        ->assertSee('Rice Meal 1')
        ->assertSee('name="outlet" value="' . $outlet->id . '"', false)
        ->assertSee('name="category" value="Meals"', false)
        ->assertSee('name="pickup" value="today"', false)
        ->assertSee('search=Rice', false)
        ->assertSee('page=2', false);
});
