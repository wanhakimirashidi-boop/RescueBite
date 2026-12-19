{{-- QR Code Scanner || from online repo "html5-qrcode.min.js" --}}

@extends('layouts.vendor')

@section('title', 'Verify Code | RescueBite Vendor Panel')

@section('content')
    <section class="vendor-hero">
        <div class="container">
            <p class="eyebrow">Vendor workspace</p>
            <h1>Verify <span>Code</span></h1>
            <p>Enter the consumer pickup code to complete a food rescue.</p>
        </div>
    </section>

    <section class="vendor-content">
        <div class="container">
            <div class="vendor-form-heading">
                <div>
                    <p class="eyebrow">{{ $vendorOutlet->outlet_name }}</p>
                    <h2>Consumer verification</h2>
                </div>
                <a class="vendor-back-link" href="{{ route('vendor.dashboard') }}">Back to inventory</a>
            </div>

            @if (session('success'))
                <p class="vendor-success-message">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="vendor-error-message">{{ session('error') }}</p>
            @endif

            <form class="vendor-form vendor-verify-form" method="POST" action="{{ route('vendor.verify-code.store') }}">
                @csrf

                <div class="vendor-qr-scanner">
                    <button id="open-qr-camera" class="vendor-qr-button" type="button">Open QR camera</button>
                    <button id="stop-qr-camera" class="vendor-qr-button" type="button" hidden>Stop camera</button>
                    <p id="qr-camera-message" role="status" aria-live="polite">You can also enter the pickup code manually below.</p>
                    <div id="qr-camera-reader" hidden></div>
                </div>

                <div class="vendor-field">
                    <label for="verify_code">Consumer verification code</label>
                    <input id="verify_code" type="text" name="verify_code" value="{{ old('verify_code') }}" placeholder="Example: RB-DEMO01" required>
                    @if ($errors->has('verify_code'))
                        <p class="vendor-field-error">{{ $errors->first('verify_code') }}</p>
                    @endif
                </div>

                <button class="vendor-submit-button" type="submit">Verify and claim</button>
            </form>

        </div>
    </section>

    {{-- New Window QR Code Script || from REPO online --}}
    {{-- Window opens when user click "Open Qr Code" button using line 38: class "open-qr-camera" above --}}
    <script src="{{ asset('js/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script>
        const openCameraButton = document.getElementById('open-qr-camera');
        const stopCameraButton = document.getElementById('stop-qr-camera');
        const cameraReader = document.getElementById('qr-camera-reader');
        const cameraMessage = document.getElementById('qr-camera-message');
        const pickupCodeInput = document.getElementById('verify_code');
        let qrScanner = null;
        let scanHandled = false;

        async function stopCamera() {
            stopCameraButton.disabled = true;

            try {
                await qrScanner.stop();
                qrScanner.clear();
                cameraReader.hidden = true;
                stopCameraButton.hidden = true;
                openCameraButton.hidden = false;
                openCameraButton.disabled = false;
            } catch (error) {
                cameraMessage.textContent = 'Could not stop the camera. You can still enter the pickup code manually.';
            }

            stopCameraButton.disabled = false;
        }

        openCameraButton.addEventListener('click', async function () {
            openCameraButton.disabled = true;
            cameraReader.hidden = false;
            cameraMessage.textContent = 'Requesting camera access...';
            scanHandled = false;

            try {
                qrScanner = new Html5Qrcode('qr-camera-reader');
                await qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: 200 },
                    async function (decodedText) {
                        if (scanHandled) {
                            return;
                        }

                        scanHandled = true;
                        pickupCodeInput.value = decodedText;        // put QR result to input field
                        cameraMessage.textContent = 'QR code read. Check the pickup code, then select Verify and claim.';
                        await stopCamera();
                    }
                );

                if (!scanHandled) {
                    cameraMessage.textContent = 'Point the camera at the consumer QR code.';
                    openCameraButton.hidden = true;
                    stopCameraButton.hidden = false;
                }
            } catch (error) {
                cameraReader.hidden = true;
                openCameraButton.disabled = false;
                cameraMessage.textContent = 'Camera unavailable or permission denied. Enter the pickup code manually.';
            }
        });

        stopCameraButton.addEventListener('click', async function () {
            await stopCamera();
            if (!stopCameraButton.hidden) {
                return;
            }
            cameraMessage.textContent = 'Camera stopped. You can enter the pickup code manually.';
        });
    </script>
@endsection
