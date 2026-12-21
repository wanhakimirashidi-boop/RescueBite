<?php

namespace App\Http\Controllers;

use App\Models\FoodListing;
use App\Models\Reservation;
use App\Models\VendorOutlet;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class ConsumerController extends Controller
{
    protected $reservationService;

    // shared ReservationService.php - for: confirmation page and reservation action
    public function __construct(ReservationService $reservationService)
    {
        $this->reservationService = $reservationService;
    }

    // shows active (instock & not expired) food listings from FoodListing and VendorOutlet in consumer/dashboard.blade
    public function dashboard()
    {
        // Reads the selected vendor outlet ID and category from the dashboard filter links.
        $selectedVendorOutletId = request('outlet');
        $selectedCategory = request('category');
        $selectedPickupFilter = request('pickup');
        $searchTerm = request('search', '');        // search bar

        // if search term not a string validation
        if (!is_string($searchTerm)) {
            $searchTerm = '';
        }

        $searchTerm = trim($searchTerm);

        if ($selectedPickupFilter !== 'today') {
            $selectedPickupFilter = null;
        }

        $foodListingQuery = $this->getAvailableFoodListingQuery()
            ->with('vendorOutlet');

        $this->filterFoodListingsByPickupDate($foodListingQuery, $selectedPickupFilter);
        $this->filterFoodListingsBySearch($foodListingQuery, $searchTerm);

        if ($selectedVendorOutletId) {
            $foodListingQuery->where('vendor_outlet_id', $selectedVendorOutletId);
        }

        if ($selectedCategory) {
            $foodListingQuery->where('category', $selectedCategory);
        }

        $foodListings = $foodListingQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(16)
            ->withQueryString();

        // Supplies the vendor buttons from the vendor_outlets table.
        $vendorOutlets = VendorOutlet::orderBy('outlet_name')->get();

        // take only 6 vendor outlets on consumer homepage header
        $primaryVendorOutlets = $vendorOutlets->take(6);
        $additionalVendorOutlets = $vendorOutlets->skip(6);
        $selectedAdditionalVendorOutlet = null;

        foreach ($additionalVendorOutlets as $additionalVendorOutlet) {
            if ($selectedVendorOutletId == $additionalVendorOutlet->id) {
                $selectedAdditionalVendorOutlet = $additionalVendorOutlet;
                break;
            }
        }

        // Supplies category buttons only from food that is currently available to reserve.
        $categoryQuery = $this->getAvailableFoodListingQuery();

        $this->filterFoodListingsByPickupDate($categoryQuery, $selectedPickupFilter);
        $this->filterFoodListingsBySearch($categoryQuery, $searchTerm);

        if ($selectedVendorOutletId) {
            $categoryQuery->where('vendor_outlet_id', $selectedVendorOutletId);
        }

        $categories = $categoryQuery
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('consumer.dashboard', [
            'foodListings' => $foodListings,
            'primaryVendorOutlets' => $primaryVendorOutlets,
            'additionalVendorOutlets' => $additionalVendorOutlets,
            'selectedAdditionalVendorOutlet' => $selectedAdditionalVendorOutlet,
            'categories' => $categories,
            'selectedVendorOutletId' => $selectedVendorOutletId,
            'selectedCategory' => $selectedCategory,
            'selectedPickupFilter' => $selectedPickupFilter,
            'searchTerm' => $searchTerm,
        ]);  // dashboard.blade
    }

    // Opens the confirmation page when clicked "Reserve" btn
    public function showReservationConfirmation(FoodListing $foodListing)
    {
        if (!$this->reservationService->isFoodListingAvailable($foodListing)) {
            return redirect()->route('dashboard')->with('error', 'This food listing is no longer available.');
        }

        $foodListing->load('vendorOutlet');

        return view('consumer.confirm-reservation', [
            'foodListing' => $foodListing,
        ]);
    }

    // Create a Reservation only after confirmation, then sends the consumer to My Rescues page
    // This receives the confirmed listing from consumer/confirm-reservation.blade.php
    public function storeReservation(Request $request, FoodListing $foodListing)
    {
        if (!$this->reservationService->isFoodListingAvailable($foodListing)) {
            return redirect()->route('dashboard')->with('error', 'This food listing is no longer available.');
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $reservation = $this->reservationService->createReservation(auth()->id(), $foodListing, (int) $validated['quantity']);

        if (!$reservation) {
            return redirect()->route('consumer.reservations.confirm', $foodListing)->withErrors(['quantity' => 'The selected quantity is no longer available. Please choose again.'])->withInput();
        }

        return redirect()->route('consumer.rescues')->with('success', 'Food reserved successfully. Your pickup code is ' . $reservation->verify_code . '.');
    }

    // Cancels current consumer's reservation from Active Rescues page
    public function cancelReservation(Reservation $reservation)
    {
        if ($reservation->consumer_id !== auth()->id()) {
            abort(403);
        }

        if (!$this->reservationService->cancelReservation(auth()->id(), $reservation)) {
            return redirect()->route('consumer.rescues')->with('error', 'This reservation can no longer be cancelled.');
        }

        return redirect()->route('consumer.rescues')->with('success', 'Your reservation was cancelled.');
    }

    // My Rescues page - Active Rescues for consumers
    public function rescues()
    {
        // request('search') reads search input from URL - e.g. /consumer/rescues-history?search=roti
        $searchTerm = request('search');

        // getConsumerReservations() is a private function below (line 93)
        $reservations = $this->getConsumerReservations('reserved', $searchTerm, 'created_at');

        // Gets expired reservations for only three days after their food listing expiry time
        $recentExpiredReservations = $this->getRecentExpiredReservations($searchTerm);

        // rescues.blade
        return view('consumer.rescues', [
            'reservations' => $reservations,
            'recentExpiredReservations' => $recentExpiredReservations,
            'searchTerm' => $searchTerm,
        ]);
    }

    // My Rescues History page - Past Rescues for consumers
    public function rescueHistory()
    {
        // request('search') reads search input from URL - e.g. /consumer/rescues-history?search=roti
        $searchTerm = request('search');    // refer to rescues-list-navigation.blade search form input name="search"

        // 'claimed' only get claimed reservations || $searchTerm allow search items || 'claimed_at' to get the newest
        $reservations = $this->getConsumerReservationQuery(['claimed', 'cancelled'], $searchTerm)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('consumer.rescues-history', [
            'reservations' => $reservations,
            'searchTerm' => $searchTerm,
        ]); // rescues-history.blade
    }

    // Gets one consumer's reservations, optionally searches the food item or outlet & shows 10 records per page
    // This is shared by rescues.blade.blade and rescues-history.blade
    private function getConsumerReservations($reservationStatus, $searchTerm, $sortColumn)
    {
        $reservationQuery = $this->getConsumerReservationQuery($reservationStatus, $searchTerm);

        return $reservationQuery->orderByDesc($sortColumn)
            ->paginate(10)
            ->withQueryString();
    }

    // Gets expired reservations whose food listing expiry time was within the past three days
    // This sends records to the Recent Expiries section in consumer/rescues.blade.php
    private function getRecentExpiredReservations($searchTerm)
    {
        $threeDaysAgo = now()->subDays(3);
        $currentTime = now();

        return $this->getConsumerReservationQuery('expired', $searchTerm)
            ->whereHas('foodListing', function ($foodListingQuery) use ($threeDaysAgo, $currentTime) {
                $foodListingQuery->where('expiry_time', '>=', $threeDaysAgo)
                    ->where('expiry_time', '<=', $currentTime);
            })
            ->orderByDesc('updated_at')
            ->get();
    }

    // Builds the shared Reservation query for active, claimed, and expired consumer records
    // Both rescue list methods use this so their search rules stay the same
    private function getConsumerReservationQuery($reservationStatus, $searchTerm)
    {
        $reservationQuery = Reservation::with(['foodListing.vendorOutlet'])
            ->where('consumer_id', auth()->id());

        if (is_array($reservationStatus)) {
            $reservationQuery->whereIn('status', $reservationStatus);
        } else {
            $reservationQuery->where('status', $reservationStatus);
        }

        if ($searchTerm) {
            $reservationQuery->whereHas('foodListing', function ($foodListingQuery) use ($searchTerm) {
                $foodListingQuery->where('item_name', 'like', '%' . $searchTerm . '%')
                    ->orWhereHas('vendorOutlet', function ($vendorOutletQuery) use ($searchTerm) {
                        $vendorOutletQuery->where('outlet_name', 'like', '%' . $searchTerm . '%');
                    });
            });
        }

        return $reservationQuery;
    }

    // Builds the shared query for food that is active, has quantity, and has not passed its expiry time
    // This is used by the dashboard food grid and the category filter buttons
    private function getAvailableFoodListingQuery()
    {
        return FoodListing::where('status', 'active')
            ->where('quantity', '>', 0)
            ->where('expiry_time', '>', now());
    }

    // Applies the dashboard pickup date filter to both the listing and category queries.
    private function filterFoodListingsByPickupDate($foodListingQuery, $selectedPickupFilter)
    {
        if ($selectedPickupFilter === 'today') {
            $foodListingQuery->whereDate('pickup_start_at', today());
        }
    }

    // Search Bar (surpluses & vendor name)
    private function filterFoodListingsBySearch($foodListingQuery, $searchTerm)
    {
        if ($searchTerm !== '') {
            $foodListingQuery->where(function ($searchQuery) use ($searchTerm) {
                $searchQuery->where('item_name', 'like', '%' . $searchTerm . '%')
                    ->orWhereHas('vendorOutlet', function ($vendorOutletQuery) use ($searchTerm) {
                        $vendorOutletQuery->where('outlet_name', 'like', '%' . $searchTerm . '%');
                    });
            });
        }
    }
}
