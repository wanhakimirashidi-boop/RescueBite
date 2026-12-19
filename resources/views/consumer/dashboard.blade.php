{{-- Consumer Dashboard (RETURN VIEW) --}}

{{-- Consumer Dashboard - Shared template with consumer.blade.php --}}

@extends('layouts.consumer')

@section('title', 'Browse Food | RescueBite')

@section('content') {{-- @yield in consumer.blade = leave blank space right there && dashboard.blade "@section('content')" paste it there --}}
    <section class="consumer-hero">
        <div class="container consumer-hero-content">
            <p class="eyebrow">Rescue a meal today</p>
            <h1>Good for you<br><span>Good for Earth</span></h1>
            <p>Browse discounted surplus food from nearby outlets before it goes to waste.</p>
        </div>
    </section>

    <section class="vendor-filter">
        <div class="container">
            <nav class="filter-list" aria-label="Filter food by vendor outlet">
                @if ($selectedVendorOutletId)
                    <a class="filter-button" href="{{ route('dashboard', ['search' => $searchTerm, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">All outlets</a>
                @else
                    <a class="filter-button filter-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">All outlets</a>
                @endif

                @foreach ($primaryVendorOutlets as $vendorOutlet)
                    @if ($selectedVendorOutletId == $vendorOutlet->id)
                        <a class="filter-button filter-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $vendorOutlet->id, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">{{ $vendorOutlet->outlet_name }}</a>
                    @else
                        <a class="filter-button" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $vendorOutlet->id, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">{{ $vendorOutlet->outlet_name }}</a>
                    @endif
                @endforeach

                @if ($additionalVendorOutlets->count() > 0)
                    @if ($selectedAdditionalVendorOutlet)
                        <details class="vendor-filter-more" open>
                    @else
                        <details class="vendor-filter-more">
                    @endif
                            <summary class="filter-button vendor-filter-more-button">More outlets</summary>
                            <div class="vendor-filter-more-panel">
                                @foreach ($additionalVendorOutlets as $vendorOutlet)
                                    @if ($selectedVendorOutletId == $vendorOutlet->id)
                                        <a class="filter-button filter-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $vendorOutlet->id, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">{{ $vendorOutlet->outlet_name }}</a>
                                    @else
                                        <a class="filter-button" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $vendorOutlet->id, 'category' => $selectedCategory, 'pickup' => $selectedPickupFilter]) }}">{{ $vendorOutlet->outlet_name }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                @endif
            </nav>
        </div>
    </section>

    <section class="consumer-listings" aria-labelledby="available-food-title">
        <div class="container">
            <div class="listing-toolbar">
                <div>
                    <p class="eyebrow">Available now</p>
                    <h2 id="available-food-title">Food near you</h2>
                </div>
                <form class="listing-search" method="GET" action="{{ route('dashboard') }}">
                    @if ($selectedVendorOutletId)
                        <input type="hidden" name="outlet" value="{{ $selectedVendorOutletId }}">
                    @endif
                    @if ($selectedCategory)
                        <input type="hidden" name="category" value="{{ $selectedCategory }}">
                    @endif
                    @if ($selectedPickupFilter)
                        <input type="hidden" name="pickup" value="{{ $selectedPickupFilter }}">
                    @endif
                    <label class="screen-reader-only" for="food-search">Search food or outlet</label>
                    <input id="food-search" type="search" name="search" value="{{ $searchTerm }}" placeholder="Search food or outlet">
                    <button type="submit">Search</button>
                </form>
            </div>

            <nav class="category-list" aria-label="Filter food by category">
                @if ($selectedPickupFilter === 'today')
                    <a class="category-button category-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'category' => $selectedCategory]) }}">Eat Today</a>
                @else
                    <a class="category-button" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'category' => $selectedCategory, 'pickup' => 'today']) }}">Eat Today</a>
                @endif

                @if ($selectedCategory)
                    <a class="category-button" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'pickup' => $selectedPickupFilter]) }}">All categories</a>
                @else
                    <a class="category-button category-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'pickup' => $selectedPickupFilter]) }}">All categories</a>
                @endif

                @foreach ($categories as $category)
                    @if ($selectedCategory === $category)
                        <a class="category-button category-button-active" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'category' => $category, 'pickup' => $selectedPickupFilter]) }}">{{ $category }}</a>
                    @else
                        <a class="category-button" href="{{ route('dashboard', ['search' => $searchTerm, 'outlet' => $selectedVendorOutletId, 'category' => $category, 'pickup' => $selectedPickupFilter]) }}">{{ $category }}</a>
                    @endif
                @endforeach
            </nav>

            @if (session('error'))
                <p class="consumer-error-message">{{ session('error') }}</p>
            @endif

            <div class="consumer-food-grid">
                @forelse ($foodListings as $foodListing)
                    <article class="consumer-food-card">
                        @if ($foodListing->image_path)
                            <img src="{{ asset('storage/' . $foodListing->image_path) }}" alt="{{ $foodListing->item_name }}">
                        @else
                            <div class="consumer-listing-image-placeholder">No image</div>
                        @endif
                        <div class="consumer-food-content">
                            <p class="food-vendor">{{ $foodListing->vendorOutlet->outlet_name }}</p>
                            <h3>{{ $foodListing->item_name }}</h3>
                            <p class="food-location">{{ $foodListing->vendorOutlet->outlet_location }}</p>
                            <div class="food-details">
                                <div class="food-pickup-window">
                                    <span class="food-detail-label">Pickup Between</span>
                                    @if ($foodListing->pickup_start_at)
                                        <span>{{ $foodListing->pickup_start_at->format('d M, g:i A') }} - {{ $foodListing->expiry_time->format('d M, g:i A') }}</span>
                                    @else
                                        <span>Pick up by {{ $foodListing->expiry_time->format('d M, g:i A') }}</span>
                                    @endif
                                </div>
                                <span class="food-quantity">{{ $foodListing->quantity }} left</span>
                            </div>
                            <div class="consumer-price"><strong>RM {{ $foodListing->discounted_price }}</strong><span>RM {{ $foodListing->original_price }}</span></div>
                            <a class="button consumer-reserve-button" href="{{ route('consumer.reservations.confirm', $foodListing) }}">Reserve</a>
                        </div>
                    </article>
                @empty
                    @if ($searchTerm !== '')
                        <p class="dashboard-note">No food listings match your search and selected filters.</p>
                    @else
                        <p class="dashboard-note">There are no active food listings right now. Please check again later.</p>
                    @endif
                @endforelse
            </div>

            @if ($foodListings->hasPages())
                <nav class="consumer-pagination" aria-label="Food listing pages">
                    @if ($foodListings->onFirstPage())
                        <span class="consumer-pagination-button consumer-pagination-disabled">Previous</span>
                    @else
                        <a class="consumer-pagination-button" href="{{ $foodListings->previousPageUrl() }}">Previous</a>
                    @endif

                    @for ($pageNumber = 1; $pageNumber <= $foodListings->lastPage(); $pageNumber++)
                        @if ($pageNumber === $foodListings->currentPage())
                            <span class="consumer-pagination-page consumer-pagination-current">{{ $pageNumber }}</span>
                        @else
                            <a class="consumer-pagination-page" href="{{ $foodListings->url($pageNumber) }}">{{ $pageNumber }}</a>
                        @endif
                    @endfor

                    @if ($foodListings->hasMorePages())
                        <a class="consumer-pagination-button" href="{{ $foodListings->nextPageUrl() }}">Next</a>
                    @else
                        <span class="consumer-pagination-button consumer-pagination-disabled">Next</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

@endsection
