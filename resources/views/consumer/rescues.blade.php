{{-- Consumer Active Rescues (RETURN VIEW) --}}

{{-- Active Rescues page--}}

@extends('layouts.consumer')

@section('title', 'Active Rescues | RescueBite')

@section('content')
    <section class="rescues-banner">
        <div class="container">
            <p class="eyebrow">Your saved meals</p>
            <h1>My Rescues</h1>
            <p>Keep your pickup code ready when you arrive at the outlet.</p>
        </div>
    </section>

    <section class="rescues-content" aria-labelledby="active-rescues-title">
        <div class="container">

            {{-- Navigation tabs for switching between active rescues and rescue history --}}
            @include('consumer.partials.rescue-list-navigation', ['currentList' => 'active'])
            {{-- temp variable $currentList = 'active' for rescue-list-navigation to decide which UI to display rescues.blade or rescue-history.blade --}}

            @if (session('success'))
                <p class="consumer-success-message">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="consumer-error-message">{{ session('error') }}</p>
            @endif

            <div class="rescue-list">
                @forelse ($reservations as $reservation)
                    <article class="rescue-card">

                        {{-- Display food image --}}
                        @if ($reservation->foodListing->image_path)
                            <img src="{{ asset('storage/' . $reservation->foodListing->image_path) }}" alt="{{ $reservation->foodListing->item_name }}">
                        @else
                            <div class="rescue-listing-image-placeholder">No image</div>
                        @endif
                        {{-- foodListing is from Reservation.php --}}

                        {{-- Display food details --}}
                        <div class="rescue-card-details">
                            
                            {{-- to read: starting from "$reservation", find its food listing, then find that food listing's vendor outlet--}}
                            <p class="food-vendor">{{ $reservation->foodListing->vendorOutlet->outlet_name }}</p>
                            <p>Quantity: {{ $reservation->quantity }}</p> {{-- refer to database --}}
                            <h3>{{ $reservation->foodListing->item_name }}</h3> {{-- Food Item Name --}}
                            <p class="food-location">{{ $reservation->foodListing->vendorOutlet->outlet_location }}</p> {{-- Vendor Outlet Location --}}
                            @if ($reservation->foodListing->pickup_start_at)
                                <p class="rescue-pickup-time">Ready from {{ $reservation->foodListing->pickup_start_at->format('l, d F Y, g:i A') }}</p>
                            @endif
                            <p class="rescue-pickup-time">Pick up by {{ $reservation->foodListing->expiry_time->format('l, d F Y, g:i A') }}</p> {{-- Food Expiry Time --}}
                                {{-- l: day of the week (tuesday), d: Day of month (13), F: Full month name (December), [g: 12 hour format (1-12), :i : minutes (00-59), A: uppercase (PM)]--}}
                        </div>
                        <div class="rescue-code-box">
                            <span class="rescue-status rescue-status-active">Reserved</span>
                            <p>Show this pickup code</p>
                            <strong>{{ $reservation->verify_code }}</strong>
                            <button class="rescue-qr-button" type="button" data-pickup-code="{{ $reservation->verify_code }}">Show QR Code</button>

                            {{-- Cancel Reservation button: if the expiry time is in the future, else hide button --}}
                            @if ($reservation->foodListing->expiry_time->isFuture())
                                <form method="POST" action="{{ route('consumer.reservations.cancel', $reservation) }}" onsubmit="return confirm('Cancel this reservation? The portion may become available to other consumers.');">
                                    @csrf                                                                                          {{-- confirm() will open window popup --}}
                                    @method('PATCH')
                                    <button class="rescue-cancel-button" type="submit">Cancel Reservation</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="dashboard-note">You do not have any active rescues yet.</p>
                @endforelse
            </div>

            @include('consumer.partials.rescue-pagination')

            @if ($recentExpiredReservations->count() > 0)
                <div class="rescue-section-heading rescue-expiry-heading">
                    <div>
                        <p class="eyebrow">Missed Pickup Expiries</p>
                        <h2>Recent Expiries</h2>
                    </div>
                    <span class="rescue-count rescue-expiry-count">Last 3 days</span>
                </div>

                <div class="rescue-list">
                    @foreach ($recentExpiredReservations as $reservation)
                        <article class="rescue-card rescue-card-expired">
                            @if ($reservation->foodListing->image_path)
                                <img src="{{ asset('storage/' . $reservation->foodListing->image_path) }}" alt="{{ $reservation->foodListing->item_name }}">
                            @else
                                <div class="rescue-listing-image-placeholder">No image</div>
                            @endif

                            <div class="rescue-card-details">
                                <p class="food-vendor">{{ $reservation->foodListing->vendorOutlet->outlet_name }}</p>
                            <p>Quantity: {{ $reservation->quantity }}</p>
                                <h3>{{ $reservation->foodListing->item_name }}</h3>
                                <p class="food-location">{{ $reservation->foodListing->vendorOutlet->outlet_location }}</p>
                                <p class="rescue-pickup-time">Expired on {{ $reservation->foodListing->expiry_time->format('d F Y, g:i A') }}</p>
                            </div>
                            <div class="rescue-code-box">
                                <span class="rescue-status rescue-status-expired">Expired</span>
                                <p>Pickup no longer available</p>
                                <strong>RM {{ $reservation->foodListing->discounted_price }}</strong>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- New Window QR Code Script || from REPO online --}}
    {{-- Window opens when user click "Show QR Code" button using line 58: class "rescue-qr-button" above --}}
    <script src="{{ asset('js/qrcodejs/qrcode.js') }}"></script>
    <script>
        document.querySelectorAll('.rescue-qr-button').forEach(function (button) {
            button.addEventListener('click', function () {
                const pickupCode = button.dataset.pickupCode;
                const qrWindow = window.open('', '_blank', 'width=400,height=480');

                // prompt allow pop-ups if blocked
                if (!qrWindow) {
                    alert('Please allow pop-ups to show the QR code. You can also use the pickup code shown on this page.');
                    return;
                }

                // URL title
                qrWindow.document.title = 'Pickup QR Code | RescueBite';
                qrWindow.document.body.style.textAlign = 'center';
                qrWindow.document.body.style.fontFamily = 'Arial, sans-serif';
                qrWindow.document.body.style.padding = '24px';

                const heading = qrWindow.document.createElement('h1');
                heading.textContent = 'Your pickup QR code';
                qrWindow.document.body.appendChild(heading);

                const qrContainer = qrWindow.document.createElement('div');
                qrContainer.style.display = 'inline-block';
                qrContainer.style.padding = '16px';
                qrWindow.document.body.appendChild(qrContainer);

                // Generate QR code using qrcode.js library
                new QRCode(qrContainer, {           // QRCode is from qrcode.js library (ONLINE REPO variable)
                    text: pickupCode,
                    width: 220,
                    height: 220,
                });

                const codeText = qrWindow.document.createElement('p');
                codeText.textContent = 'Pickup code: ' + pickupCode;
                qrWindow.document.body.appendChild(codeText);
            });
        });
    </script>
@endsection
