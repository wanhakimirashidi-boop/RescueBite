<?php

// FOR FOOD LISTING SERVICE

namespace App\Services;

use App\Models\VendorOutlet;
use Carbon\Carbon;

class FoodListingService
{
    // Checks whether the pickup start and deadline are within the outlet hours for their own dates.
    public function getPickupTimeErrors(VendorOutlet $vendorOutlet, $pickupStartAt, $pickupDeadlineAt)
    {
        $pickupTimeErrors = [];
        $pickupStartTime = Carbon::parse($pickupStartAt);
        $pickupDeadline = Carbon::parse($pickupDeadlineAt);
        $outletOpeningTime = Carbon::parse($pickupStartTime->format('Y-m-d') . ' ' . $vendorOutlet->opening_time);
        $outletClosingTime = Carbon::parse($pickupStartTime->format('Y-m-d') . ' ' . $vendorOutlet->closing_time);
        $deadlineDayOpeningTime = Carbon::parse($pickupDeadline->format('Y-m-d') . ' ' . $vendorOutlet->opening_time);
        $deadlineDayClosingTime = Carbon::parse($pickupDeadline->format('Y-m-d') . ' ' . $vendorOutlet->closing_time);

        if ($pickupStartTime->lessThan($outletOpeningTime) || $pickupStartTime->greaterThan($outletClosingTime)) {
            $pickupTimeErrors['pickup_start_at'] = 'The pickup start time must be during your outlet opening hours.';
        }

        if ($pickupDeadline->lessThan($deadlineDayOpeningTime) || $pickupDeadline->greaterThan($deadlineDayClosingTime)) {
            $pickupTimeErrors['expiry_time'] = 'The pickup deadline must be during your outlet opening hours.';
        }

        return $pickupTimeErrors;
    }
}
