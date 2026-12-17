<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>NGPA Conference 2027 - Registration</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="stylesheet"
        href="{{ asset('css/ngpa-register.css') }}?v={{ filemtime(public_path('css/ngpa-register.css')) }}">
</head>

<body>

    {{-- Header --}}
    <header class="site-header">
        <div class="header-inner">
            <div class="header-logos">
                <img src="{{ asset('images/logo.png') }}" alt="NGPA Logo">
            </div>

            <div class="header-text">
                <h1>Delegate Registration Form</h1>
            </div>
        </div>
    </header>

    {{-- Main content --}}
    <main>
        <div class="card">

            @if (session('registration_complete'))

                {{-- Success screen with registration code and QR code --}}
                <div class="success-card">
                    <div class="tick">&#10004;</div>
                    <h2>Registration Submitted Successfully!</h2>
                    <p>Your Registration Code</p>
                    <div class="code">{{ session('registration_code') }}</div>
                    @if (session('whatsapp_message_sent'))
                        <p>The WhatsApp service accepted the confirmation message. Delivery may take a moment.</p>
                    @else
                        <p>Your registration is saved, but the WhatsApp message could not be sent.</p>
                        @if (session('whatsapp_message_error'))
                            <p>{{ session('whatsapp_message_error') }}</p>
                        @endif
                    @endif

                    @if (session('qr_code'))
                        <img src="{{ asset(session('qr_code')) }}" alt="Registration QR Code">
                        <p>Please take a screenshot of this QR code and keep it with you.<br>
                            Show it at the registration desk during the conference.</p>
                    @endif

                    <a href="{{ route('ngpa.register') }}" class="btn-secondary">Register Another Delegate</a>
                </div>
            @else
                <h2>Registration Details</h2>

                {{-- General server error only (validation errors are shown below each input) --}}
                @if (session('error'))
                    <div class="alert alert-error">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('register') }}" id="registrationForm"
                    enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="full_name">Full Name (as you require in Certificate) <span
                                    class="req">*</span></label>
                            <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}"
                                class="uppercase @error('full_name') is-invalid @enderror" placeholder="ENTER FULLNAME"
                                autocapitalize="characters" required>
                            @error('full_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="age">Age <span class="req">*</span></label>
                            <input type="number" id="age" name="age" value="{{ old('age') }}"
                                min="21" max="100" inputmode="numeric"
                                class="@error('age') is-invalid @enderror" placeholder="Enter age" required>
                            @error('age')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender <span class="req">*</span></label>

                            <select id="gender" name="gender" class="@error('gender') is-invalid @enderror"
                                required>

                                <option value="">Select Gender</option>

                                <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>
                                    Male
                                </option>

                                <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>
                                    Female
                                </option>

                                <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>
                                    Other
                                </option>
                            </select>

                            @error('gender')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="mci_gmc_number">GMC Number <span class="req">*</span></label>
                            <input type="text" id="mci_gmc_number" name="mci_gmc_number"
                                value="{{ old('mci_gmc_number') }}"
                                class="@error('mci_gmc_number') is-invalid @enderror" placeholder="Enter gmc number"
                                required>
                            @error('mci_gmc_number')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="hospital_name">Hospital / Clinic Name <span class="req">*</span></label>
                            <input type="text" id="hospital_name" name="hospital_name"
                                value="{{ old('hospital_name') }}"
                                class="uppercase @error('hospital_name') is-invalid @enderror"
                                placeholder="ENTER HOSPITAL / CLINIC NAME" autocapitalize="characters" required>
                            @error('hospital_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="city">City <span class="req">*</span></label>
                            <input type="text" id="city" name="city" value="{{ old('city') }}"
                                class="@error('city') is-invalid @enderror" placeholder="Enter city" required>
                            @error('city')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Pincode: fills the state automatically --}}
                        <div class="form-group">
                            <label for="pincode">Pincode <span class="req">*</span></label>
                            <input type="text" id="pincode" name="pincode" value="{{ old('pincode') }}"
                                maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="6-digit pincode"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6)"
                                class="@error('pincode') is-invalid @enderror" required>
                            <span class="field-hint" id="pincodeStatus"></span>
                            @error('pincode')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="state">State <span class="req">*</span></label>
                            <input type="text" id="state" name="state" value="{{ old('state') }}"
                                placeholder="Auto-filled from pincode" readonly
                                class="@error('state') is-invalid @enderror" required>
                            @error('state')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- <div class="form-group">
                            <label for="email">Email <span class="req">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                class="@error('email') is-invalid @enderror" placeholder="Enter email" required>
                            @error('email')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div> --}}

                        <div class="form-group">
                            <label for="whatsapp_number">WhatsApp Active Number <span class="req">*</span></label>
                            <input type="tel" id="whatsapp_number" name="whatsapp_number"
                                value="{{ old('whatsapp_number') }}" maxlength="10" minlength="10"
                                inputmode="numeric" pattern="[0-9]{10}" placeholder="10-digit mobile number"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)"
                                class="@error('whatsapp_number') is-invalid @enderror" required>
                            @error('whatsapp_number')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Registration fee details --}}
                    <div class="fee-box">
                        <div class="title">Registration Fee:</div>
                        <div class="fee">Rs. {{ number_format($payAmount) }}</div>

                        <h3>Registration Fees include:</h3>
                        <ul>
                            <li><strong>Conference Registration &amp; Kit</strong></li>
                            <li><strong>1 Night Accommodation <br>(on 23 January, 2027 Night)</strong></li>
                            <li><strong>Meals <br>(23 January, 2027 - High Tea, Gala Dinner &amp; 24 Jan, 2027 -
                                    Breakfast &amp; Lunch)</strong></li>
                        </ul>
                    </div>

                    {{-- Payment section --}}
                    <div class="payment-box">
                        <h3>Payment</h3>
                        <p class="hint">Scan the QR code below using any UPI app (Google Pay, PhonePe, Paytm, BHIM,
                            etc.) and pay Rs. {{ number_format($payAmount) }}.<br>
                            On a phone: tap <strong>Save QR Code</strong>, open your UPI app and choose "Scan from
                            gallery".</p>





                        @php
                            $upiId = 'mab.037324008770034@axisbank';
                            $amount = number_format($payAmount, 2, '.', '');

                            $upiParams = http_build_query([
                                'pa' => $upiId,
                                'pn' => 'NGPA Conference',
                                'am' => $amount,
                                'cu' => 'INR',
                                'tn' => 'NGPA Conference 2027 Registration',
                            ]);
                        @endphp

                        <div class="upi-qr">

                            <img src="{{ $upiQr }}" alt="NGPA Payment QR Code">

                            <div class="amount">
                                Amount to Pay: Rs. {{ number_format($payAmount) }}
                            </div>

                            <!-- Single button for mobile -->
                            <button type="button" class="upi-pay-btn" id="openUpiOptions">
                                Pay with Any UPI App
                            </button>

                            <!-- iPhone app selection popup -->
                            <div class="upi-modal" id="upiModal" hidden>

                                <div class="upi-modal-content">

                                    <button type="button" class="upi-close" id="closeUpiOptions">
                                        &times;
                                    </button>

                                    <h3>Select UPI App</h3>

                                    <a href="gpay://upi/pay?{{ $upiParams }}" class="upi-app-option">
                                        Google Pay
                                    </a>

                                    <a href="phonepe://pay?{{ $upiParams }}" class="upi-app-option">
                                        PhonePe
                                    </a>

                                    <a href="paytmmp://pay?{{ $upiParams }}" class="upi-app-option">
                                        Paytm
                                    </a>

                                    <p>If the app does not open, please scan the QR code.</p>

                                </div>
                            </div>

                            <p class="upi-desktop-hint">
                                Scan this QR Code with Any UPI App
                            </p>

                        </div>

                        {{-- Payment screenshot --}}
                        <div class="proof-box">
                            <label for="payment_screenshot">Upload Payment Screenshot <span
                                    class="req">*</span></label>
                            <p class="hint">After the payment, upload the screenshot of the successful payment. The
                                Submit button will be enabled after that.</p>
                            <input type="file" id="payment_screenshot" name="payment_screenshot"
                                accept="image/png,image/jpeg"
                                class="@error('payment_screenshot') is-invalid @enderror">
                            <div id="screenshotPreview" class="screenshot-preview"></div>
                            <span class="file-error" id="screenshotClientError" hidden></span>
                            @error('payment_screenshot')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn" disabled>Submit Registration</button>
                    <p class="hint submit-hint" id="submitHint">Upload the payment screenshot to enable the Submit
                        button.</p>
                </form>

                <script>
                    var form = document.getElementById('registrationForm');

                    // Remove the red border and the error message of a field as soon as the user edits it
                    form.querySelectorAll('input, select, textarea').forEach(function(field) {
                        function clearError() {
                            field.classList.remove('is-invalid');
                            var error = field.parentElement.querySelector('.field-error');
                            if (error) {
                                error.remove();
                            }
                        }
                        field.addEventListener('input', clearError);
                        field.addEventListener('change', clearError);
                    });

                    // Pincode lookup: fills the state automatically
                    var pincodeInput = document.getElementById('pincode');
                    var pincodeStatus = document.getElementById('pincodeStatus');
                    var stateInput = document.getElementById('state');
                    var pincodeUrl = "{{ url('/pincode') }}/";
                    var lookupId = 0;

                    function clearGroupError(field) {
                        field.classList.remove('is-invalid');
                        var error = field.parentElement.querySelector('.field-error');
                        if (error) {
                            error.remove();
                        }
                    }

                    function resetState() {
                        stateInput.value = '';
                        stateInput.readOnly = true;
                        stateInput.placeholder = 'Auto-filled from pincode';
                        pincodeStatus.textContent = '';
                    }

                    function lookupPincode(pin) {
                        var currentLookup = ++lookupId;
                        pincodeStatus.textContent = 'Looking up state...';

                        fetch(pincodeUrl + encodeURIComponent(pin), {
                                headers: {
                                    'Accept': 'application/json'
                                }
                            })
                            .then(function(response) {
                                if (!response.ok) throw new Error('Pincode not found');
                                return response.json();
                            })
                            .then(function(data) {
                                if (currentLookup !== lookupId) return;
                                if (!data.success || !data.state) throw new Error('Pincode not found');

                                stateInput.value = data.state;
                                stateInput.readOnly = true;
                                stateInput.placeholder = 'Auto-filled from pincode';
                                clearGroupError(stateInput);
                                pincodeStatus.textContent = '';
                            })
                            .catch(function() {
                                if (currentLookup !== lookupId) return;
                                stateInput.readOnly = false;
                                stateInput.placeholder = 'Enter your state';
                                pincodeStatus.textContent = 'Pincode not found. Please enter your state manually.';
                            });
                    }

                    pincodeInput.addEventListener('input', function() {
                        if (pincodeInput.value.length === 6) {
                            lookupPincode(pincodeInput.value);
                        } else {
                            lookupId++;
                            resetState();
                        }
                    });

                    // Restore state after a validation error
                    if (pincodeInput.value.length === 6) {
                        lookupPincode(pincodeInput.value);
                    }

                    // Enable the Submit button only after a valid payment screenshot is selected
                    var screenshotInput = document.getElementById('payment_screenshot');
                    var screenshotPreview = document.getElementById('screenshotPreview');
                    var screenshotError = document.getElementById('screenshotClientError');
                    var submitButton = document.getElementById('submitBtn');
                    var submitHint = document.getElementById('submitHint');

                    screenshotInput.addEventListener('change', function() {
                        var file = screenshotInput.files[0];

                        screenshotPreview.innerHTML = '';
                        screenshotError.hidden = true;
                        submitButton.disabled = true;
                        submitHint.hidden = false;

                        if (!file) {
                            return;
                        }

                        if (['image/jpeg', 'image/png'].indexOf(file.type) === -1) {
                            screenshotError.textContent = 'Please upload a JPG or PNG image.';
                            screenshotError.hidden = false;
                            screenshotInput.value = '';
                            return;
                        }

                        if (file.size > 5 * 1024 * 1024) {
                            screenshotError.textContent = 'The screenshot must not be larger than 5 MB.';
                            screenshotError.hidden = false;
                            screenshotInput.value = '';
                            return;
                        }

                        var preview = document.createElement('img');
                        preview.src = URL.createObjectURL(file);
                        preview.alt = 'Payment screenshot preview';
                        screenshotPreview.appendChild(preview);

                        submitButton.disabled = false;
                        submitHint.hidden = true;
                    });

                    // Prevent double submission
                    form.addEventListener('submit', function() {
                        var btn = document.getElementById('submitBtn');
                        btn.disabled = true;
                        btn.textContent = 'Submitting...';
                    });



                    (function() {

                        const isMobile = window.matchMedia('(max-width: 768px)').matches;

                        const openBtn = document.getElementById('openUpiOptions');
                        const closeBtn = document.getElementById('closeUpiOptions');
                        const modal = document.getElementById('upiModal');

                        if (!isMobile) return;

                        openBtn.addEventListener('click', function() {
                            modal.hidden = false;
                        });

                        closeBtn.addEventListener('click', function() {
                            modal.hidden = true;
                        });

                        modal.addEventListener('click', function(e) {
                            if (e.target === modal) {
                                modal.hidden = true;
                            }
                        });

                        document.querySelectorAll('.upi-app-option').forEach(function(link) {
                            link.addEventListener('click', function() {
                                modal.hidden = true;
                            });
                        });

                    })();
                </script>

            @endif
        </div>
