<?php

// SEEDERS to test Admin: Report sections only
// instead of creating fake seeders, we can assign real consumer in db with real existed copied values

namespace Database\Seeders;

use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminReportTestDataSeeder extends Seeder
{
    // Creates claimed test reservations for the existing listings so November 2026 reports have data.
    public function run(): void
    {
        // get consumer whos not blocked
        $consumers = User::where('role', 'consumer')
            ->where('is_blocked', false)
            ->get();

        // use existing food listings that still have quantity available)
        $foodListings = FoodListing::where('quantity', '>', 0)->get();
        $allFoodListings = FoodListing::get();

        if ($consumers->count() === 0) {
            throw new \RuntimeException('Add at least one active consumer account before running this seeder.');
        }

        if ($allFoodListings->count() === 0) {
            throw new \RuntimeException('Add at least one food listing before running this seeder.');
        }

        $consumerNumber = 0;
        $createdReservationCount = 0;
        $createdExpiredReservationCount = 0;
        $createdUnsoldFoodListingCount = 0;

        // create 2 claimed reservations for each food listing
        foreach ($foodListings as $foodListing) {
            $existingTestReservationCount = Reservation::where('food_listing_id', $foodListing->id)
                ->where('status', 'claimed')
                ->where('verify_code', 'like', 'RB-NOV26-%')
                ->count();

            $reservationsToCreate = 2 - $existingTestReservationCount;

            for ($reservationNumber = 1; $reservationNumber <= $reservationsToCreate; $reservationNumber++) {
                if ($foodListing->quantity < 1) {
                    break;
                }

                // spread each claimed_at date at November 2026 (for testing choose november)
                $consumer = $consumers[$consumerNumber % $consumers->count()];
                $verifyCode = $this->createUniqueVerifyCode();
                $claimedAt = Carbon::create(2026, 11, random_int(1, 28), random_int(10, 20), random_int(0, 59), 0, 'Asia/Kuala_Lumpur');

                Reservation::create([
                    'consumer_id' => $consumer->id,
                    'food_listing_id' => $foodListing->id,
                    'verify_code' => $verifyCode,
                    'status' => 'claimed',
                    'claimed_at' => $claimedAt,
                    'created_at' => $claimedAt,
                    'updated_at' => $claimedAt,
                ]);

                $foodListing->decrement('quantity');
                $foodListing->refresh();
                $consumerNumber++;
                $createdReservationCount++;
            }
        }

        $claimedTestReservationCount = Reservation::where('status', 'claimed')
            ->where('verify_code', 'like', 'RB-NOV26-%')
            ->count();
        $expiredReservationLimit = (int) floor($claimedTestReservationCount / 2);
        $existingExpiredReservationCount = Reservation::where('status', 'expired')
            ->where('verify_code', 'like', 'RB-NOV26-EXPIRED-%')
            ->count();

        // Create fewer expired reservations than claimed reservations for a more realistic report comparison.
        foreach ($allFoodListings as $foodListing) {
            if ($existingExpiredReservationCount + $createdExpiredReservationCount >= $expiredReservationLimit) {
                break;
            }

            $expiredVerifyCode = 'RB-NOV26-EXPIRED-' . $foodListing->id;
            $expiredReservationExists = Reservation::where('verify_code', $expiredVerifyCode)->exists();

            if ($expiredReservationExists) {
                continue;
            }

            $consumer = $consumers[$consumerNumber % $consumers->count()];
            $expiredAt = Carbon::create(2026, 11, random_int(1, 28), random_int(10, 20), random_int(0, 59), 0, 'Asia/Kuala_Lumpur');

            Reservation::create([
                'consumer_id' => $consumer->id,
                'food_listing_id' => $foodListing->id,
                'verify_code' => $expiredVerifyCode,
                'status' => 'expired',
                'created_at' => $expiredAt,
                'updated_at' => $expiredAt,
            ]);

            $consumerNumber++;
            $createdExpiredReservationCount++;
        }

        $unsoldFoodListingLimit = (int) floor($claimedTestReservationCount / 4);
        $testItemName = 'November 2026 Test Unsold Food';
        $existingUnsoldFoodListingCount = FoodListing::where('item_name', $testItemName)->count();

        // Create a small number of dedicated expired listings instead of changing the vendor's manual listings.
        foreach ($allFoodListings as $foodListing) {
            if ($existingUnsoldFoodListingCount + $createdUnsoldFoodListingCount >= $unsoldFoodListingLimit) {
                break;
            }

            $testListingExists = FoodListing::where('vendor_outlet_id', $foodListing->vendor_outlet_id)
                ->where('item_name', $testItemName)
                ->exists();

            if ($testListingExists) {
                continue;
            }

            $pickupDeadline = Carbon::create(2026, 11, random_int(1, 28), 20, 0, 0, 'Asia/Kuala_Lumpur');

            FoodListing::create([
                'vendor_outlet_id' => $foodListing->vendor_outlet_id,
                'item_name' => $testItemName,
                'category' => 'Food',
                'quantity' => 1,
                'discounted_price' => 3.00,
                'original_price' => 6.00,
                'pickup_start_at' => $pickupDeadline->copy()->subHours(2),
                'expiry_time' => $pickupDeadline,
                'food_expiry_at' => $pickupDeadline->copy()->addHours(2),
                'image_path' => null,
                'status' => 'expired',
                'created_at' => $pickupDeadline->copy()->subHours(3),
                'updated_at' => $pickupDeadline,
            ]);

            $createdUnsoldFoodListingCount++;
        }

        $this->command->info($createdReservationCount . ' November 2026 claimed test reservations were created.');
        $this->command->info($createdExpiredReservationCount . ' November 2026 expired test reservations were created.');
        $this->command->info($createdUnsoldFoodListingCount . ' November 2026 unsold food test listings were created.');
    }

    // Makes a unique code so the reservations table accepts every generated record.
    private function createUniqueVerifyCode(): string
    {
        do {
            $verifyCode = 'RB-NOV26-' . Str::upper(Str::random(8));
        } while (Reservation::where('verify_code', $verifyCode)->exists());

        return $verifyCode;
    }
}
