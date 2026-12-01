@extends('layouts.consumer')

@section('title', 'Confirm Reservation | RescueBite')

@section('content')

{{-- CONFIRMATION PAGE when reserve food --}}
    <section class="rescues-banner">
        <div class="container">
            <p class="eyebrow">One more step</p>
            <h1>Confirm your reservation</h1>
            <p>Review the food and pickup details before reserving.</p>
        </div>
    </section>

    <section class="reservation-confirmation-content">
        <div class="container">
            <article class="reservation-confirmation-card">

                {{-- display food image --}}
                @if ($foodListing->image_path)
                    <img src="{{ asset('storage/' . $foodListing->image_path) }}" alt="{{ $foodListing->item_name }}">
                @else
                    <div class="consumer-listing-image-placeholder">No image</div>
                @endif

                <div class="reservation-confirmation-details">
                    <p class="food-vendor">{{ $foodListing->vendorOutlet->outlet_name }}</p>
                    <h2>{{ $foodListing->item_name }}</h2>
                    <p class="food-location">{{ $foodListing->vendorOutlet->outlet_location }}</p>
                    @if ($foodListing->pickup_start_at)
                        <p class="reservation-confirmation-pickup">Ready for pickup from {{ $foodListing->pickup_start_at->format('l, d F Y, g:i A') }}</p> {{-- solution for consumer pickup before store closes--}}
                    @endif
                    <p class="reservation-confirmation-pickup">Pick up by {{ $foodListing->expiry_time->format('l, d F Y, g:i A') }}</p>    {{-- l: day of the week (tuesday), d: Day of month (13), F: Full month name (December), [g: 12 hour format (1-12), :i : minutes (00-59), A: uppercase (PM)]--}}
                    @if ($foodListing->food_expiry_at)
                        <p class="reservation-confirmation-pickup">Food expiry: {{ $foodListing->food_expiry_at->format('l, d F Y, g:i A') }}</p>
                    @endif
                    <p class="reservation-confirmation-quantity">{{ $foodListing->quantity }} available</p>
                    <p class="reservation-confirmation-price">Price: RM {{ $foodListing->discounted_price }}</p>

                    <div class="reservation-confirmation-actions">
                        <a class="consumer-back-button" href="{{ route('dashboard') }}">&larr; Go Back</a>  {{-- &larr = left-pointing arrow --}}
                        <form method="POST" action="{{ route('consumer.reservations.store', $foodListing) }}">
                            @csrf
                            <button class="button consumer-confirm-button" type="submit">Confirm Reservation</button>
                        </form>
                    </div>
                </div>
            </article>
        </div>
    </section>
@endsection
