<?php

namespace App\Http\Controllers;

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\Reservation;
use App\Services\FoodListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VendorController extends Controller
{
    private $foodListingService;

    public function __construct(FoodListingService $foodListingService)
    {
        $this->foodListingService = $foodListingService;
    }

    // Shows one latest-first vendor list selected by the list link in vendor/dashboard.blade.php.
    // It uses FoodListing for active and expired listings, and Reservation for reserved and claimed pickups.
    public function dashboard(Request $request)
    {
        $vendorOutlet = auth()->user()->vendorOutlet;   //vendorOutlet.php is from VendorOutlet model, relationship with User model

        // Vendor Inventory Category
        $currentList = $request->query('list', 'active');
        $availableLists = ['active', 'reserved', 'claimed', 'expired'];

        if (!in_array($currentList, $availableLists)) {
            $currentList = 'active';
        }

        // foodListings is from VendorOutlet.php model, relationship with FoodListing model
        $listingCount = $vendorOutlet->foodListings()->count(); // number of listing

        // Include archived listings here so past reserved and claimed pickups remain visible.
        $foodListingIds = FoodListing::withTrashed()
            ->where('vendor_outlet_id', $vendorOutlet->id)
            ->pluck('id');

        // $totalReserved & $totalClaimed are from Reservation.php model, relationship with FoodListing model
        $totalReserved = Reservation::whereIn('food_listing_id', $foodListingIds)
            ->where('status', 'reserved')
            ->count();

        $totalClaimed = Reservation::whereIn('food_listing_id', $foodListingIds)
            ->where('status', 'claimed')
            ->count();

        // For Vendor Inventory Category, show the selected list of records with pagination and sorting 
        if ($currentList === 'reserved') {
            $vendorRecords = Reservation::whereIn('food_listing_id', $foodListingIds)
                ->where('status', 'reserved')
                ->with(['consumer', 'foodListing'])
                ->orderByDesc('created_at')
                ->paginate(10)
                ->withQueryString();
            $listEyebrow = 'Customer pickup requests';
            $listTitle = 'Reserved listings';
            $emptyMessage = 'There are no reserved listings right now.';
        } elseif ($currentList === 'claimed') {
            $vendorRecords = Reservation::whereIn('food_listing_id', $foodListingIds)
                ->where('status', 'claimed')
                ->with(['consumer', 'foodListing'])
                ->orderByDesc('claimed_at')
                ->paginate(10)
                ->withQueryString();
            $listEyebrow = 'Completed customer pickups';
            $listTitle = 'Claimed listings';
            $emptyMessage = 'There are no claimed listings yet.';
        } elseif ($currentList === 'expired') {
            $vendorRecords = FoodListing::withTrashed()
                ->where('vendor_outlet_id', $vendorOutlet->id)
                ->withCount('reservations')
                ->where('status', 'expired')
                ->orderByDesc('expiry_time')
                ->paginate(10)
                ->withQueryString();
            $listEyebrow = 'Past pickup deadlines';
            $listTitle = 'Expired listings';
            $emptyMessage = 'There are no expired listings yet.';
        } else {
            $vendorRecords = $vendorOutlet->foodListings()
                ->withCount('reservations')
                ->where('status', 'active')
                ->orderByDesc('created_at')
                ->paginate(10)
                ->withQueryString();
            $listEyebrow = 'Available for customers';
            $listTitle = 'Active listings';
            $emptyMessage = 'There are no active food listings right now.';
        }

        return view('vendor.dashboard', [
            'vendorOutlet' => $vendorOutlet,
            'vendorRecords' => $vendorRecords,
            'listingCount' => $listingCount,
            'totalReserved' => $totalReserved,
            'totalClaimed' => $totalClaimed,
            'currentList' => $currentList,
            'listEyebrow' => $listEyebrow,
            'listTitle' => $listTitle,
            'emptyMessage' => $emptyMessage,
        ]);
    }

    // opens the Add Surplus form in vendor/create-food-listing.blade.php for the logged-in vendor outlet
    // to create food listing
    public function createFoodListing()
    {
        $vendorOutlet = auth()->user()->vendorOutlet;

        return view('vendor.create-food-listing', [
            'vendorOutlet' => $vendorOutlet,
        ]);
    }

    // checks every Add Surplus form section, stores its image, saves all FoodListing records, then returns to the vendor dashboard
    // this receives the food_listings array from create-food-listing.blade.php and uses the FoodListing model
    public function storeFoodListing(Request $request)
    {
        // getMultipleFoodListingValidationRules() reuse function from bottom of this file
        $validated = $request->validate(
            $this->getMultipleFoodListingValidationRules(),
            [
                // custom error messages for the food listing form validation
                'food_listings.*.pickup_start_at.before' => 'The ready for pickup time must be before the pickup deadline',
                'food_listings.*.original_price.gte' => 'The original price must be equal to or higher than the discounted price',
            ]
        );

        // Check if the pickup deadline is before the outlet closing time
        $vendorOutlet = auth()->user()->vendorOutlet;

        if (!$vendorOutlet->opening_time || !$vendorOutlet->closing_time) {
            return back()->withInput()->with('error', 'Your outlet opening and closing times have not been set. Please ask an administrator to update your outlet details.');
        }

        // if pickup_start_at is before opening_time or expiry_time is after closing_time, return error message
        $pickupTimeErrors = [];

        foreach ($validated['food_listings'] as $listingIndex => $foodListingData) {
            $listingPickupTimeErrors = $this->foodListingService->getPickupTimeErrors(
                $vendorOutlet,
                $foodListingData['pickup_start_at'],
                $foodListingData['expiry_time']
            );

            foreach ($listingPickupTimeErrors as $fieldName => $errorMessage) {
                $pickupTimeErrors['food_listings.' . $listingIndex . '.' . $fieldName] = 'Listing ' . ($listingIndex + 1) . ': ' . $errorMessage;
            }
        }

        if (count($pickupTimeErrors) > 0) {
            return back()->withInput()->withErrors($pickupTimeErrors);
        }

        // transaction = ensures that either all listings are created successfully OR none are created if error occurs
        DB::transaction(function () use ($request, $validated, $vendorOutlet) {
            foreach ($validated['food_listings'] as $listingIndex => $foodListingData) {
                $imagePath = $request->file('food_listings.' . $listingIndex . '.image')->store('food-listings', 'public');

                unset($foodListingData['image']);
                $foodListingData['vendor_outlet_id'] = $vendorOutlet->id;
                $foodListingData['image_path'] = $imagePath;
                $foodListingData['status'] = 'active';


                // FOR SNAPSHOT ML FUNCTIONS
                $foodListing = FoodListing::create($foodListingData);

                // Copy & store the listing details into FoodListingPredictionSnapshot DB table
                FoodListingPredictionSnapshot::create([
                    'food_listing_id' => $foodListing->id,
                    'category' => $foodListing->category,
                    'initial_quantity' => $foodListing->quantity,
                    'original_price' => $foodListing->original_price,
                    'discounted_price' => $foodListing->discounted_price,
                    'pickup_start_at' => $foodListing->pickup_start_at,
                    'pickup_deadline_at' => $foodListing->expiry_time,
                    'eligible_for_training' => true,
                ]);
            }
        });

        return redirect()->route('vendor.dashboard')->with('success', 'Food listings added successfully.');
    }

    // opens the Edit Image form for one food listing after confirming that it belongs to the logged in vendor
    // this sends the selected FoodListing model to edit-food-listing-image.blade.php
    // The full Edit Listing form now replaces the earlier image-only page.
    // It sends the selected FoodListing model to vendor/edit-food-listing.blade.php.
    public function editFoodListing(FoodListing $foodListing)
    {
        $vendorOutlet = auth()->user()->vendorOutlet;

        $this->ensureFoodListingBelongsToVendor($foodListing, $vendorOutlet->id);

        return view('vendor.edit-food-listing', [
            'vendorOutlet' => $vendorOutlet,
            'foodListing' => $foodListing,
        ]);
    }

    // replace one listing image, deletes the old stored image, and updates image_path in the FoodListing model
    // this receives the new file from edit-food-listing-image.blade.php
    // Updates all details and the optional replacement image from vendor/edit-food-listing.blade.php.
    public function updateFoodListing(Request $request, FoodListing $foodListing)
    {
        $vendorOutlet = auth()->user()->vendorOutlet;

        $this->ensureFoodListingBelongsToVendor($foodListing, $vendorOutlet->id);

        $validated = $request->validate($this->getFoodListingValidationRules(false, false));

        if (!$vendorOutlet->opening_time || !$vendorOutlet->closing_time) {
            return back()->withInput()->with('error', 'Your outlet opening and closing times have not been set. Please ask an administrator to update your outlet details.');
        }

        $pickupTimeErrors = $this->foodListingService->getPickupTimeErrors($vendorOutlet, $validated['pickup_start_at'], $validated['expiry_time']);

        if (count($pickupTimeErrors) > 0) {
            return back()->withInput()->withErrors($pickupTimeErrors);
        }

        if ($request->hasFile('image')) {
            if ($foodListing->image_path) {
                Storage::disk('public')->delete($foodListing->image_path);
            }

            $validated['image_path'] = $request->file('image')->store('food-listings', 'public');
        }

        unset($validated['image']);

        // ML Snapshot features
        // when vendor make changes in listing, update snapshot (eligible_for_training DB column) becomes 0 for training 
        // We only return true (1) if original listing is not changed for ML training
        DB::transaction(function () use ($foodListing, $validated) {
            $lockedListing = FoodListing::whereKey($foodListing->id)->lockForUpdate()->firstOrFail();
            $lockedListing->update($validated);

            // this updates the eligible_for_training DB column to 0
            FoodListingPredictionSnapshot::where('food_listing_id', $lockedListing->id)
                ->update(['eligible_for_training' => false]);
        });

        return redirect()->route('vendor.dashboard')->with('success', 'Food listing updated successfully.');
    }

    // Soft-delete the vendor listing while keeping its stored image for reservation history
    // this is called by the Delete form in vendor/dashboard.blade.php
    public function destroyFoodListing(FoodListing $foodListing)
    {
        $vendorOutlet = auth()->user()->vendorOutlet;

        $this->ensureFoodListingBelongsToVendor($foodListing, $vendorOutlet->id);

        // vendor cannot delete listings if status = reserve & its pickup deadline still in future
        $listingDeleted = DB::transaction(function () use ($foodListing) {
            $lockedListing = FoodListing::whereKey($foodListing->id)->lockForUpdate()->firstOrFail();

            $hasUnclaimedReservations = $lockedListing->reservations()
                ->where('status', 'reserved')
                ->exists();

            if ($hasUnclaimedReservations && $lockedListing->expiry_time->isFuture()) {
                return false;
            }

            // destroy the listing and update eligible_for_training to 0
            FoodListingPredictionSnapshot::where('food_listing_id', $lockedListing->id)
                ->update(['eligible_for_training' => false]);

            $lockedListing->delete();

            return true;
        });

        if (!$listingDeleted) {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'This listing cannot be deleted while it has unclaimed reservations. Please wait until they are collected or the pickup deadline passes.');
        }

        return redirect()->route('vendor.dashboard')->with('success', 'Food listing deleted successfully.');
    }

    // opens the Verify Code form in vendor/verify-code.blade.php for the logged-in vendor outlet
    public function showVerifyCode()
    {
        $vendorOutlet = auth()->user()->vendorOutlet;

        return view('vendor.verify-code', [
            'vendorOutlet' => $vendorOutlet,
        ]);
    }

    // finds a reserved code for this vendor outlet, then changes that Reservation record to claimed
    // this receives the code from vendor/verify-code.blade.php and uses the Reservation and FoodListing models
    public function verifyCode(Request $request)
    {
        $validated = $request->validate([
            'verify_code' => ['required', 'string', 'max:50'],
        ]);

        $vendorOutlet = auth()->user()->vendorOutlet;

        $reservation = Reservation::where('verify_code', $validated['verify_code'])
            ->where('status', 'reserved')
            ->whereHas('foodListing', function ($query) use ($vendorOutlet) {
                $query->where('vendor_outlet_id', $vendorOutlet->id);
            })
            ->with(['consumer', 'foodListing'])
            ->first();

        if (!$reservation) {
            return back()->withInput()->with('error', 'This code is invalid, already claimed, or belongs to another outlet.');
        }

        $claimedCount = Reservation::whereKey($reservation->id)
            ->where('status', 'reserved')
            ->whereHas('foodListing', function ($query) use ($vendorOutlet) {
                $query->where('vendor_outlet_id', $vendorOutlet->id)
                    ->where('expiry_time', '>', now());
            })
            ->update([
                'status' => 'claimed',
                'claimed_at' => now(),
            ]);

        if (!$claimedCount) {
            return back()->withInput()->with('error', 'This pickup code has expired or has already been claimed.');
        }

        return redirect()->route('vendor.verify-code.create')
            ->with('success', 'Pickup claimed for ' . $reservation->consumer->name . ': ' . $reservation->foodListing->item_name . ' (quantity: ' . $reservation->quantity . ').');
    }

    
    // prevents Vendor A from editing or deleting Vendor B’s listing
    // checks that the selected FoodListing belongs to the current VendorOutlet before image editing or deletion
    private function ensureFoodListingBelongsToVendor(FoodListing $foodListing, $vendorOutletId)
    {
        if ($foodListing->vendor_outlet_id !== $vendorOutletId) {
            abort(403);
        }
    }

    // Shares the food listing form rules between the Add Surplus and Edit Listing actions.
    private function getFoodListingValidationRules($imageRequired, $pickupStartMustBeFuture)
    {
        $imageRules = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $pickupStartRules = ['required', 'date', 'before:expiry_time'];

        if ($imageRequired) {
            $imageRules[0] = 'required';
        }

        if ($pickupStartMustBeFuture) {
            $pickupStartRules[] = 'after:now';
        }

        return [
            'item_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1'],
            'discounted_price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['required', 'numeric', 'gte:discounted_price'],
            'pickup_start_at' => $pickupStartRules,   // for when when consumer can start pickup
            'expiry_time' => ['required', 'date', 'after:now'],                             // for when consumer must pickup by this time
            'food_expiry_at' => ['nullable', 'date', 'after_or_equal:expiry_time'],         // actual food expiry
            'image' => $imageRules,
        ];
    }

    // Reuses the normal listing rules for each section submitted by "Add More" form
    private function getMultipleFoodListingValidationRules()
    {
        $singleListingRules = $this->getFoodListingValidationRules(true, true);
        $multipleListingRules = [
            'food_listings' => ['required', 'array', 'min:1', 'max:10'],
        ];

        // validation for each each listing "Add More" into array
        foreach ($singleListingRules as $fieldName => $fieldRules) {
            if ($fieldName === 'original_price') {
                $fieldRules = ['required', 'numeric', 'gte:food_listings.*.discounted_price'];
            }

            if ($fieldName === 'pickup_start_at') {
                $fieldRules = ['required', 'date', 'before:food_listings.*.expiry_time', 'after:now'];
            }

            if ($fieldName === 'food_expiry_at') {
                $fieldRules = ['nullable', 'date', 'after_or_equal:food_listings.*.expiry_time'];
            }

            $multipleListingRules['food_listings.*.' . $fieldName] = $fieldRules;
        }

        return $multipleListingRules;
    }
}
