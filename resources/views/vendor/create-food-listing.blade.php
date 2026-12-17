{{-- Create Food Listing page --}}

@extends('layouts.vendor')

@section('title', 'Add Surplus | RescueBite Vendor Panel')

@section('content')
    <section class="vendor-hero">
        <div class="container">
            <p class="eyebrow">Vendor workspace</p>
            <h1>Add <span>Surplus</span></h1>
            <p>List food that is available for rescue before your outlet closes.</p>
        </div>
    </section>

    <section class="vendor-content">
        <div class="container">
            <div class="vendor-form-heading">
                <div>
                    <p class="eyebrow">New food listing</p>
                    <h2>Food details</h2>
                    @if ($vendorOutlet->opening_time && $vendorOutlet->closing_time)
                        <p class="vendor-outlet-closing-time">Outlet hours: {{ $vendorOutlet->formatOutletTime($vendorOutlet->opening_time, 'g:i A') }} to {{ $vendorOutlet->formatOutletTime($vendorOutlet->closing_time, 'g:i A') }}</p>
                    @endif
                </div>
                <a class="vendor-back-link" href="{{ route('vendor.dashboard') }}">Back to inventory</a>
            </div>

            @if (session('error'))
                <p class="vendor-error-message">{{ session('error') }}</p>
            @endif

            {{-- when "Add Surplus" button clicked, send form to POST vendor/surplus (web.php) --}}
            <form class="vendor-form" method="POST" action="{{ route('vendor.food-listings.store') }}" enctype="multipart/form-data">
                @csrf

                {{-- for each "add more" listing --}}
                <div id="food-listing-forms">
                    @forelse (old('food_listings', [[]]) as $listingIndex => $foodListing)
                        <section class="vendor-listing-form-card" data-listing-index="{{ $listingIndex }}">
                            <div class="vendor-listing-form-card-header">
                                <h3>Food listing {{ $listingIndex + 1 }}</h3>
                                @if ($listingIndex > 0)
                                    <button class="vendor-remove-listing-button" type="button">Remove</button>
                                @endif
                            </div>

                            <div class="vendor-form-grid">
                                <div class="vendor-field">
                                    <label for="item_name_{{ $listingIndex }}">Item name</label>
                                    <input id="item_name_{{ $listingIndex }}" type="text" name="food_listings[{{ $listingIndex }}][item_name]" value="{{ old('food_listings.' . $listingIndex . '.item_name') }}" required>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.item_name'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.item_name') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="category_{{ $listingIndex }}">Category</label>
                                    <select id="category_{{ $listingIndex }}" name="food_listings[{{ $listingIndex }}][category]" required>
                                        <option value="">Select category</option>
                                        <option value="Food" @if (old('food_listings.' . $listingIndex . '.category') === 'Food') selected @endif>Food</option>
                                        <option value="Pastries" @if (old('food_listings.' . $listingIndex . '.category') === 'Pastries') selected @endif>Pastries</option>
                                        <option value="Snacks" @if (old('food_listings.' . $listingIndex . '.category') === 'Snacks') selected @endif>Snacks</option>
                                        <option value="Drinks" @if (old('food_listings.' . $listingIndex . '.category') === 'Drinks') selected @endif>Drinks</option>
                                    </select>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.category'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.category') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="quantity_{{ $listingIndex }}">Quantity</label>
                                    <input id="quantity_{{ $listingIndex }}" type="number" name="food_listings[{{ $listingIndex }}][quantity]" min="1" value="{{ old('food_listings.' . $listingIndex . '.quantity') }}" required>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.quantity'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.quantity') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="pickup_start_at_{{ $listingIndex }}">Ready for pickup from</label>
                                    <input id="pickup_start_at_{{ $listingIndex }}" type="datetime-local" name="food_listings[{{ $listingIndex }}][pickup_start_at]" value="{{ old('food_listings.' . $listingIndex . '.pickup_start_at') }}" required>
                                    <p class="vendor-field-help">Set when this food is ready for a consumer to collect</p>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.pickup_start_at'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.pickup_start_at') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="original_price_{{ $listingIndex }}">Original price (RM)</label>
                                    <input id="original_price_{{ $listingIndex }}" type="number" name="food_listings[{{ $listingIndex }}][original_price]" min="0" step="0.01" value="{{ old('food_listings.' . $listingIndex . '.original_price') }}" required>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.original_price'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.original_price') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="expiry_time_{{ $listingIndex }}">Pickup deadline</label>
                                    <input id="expiry_time_{{ $listingIndex }}" type="datetime-local" name="food_listings[{{ $listingIndex }}][expiry_time]" value="{{ old('food_listings.' . $listingIndex . '.expiry_time') }}" required>
                                    <p class="vendor-field-help">Set the last date and time a consumer may collect this food</p>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.expiry_time'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.expiry_time') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="discounted_price_{{ $listingIndex }}">Discounted price (RM)</label>
                                    <input id="discounted_price_{{ $listingIndex }}" type="number" name="food_listings[{{ $listingIndex }}][discounted_price]" min="0" step="0.01" value="{{ old('food_listings.' . $listingIndex . '.discounted_price') }}" required>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.discounted_price'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.discounted_price') }}</p>
                                    @endif
                                </div>

                                <div class="vendor-field">
                                    <label for="food_expiry_at_{{ $listingIndex }}">Food expiry date and time (optional)</label>
                                    <input id="food_expiry_at_{{ $listingIndex }}" type="datetime-local" name="food_listings[{{ $listingIndex }}][food_expiry_at]" value="{{ old('food_listings.' . $listingIndex . '.food_expiry_at') }}">
                                    <p class="vendor-field-help">Set the actual food expiry. It must be after the pickup deadline</p>
                                    @if ($errors->has('food_listings.' . $listingIndex . '.food_expiry_at'))
                                        <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.food_expiry_at') }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="vendor-field vendor-image-field">
                                <label for="image_{{ $listingIndex }}">Food image</label>
                                <input class="vendor-image-input" id="image_{{ $listingIndex }}" type="file" name="food_listings[{{ $listingIndex }}][image]" accept="image/jpeg,image/png,image/webp" required>
                                @if ($errors->has('food_listings.' . $listingIndex . '.image'))
                                    <p class="vendor-field-error">{{ $errors->first('food_listings.' . $listingIndex . '.image') }}</p>
                                @endif
                                <img class="vendor-image-preview" src="" alt="Selected food image preview" hidden>
                            </div>
                        </section>
                    @empty
                    @endforelse
                </div>

                {{-- Hidden template for new food listings (REFER image-preview-script.blade for JavaScript) --}}
                <template id="food-listing-template">   {{-- template = client side when refresh/load (not server side) --}}
                    <section class="vendor-listing-form-card" data-listing-index="LISTING_INDEX">
                        <div class="vendor-listing-form-card-header">
                            <h3>Food listing LISTING_NUMBER</h3>
                            <button class="vendor-remove-listing-button" type="button">Remove</button>
                        </div>
                        <div class="vendor-form-grid">
                            <div class="vendor-field"><label for="item_name_LISTING_INDEX">Item name</label>
                                <input id="item_name_LISTING_INDEX" type="text" name="food_listings[LISTING_INDEX][item_name]" required>
                            </div>
                            <div class="vendor-field"><label for="category_LISTING_INDEX">Category</label>
                                <select id="category_LISTING_INDEX" name="food_listings[LISTING_INDEX][category]" required>
                                    <option value="">Select category</option>
                                    <option value="Food">Food</option>
                                    <option value="Pastries">Pastries</option>
                                    <option value="Snacks">Snacks</option>
                                    <option value="Drinks">Drinks</option>
                                </select>
                            </div>
                            
                            {{-- for each vendor "Add Another" button --}}
                            <div class="vendor-field"><label for="quantity_LISTING_INDEX">Quantity</label>
                                <input id="quantity_LISTING_INDEX" type="number" name="food_listings[LISTING_INDEX][quantity]" min="1" required>
                            </div>
                            <div class="vendor-field"><label for="pickup_start_at_LISTING_INDEX">Ready for pickup from</label>
                                <input id="pickup_start_at_LISTING_INDEX" type="datetime-local" name="food_listings[LISTING_INDEX][pickup_start_at]" required>
                                <p class="vendor-field-help">Set when this food is ready for a consumer to collect</p>
                            </div>
                            <div class="vendor-field"><label for="original_price_LISTING_INDEX">Original price (RM)</label>
                                <input id="original_price_LISTING_INDEX" type="number" name="food_listings[LISTING_INDEX][original_price]" min="0" step="0.01" required>
                            </div>
                            <div class="vendor-field"><label for="expiry_time_LISTING_INDEX">Pickup deadline</label>
                                <input id="expiry_time_LISTING_INDEX" type="datetime-local" name="food_listings[LISTING_INDEX][expiry_time]" required>
                                <p class="vendor-field-help">Set the last date and time a consumer may collect this food</p>
                            </div>
                            <div class="vendor-field"><label for="discounted_price_LISTING_INDEX">Discounted price (RM)</label>
                                <input id="discounted_price_LISTING_INDEX" type="number" name="food_listings[LISTING_INDEX][discounted_price]" min="0" step="0.01" required>
                            </div>
                            <div class="vendor-field"><label for="food_expiry_at_LISTING_INDEX">Food expiry date and time (optional)</label>
                                <input id="food_expiry_at_LISTING_INDEX" type="datetime-local" name="food_listings[LISTING_INDEX][food_expiry_at]">
                                <p class="vendor-field-help">Set the actual food expiry. It must be after the pickup deadline</p>
                            </div>
                        </div>
                        <div class="vendor-field vendor-image-field"><label for="image_LISTING_INDEX">Food image</label>
                            <input class="vendor-image-input" id="image_LISTING_INDEX" type="file" name="food_listings[LISTING_INDEX][image]" accept="image/jpeg,image/png,image/webp" required>
                            <img class="vendor-image-preview" src="" alt="Selected food image preview" hidden>
                        </div>
                    </section>
                </template>

                <div class="vendor-form-actions">
                    <button class="vendor-add-more-button" id="add-more-listings" type="button">Add more</button>
                    <button class="vendor-submit-button" type="submit">Add food listings</button>
                </div>
            </form>

            @include('vendor.partials.image-preview-script')
        </div>
    </section>
@endsection
