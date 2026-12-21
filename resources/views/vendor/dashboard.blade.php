{{-- Vendor Dashboard (RETURN VIEW) --}}

{{-- Shared template with vendor.blade.php --}}

@extends('layouts.vendor')

@section('title', 'Inventory | RescueBite Vendor Panel')

@section('content')
    <section class="vendor-hero">
        <div class="container">
            <p class="eyebrow">Vendor workspace</p>
            <h1>Vendor <span>Panel</span></h1>
            <p>Manage today&apos;s surplus food and prepare orders for collection.</p>
            @if ($vendorOutlet->opening_time && $vendorOutlet->closing_time)
                <p class="vendor-outlet-closing-time">Outlet hours: {{ $vendorOutlet->formatOutletTime($vendorOutlet->opening_time, 'g:i A') }} to {{ $vendorOutlet->formatOutletTime($vendorOutlet->closing_time, 'g:i A') }}</p>
            @endif
            {{-- &apos; is apostraphe (') --}}
        </div>
    </section>

    <section class="vendor-content" aria-labelledby="inventory-title">
        <div class="container">
            <div class="vendor-statistics">
                <article class="vendor-statistic">
                    <span>My listings</span>
                    <strong>{{ $listingCount }}</strong>
                    {{-- $listingCount & $totalClaimed below variables refer to VendorController.php --}}
                </article>
                <article class="vendor-statistic">
                    <span>Total reserved</span>
                    <strong>{{ $totalReserved }}</strong>
                </article>
                <article class="vendor-statistic">
                    <span>Claimed</span>
                    <strong>{{ $totalClaimed }}</strong>
                </article>
            </div>

            <nav class="vendor-tabs" aria-label="Vendor panel sections">
                <button class="vendor-tab vendor-tab-active" type="button">Inventory</button>
                <a class="vendor-tab" href="{{ route('vendor.food-listings.create') }}">Add Surplus</a>
                <a class="vendor-tab" href="{{ route('vendor.verify-code.create') }}">Verify Code</a>
            </nav>

            <div class="vendor-list-heading">
                <div>
                    <p class="eyebrow">{{ $listEyebrow }}</p>
                    <h2 id="inventory-title">{{ $listTitle }}</h2>
                </div>
                <a class="vendor-add-button" href="{{ route('vendor.food-listings.create') }}">Add surplus</a>
            </div>

            {{-- For Vendor Inventory Category --}}
            <nav class="vendor-list-tabs" aria-label="Vendor food listing categories">
                @if ($currentList === 'active')
                    <a class="vendor-list-tab vendor-list-tab-active" href="{{ route('vendor.dashboard', ['list' => 'active']) }}">Active</a>
                @else
                    <a class="vendor-list-tab" href="{{ route('vendor.dashboard', ['list' => 'active']) }}">Active</a>
                @endif

                @if ($currentList === 'reserved')
                    <a class="vendor-list-tab vendor-list-tab-active" href="{{ route('vendor.dashboard', ['list' => 'reserved']) }}">Reserved</a>
                @else
                    <a class="vendor-list-tab" href="{{ route('vendor.dashboard', ['list' => 'reserved']) }}">Reserved</a>
                @endif

                @if ($currentList === 'claimed')
                    <a class="vendor-list-tab vendor-list-tab-active" href="{{ route('vendor.dashboard', ['list' => 'claimed']) }}">Claimed</a>
                @else
                    <a class="vendor-list-tab" href="{{ route('vendor.dashboard', ['list' => 'claimed']) }}">Claimed</a>
                @endif

                @if ($currentList === 'expired')
                    <a class="vendor-list-tab vendor-list-tab-active" href="{{ route('vendor.dashboard', ['list' => 'expired']) }}">Expired</a>
                @else
                    <a class="vendor-list-tab" href="{{ route('vendor.dashboard', ['list' => 'expired']) }}">Expired</a>
                @endif
            </nav>

            @if (session('success'))
                <p class="vendor-success-message">{{ session('success') }}</p>
            @endif

            {{-- error message for soft delete --}}
            @if (session('error'))
                <p class="vendor-error-message">{{ session('error') }}</p>
            @endif


            {{-- Vendor Inventory Category only for reserved and claimed listings for addition info --}}
            <div class="vendor-inventory-list">
                @if ($currentList === 'reserved' || $currentList === 'claimed')
                    @forelse ($vendorRecords as $reservation)
                        <article class="vendor-listing-card">
                            @if ($reservation->foodListing->image_path)
                                <a class="vendor-listing-image-link" href="#reservation-food-image-{{ $reservation->id }}">
                                    <img src="{{ asset('storage/' . $reservation->foodListing->image_path) }}" alt="{{ $reservation->foodListing->item_name }}">
                                </a>
                                <div class="food-image-modal" id="reservation-food-image-{{ $reservation->id }}">
                                    <a class="food-image-modal-close" href="#">Close</a>
                                    <img src="{{ asset('storage/' . $reservation->foodListing->image_path) }}" alt="{{ $reservation->foodListing->item_name }}">
                                </div>
                            @else
                                <div class="vendor-listing-image-placeholder">No image</div>
                            @endif
                            <div class="vendor-listing-details">
                                <div class="vendor-listing-title">
                                    <div>
                                        <h3>{{ $reservation->foodListing->item_name }}</h3>
                                        @if ($reservation->consumer)
                                            <p>Customer: {{ $reservation->consumer->name }}</p>
                                        @else
                                            <p>Customer account is unavailable</p>
                                        @endif
                                    </div>
                                    @if ($currentList === 'reserved')
                                        <span class="vendor-status vendor-status-live">Reserved</span>
                                    @else
                                        <span class="vendor-status vendor-status-claimed">Claimed</span>
                                    @endif
                                </div>
                                <div class="vendor-listing-information">
                                    <span>Quantity: {{ $reservation->quantity }}</span>
                                    <span>Pickup code: {{ $reservation->verify_code }}</span>
                                    <span>Reserved on: {{ $reservation->created_at->format('d M Y, g:i A') }}</span>
                                    @if ($currentList === 'claimed')
                                        @if ($reservation->claimed_at)
                                            <span>Claimed on: {{ $reservation->claimed_at->format('d M Y, g:i A') }}</span>
                                        @else
                                            <span>Claimed time was not recorded</span>
                                        @endif
                                    @else
                                        <span>Pickup deadline: {{ $reservation->foodListing->expiry_time->format('d M Y, g:i A') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="vendor-listing-price">
                                <strong>RM {{ $reservation->foodListing->discounted_price }}</strong>
                                <span>RM {{ $reservation->foodListing->original_price }}</span>
                            </div>
                        </article>
                    @empty
                        <p class="vendor-note">{{ $emptyMessage }}</p>
                    @endforelse
                @else
                    @forelse ($vendorRecords as $foodListing)
                        <article class="vendor-listing-card">
                            @if ($foodListing->image_path)
                                <a class="vendor-listing-image-link" href="#food-image-{{ $foodListing->id }}">
                                    <img src="{{ asset('storage/' . $foodListing->image_path) }}" alt="{{ $foodListing->item_name }}">
                                </a>
                                <div class="food-image-modal" id="food-image-{{ $foodListing->id }}">
                                    <a class="food-image-modal-close" href="#">Close</a>
                                    <img src="{{ asset('storage/' . $foodListing->image_path) }}" alt="{{ $foodListing->item_name }}">
                                </div>
                            @else
                                <div class="vendor-listing-image-placeholder">No image</div>
                            @endif
                            <div class="vendor-listing-details">
                                <div class="vendor-listing-title">
                                    <div>
                                        <h3>{{ $foodListing->item_name }}</h3>
                                        <p>{{ $vendorOutlet->outlet_name }}, {{ $vendorOutlet->outlet_location }}</p>
                                    </div>
                                    @if ($foodListing->status === 'active')
                                        <span class="vendor-status vendor-status-live">Live</span>
                                    @else
                                        <span class="vendor-status vendor-status-expired">Expired</span>
                                    @endif
                                </div>
                                <div class="vendor-listing-information">
                                    <span>Quantity: {{ $foodListing->quantity }}</span>
                                    <span>Reservations: {{ $foodListing->reservations_count }}</span>
                                    @if ($foodListing->pickup_start_at)
                                        <span>Ready from: {{ $foodListing->pickup_start_at->format('d M Y, g:i A') }}</span>
                                    @endif
                                    <span>Pickup deadline: {{ $foodListing->expiry_time->format('d M Y, g:i A') }}</span>
                                    @if ($foodListing->food_expiry_at)
                                        <span>Food expiry: {{ $foodListing->food_expiry_at->format('d M Y, g:i A') }}</span>
                                    @endif
                                </div>
                                <div class="vendor-listing-actions">
                                    <a class="vendor-edit-listing-button" href="{{ route('vendor.food-listings.edit', $foodListing) }}">Edit listing</a>
                                    <form method="POST" action="{{ route('vendor.food-listings.destroy', $foodListing) }}" onsubmit="return confirm('Delete this food listing?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="vendor-delete-button" type="submit">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <div class="vendor-listing-price">
                                <strong>RM {{ $foodListing->discounted_price }}</strong>
                                <span>RM {{ $foodListing->original_price }}</span>
                            </div>
                        </article>
                    @empty
                        <p class="vendor-note">{{ $emptyMessage }}</p>
                    @endforelse
                @endif
            </div>

            {{-- Pagination --}}
            @if ($vendorRecords->hasPages())
                <nav class="vendor-pagination" aria-label="Vendor inventory pages">
                    @if ($vendorRecords->onFirstPage())
                        <span class="vendor-pagination-button vendor-pagination-disabled">Previous</span>
                    @else
                        <a class="vendor-pagination-button" href="{{ $vendorRecords->previousPageUrl() }}">Previous</a>
                    @endif

                    @for ($pageNumber = 1; $pageNumber <= $vendorRecords->lastPage(); $pageNumber++)
                        @if ($pageNumber === $vendorRecords->currentPage())
                            <span class="vendor-pagination-page vendor-pagination-current">{{ $pageNumber }}</span>
                        @else
                            <a class="vendor-pagination-page" href="{{ $vendorRecords->url($pageNumber) }}">{{ $pageNumber }}</a>
                        @endif
                    @endfor

                    @if ($vendorRecords->hasMorePages())
                        <a class="vendor-pagination-button" href="{{ $vendorRecords->nextPageUrl() }}">Next</a>
                    @else
                        <span class="vendor-pagination-button vendor-pagination-disabled">Next</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>
@endsection
