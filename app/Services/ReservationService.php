<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Reservation;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    // Checks whether food listing can still be reserved
    public function isFoodListingAvailable(FoodListing $foodListing)
    {
        if ($foodListing->status !== 'active') {
            return false;
        }

        if ($foodListing->quantity < 1) {
            return false;
        }

        if ($foodListing->expiry_time->lessThanOrEqualTo(now())) {
            return false;
        }

        return true;
    }

    // Creates a reservation, makes a pickup code, and reduces the available food quantity
    public function createReservation($consumerId, FoodListing $foodListing, $quantity = 1)
    {
        return DB::transaction(function () use ($consumerId, $foodListing, $quantity) {
            $lockedListing = FoodListing::whereKey($foodListing->id)->lockForUpdate()->first();

            if (!$lockedListing || !$this->isFoodListingAvailable($lockedListing) || $quantity < 1 || $lockedListing->quantity < $quantity) {
                return null;
            }

            $reservation = Reservation::create([
                'consumer_id' => $consumerId,
                'food_listing_id' => $lockedListing->id,
                'quantity' => $quantity,
                'verify_code' => $this->generateVerifyCode(),
                'status' => 'reserved',
            ]);

            $lockedListing->decrement('quantity', $quantity);

            return $reservation;
        });
    }

    // Cancels one reservation and returns its portion when the listing is available
    public function cancelReservation($consumerId, Reservation $reservation)
    {                              // $consumerId = logged in user, $reservation = reservation they want to cancel
        return DB::transaction(function () use ($consumerId, $reservation) {
            $foodListing = FoodListing::withTrashed()->whereKey($reservation->food_listing_id)
                ->lockForUpdate()->first(); // lock listing until transaction finish. Another transaction trying to change teh same listing must wait 
            $lockedReservation = Reservation::whereKey($reservation->id)->lockForUpdate()->first();

            // Check if reservation belongs to consumer and if food listing exists
            if (!$foodListing || !$lockedReservation || $lockedReservation->consumer_id !== $consumerId) {
                return false;
            }   // return false tells the controller that cancellation didnt happen

            // Check if reservation is still active and food listing not expired
            if ($lockedReservation->status !== 'reserved' || $foodListing->expiry_time->lessThanOrEqualTo(now())) {
                return false;
            }

            $lockedReservation->update(['status' => 'cancelled']);

            // if foodListing is not trashed and still active, increment quantity
            if (!$foodListing->trashed() && $foodListing->status === 'active') {
                $foodListing->increment('quantity', $lockedReservation->quantity);
            }

            return true;
        });
    }

    // Creates short pickup code thats different from other codes
    private function generateVerifyCode()
    {
        do {
            $verifyCode = 'RB-' . Str::upper(Str::random(6));
        } while (Reservation::where('verify_code', $verifyCode)->exists());

        return $verifyCode;
    }
}
