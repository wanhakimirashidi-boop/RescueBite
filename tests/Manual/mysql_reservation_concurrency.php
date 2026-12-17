<?php

// this php is to solve 2 user reservation of the same food listing at the same time

// Run with: php tests/Manual/mysql_reservation_concurrency.php
// This creates a new, uniquely named database and never deletes it.

use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\ReservationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__ . '/../../vendor/autoload.php';
$application = require __DIR__ . '/../../bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

if (config('database.default') !== 'mysql') {
    throw new RuntimeException('The default database connection must be MySQL. No changes were made.');
}

if (isset($argv[1]) && $argv[1] === 'worker') {
    $testDatabaseName = $argv[2];

    if (!preg_match('/^rescuebite_concurrency_[a-f0-9]{16}$/', $testDatabaseName)) {
        throw new RuntimeException('Invalid isolated test database name.');
    }

    config(['database.connections.mysql.url' => null, 'database.connections.mysql.database' => $testDatabaseName]);
    DB::purge('mysql');
    $listing = FoodListing::findOrFail((int) $argv[3]);
    echo "READY\n";
    flush();
    $reservation = app(ReservationService::class)->createReservation((int) $argv[4], $listing);

    if ($reservation) {
        echo "RESERVED\n";
    } else {
        echo "UNAVAILABLE\n";
    }

    exit(0);
}

$testDatabaseName = 'rescuebite_concurrency_' . bin2hex(random_bytes(8));
$existingDatabase = DB::selectOne('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$testDatabaseName]);
if ($existingDatabase) {
    throw new RuntimeException('The generated database name already exists. No changes were made.');
}

DB::statement('CREATE DATABASE `' . $testDatabaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
echo 'Created isolated database: ' . $testDatabaseName . PHP_EOL;

config(['database.connections.mysql.url' => null, 'database.connections.mysql.database' => $testDatabaseName]);
DB::purge('mysql');
$migrationResult = Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
if ($migrationResult !== 0) {
    throw new RuntimeException('The isolated database migrations failed: ' . Artisan::output());
}

$vendor = User::factory()->create(['role' => 'vendor']);
$consumerOne = User::factory()->create(['role' => 'consumer']);
$consumerTwo = User::factory()->create(['role' => 'consumer']);
$outlet = VendorOutlet::create([
    'user_id' => $vendor->id,
    'outlet_name' => 'Concurrency Test Outlet',
    'outlet_location' => 'Test Location',
]);
$listing = FoodListing::create([
    'vendor_outlet_id' => $outlet->id,
    'item_name' => 'Concurrency Test Meal',
    'category' => 'Meals',
    'quantity' => 1,
    'discounted_price' => 5,
    'original_price' => 10,
    'expiry_time' => now()->addHour(),
    'status' => 'active',
]);

$workerOne = new Process([PHP_BINARY, __FILE__, 'worker', $testDatabaseName, (string) $listing->id, (string) $consumerOne->id]);
$workerTwo = new Process([PHP_BINARY, __FILE__, 'worker', $testDatabaseName, (string) $listing->id, (string) $consumerTwo->id]);
$workerOne->setTimeout(30);
$workerTwo->setTimeout(30);

DB::beginTransaction();
try {
    FoodListing::whereKey($listing->id)->lockForUpdate()->firstOrFail();
    $workerOne->start();
    $workerTwo->start();
    $readyDeadline = microtime(true) + 20;

    while (microtime(true) < $readyDeadline) {
        if (str_contains($workerOne->getOutput(), 'READY') && str_contains($workerTwo->getOutput(), 'READY')) {
            break;
        }
        if (!$workerOne->isRunning() || !$workerTwo->isRunning()) {
            throw new RuntimeException('A worker stopped before both reservation attempts were ready.');
        }
        usleep(100000);
    }

    if (!str_contains($workerOne->getOutput(), 'READY') || !str_contains($workerTwo->getOutput(), 'READY')) {
        throw new RuntimeException('Both workers did not become ready in time.');
    }

    usleep(500000);
    if (!$workerOne->isRunning() || !$workerTwo->isRunning()) {
        throw new RuntimeException('Reservation attempts did not both wait for the listing lock.');
    }

    DB::commit();
} catch (Throwable $exception) {
    DB::rollBack();
    throw $exception;
}

$workerOne->wait();
$workerTwo->wait();
if (!$workerOne->isSuccessful() || !$workerTwo->isSuccessful()) {
    throw new RuntimeException('A reservation worker failed: ' . $workerOne->getErrorOutput() . $workerTwo->getErrorOutput());
}

$workerOutput = $workerOne->getOutput() . $workerTwo->getOutput();
$reservationCount = Reservation::where('food_listing_id', $listing->id)->count();
$remainingQuantity = $listing->fresh()->quantity;
if (substr_count($workerOutput, "RESERVED\n") !== 1 || substr_count($workerOutput, "UNAVAILABLE\n") !== 1 || $reservationCount !== 1 || $remainingQuantity !== 0) {
    throw new RuntimeException('Concurrency check failed: ' . $workerOutput . ' reservations=' . $reservationCount . ' quantity=' . $remainingQuantity);
}

echo 'PASS: Both attempts waited for the lock; one reserved, one was rejected, and quantity is zero.' . PHP_EOL;
echo 'The isolated test database was kept: ' . $testDatabaseName . PHP_EOL;
