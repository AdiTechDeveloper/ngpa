<?php

namespace App\Http\Controllers;

use App\Models\NgpaRegistration;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NgpaRegistrationController extends Controller
{
    private const EVENT_ID = 14;

    // Registration fee in rupees (shown on the form and saved with the registration)
    private const REGISTRATION_FEE = 2000;

    // Amount filled in the payment QR (use 1 for testing, then set it back to 2500)
    private const QR_AMOUNT = 2000;

    private const CODE_PREFIX = 'NGPA';

    // UPI payment settings
    private const UPI_ID = 'mab.037324008770034@axisbank';

    // Payee name in the QR (use the name registered with the UPI ID)
    private const UPI_PAYEE_NAME = 'North Gujrat Physician Association Charitable Trust';

    // Bank details shown for the NEFT / IMPS payment
    private const BANK_ACCOUNT_NAME = 'North Gujrat Physician Association Charitable Trust';

    private const BANK_NAME = 'Axis Bank';

    private const BANK_ACCOUNT_NUMBER = '917010086630175';

    private const BANK_IFSC = 'UTIB0000877';

    public function index()
    {
        // Payment link with the UPI ID and the amount
        $upiLink = 'upi://pay?'.http_build_query([
            'pa' => self::UPI_ID,
            'pn' => self::UPI_PAYEE_NAME,
            'am' => number_format(self::QR_AMOUNT, 2, '.', ''),
            'cu' => 'INR',
        ], '', '&', PHP_QUERY_RFC3986);

        // QR code of the payment link (shown on every device)
        $qrCode = new QrCode(
            data: $upiLink,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 300,
            margin: 10
        );
        $upiQr = (new PngWriter)->write($qrCode)->getDataUri();

        return view('home', [
            'upiQr' => $upiQr,
            'payAmount' => self::REGISTRATION_FEE,
            'accountName' => self::BANK_ACCOUNT_NAME,
            'bankName' => self::BANK_NAME,
            'accountNo' => self::BANK_ACCOUNT_NUMBER,
            'ifsc' => self::BANK_IFSC,
        ]);
    }

    public function store(Request $request)
    {
        // Name and hospital name are always saved in capital letters
        $request->merge([
            'full_name' => mb_strtoupper(trim((string) $request->input('full_name'))),
            'hospital_name' => mb_strtoupper(trim((string) $request->input('hospital_name'))),
        ]);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'age' => ['required', 'integer', 'min:21', 'max:100'],
            'gender' => ['required', 'in:Male,Female,Other'],
            'hospital_name' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'state' => ['required', 'string', 'max:100'],
            'mci_gmc_number' => ['required', 'string', 'max:50', 'unique:ngpa_registrations,mci_gmc_number'],
            'whatsapp_number' => ['required', 'digits:10'],
            'payment_screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'mci_gmc_number.unique' => 'This MCI / GMC membership number is already registered.',
            'whatsapp_number.digits' => 'Please enter a valid 10-digit WhatsApp number.',
            'pincode.digits' => 'Please enter a valid 6-digit pincode.',
            'age.min' => 'Age must be at least 21 years.',
            'gender.required' => 'Please select your gender.',
            'gender.in' => 'Please select a valid gender.',
            'payment_screenshot.required' => 'Please upload the payment screenshot.',
            'payment_screenshot.image' => 'The payment screenshot must be an image.',
            'payment_screenshot.mimes' => 'The payment screenshot must be a JPG or PNG image.',
            'payment_screenshot.max' => 'The payment screenshot must not be larger than 5 MB.',
        ]);

        $paymentPath = null;

        try {
            // Save the payment screenshot
            $paymentFile = $request->file('payment_screenshot');
            $paymentName = time().'_'.Str::random(8).'.'.$paymentFile->getClientOriginalExtension();
            $paymentFile->move(public_path('registrations/payment_screenshots'), $paymentName);
            $paymentPath = 'registrations/payment_screenshots/'.$paymentName;

            // Generate the registration code, create the record and the QR code
            $registration = DB::transaction(function () use ($validated, $paymentPath) {

                // Lock the latest row so two simultaneous submissions cannot get the same code
                $latest = NgpaRegistration::where('event_idf', self::EVENT_ID)
                    ->orderBy('registration_idp', 'desc')
                    ->lockForUpdate()
                    ->first();

                $lastNumber = $latest
                    ? (int) substr($latest->registration_code, strlen(self::CODE_PREFIX))
                    : 0;

                $registrationCode = self::CODE_PREFIX.str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);

                // QR code image (contains the registration code)
                $folderPath = public_path('qrcodes');
                $filename = $registrationCode.'.png';

                if (! File::exists($folderPath)) {
                    File::makeDirectory($folderPath, 0755, true);
                }

                $qrCode = new QrCode(
                    data: $registrationCode,
                    encoding: new Encoding('UTF-8'),
                    errorCorrectionLevel: ErrorCorrectionLevel::Low,
                    size: 300,
                    margin: 10
                );

                $result = (new PngWriter)->write($qrCode);
                $result->saveToFile($folderPath.'/'.$filename);

                return NgpaRegistration::create([
                    'event_idf' => self::EVENT_ID,
                    'registration_code' => $registrationCode,
                    'qr_code' => 'qrcodes/'.$filename,
                    'full_name' => $validated['full_name'],
                    'age' => $validated['age'],
                    'gender' => $validated['gender'],
                    'hospital_name' => $validated['hospital_name'],
                    // 'address'            => $validated['address'],
                    'city' => $validated['city'],
                    'pincode' => $validated['pincode'],
                    // 'area_name'          => $validated['area_name'],
                    'state' => $validated['state'],
                    'mci_gmc_number' => $validated['mci_gmc_number'],
                    // 'email'              => $validated['email'],
                    'whatsapp_number' => $validated['whatsapp_number'],
                    'amount' => self::REGISTRATION_FEE,
                    'payment_screenshot' => $paymentPath,
                ]);
            });

        } catch (\Throwable $e) {
            // dd($e->getMessage());
            Log::error('NGPA registration failed: '.$e->getMessage());

            // Remove the uploaded screenshot if the registration could not be saved
            if ($paymentPath) {
                File::delete(public_path($paymentPath));
            }

            return redirect()
                ->route('ngpa.register')
                ->withInput()
                ->with('error', 'Registration failed. Please try again.');
        }

        $whatsappMessageError = $this->sendRegistrationWhatsAppTemplate($registration);

        return redirect()
            ->route('ngpa.register')
            ->with('registration_complete', true)
            ->with('registration_code', $registration->registration_code)
            ->with('qr_code', $registration->qr_code)
            ->with('whatsapp_message_sent', $whatsappMessageError === null)
            ->with('whatsapp_message_error', $whatsappMessageError);
    }

    private function sendRegistrationWhatsAppTemplate(NgpaRegistration $registration): ?string
    {
        $uid = config('services.whatsapp.uid');
        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.from_phone_number_id');

        if (! $uid || ! $token || ! $phoneId) {
            Log::error('Mart2Meta WhatsApp configuration is incomplete.', [
                'registration_id' => $registration->registration_idp,
            ]);

            return 'WhatsApp is not configured on the server. Please contact the event organizers.';
        }

        $phoneNumber = '91'.$registration->whatsapp_number;
        $payload = [
            'from_phone_number_id' => $phoneId,
            'phone_number' => $phoneNumber,
            'template_name' => 'ngpareg_success',
            'template_language' => 'en_US',
            'template_media_type' => 'simple',
            'parameters' => $registration->full_name ?: 'Guest',
        ];

        try {
            $apiResponse = Http::withToken($token)
                ->acceptJson()
                ->timeout(30)
                ->post("https://login.mart2meta.com/api/{$uid}/contact/send-template", $payload);
        } catch (ConnectionException $e) {
            Log::error('NGPA WhatsApp send failed to connect to Mart2Meta.', [
                'registration_id' => $registration->registration_idp,
                'error' => $e->getMessage(),
            ]);

            return 'Could not connect to the WhatsApp service. Please try again later.';
        }

        $apiData = $apiResponse->json();
        $accepted = $apiResponse->successful()
            && is_array($apiData)
            && isset($apiData['messages'][0]['message_status'])
            && $apiData['messages'][0]['message_status'] === 'accepted';

        if (! $accepted) {
            $providerMessage = is_array($apiData)
                ? (data_get($apiData, 'message') ?: data_get($apiData, 'error.message'))
                : null;

            Log::warning('Mart2Meta did not accept the NGPA WhatsApp message.', [
                'registration_id' => $registration->registration_idp,
                'http_status' => $apiResponse->status(),
                'response' => $apiData,
            ]);

            return is_string($providerMessage) && $providerMessage !== ''
                ? 'WhatsApp service rejected the message: '.$providerMessage
                : 'WhatsApp service did not accept the message. Please contact the event organizers.';
        }

        return null;
    }

    public function pincodeLookup(string $pincode)
    {
        try {
            // The pincode data is stored in our own database (pincodes table)
            $rows = DB::table('pincodes')
                ->where('pincode', $pincode)
                ->get(['office_name', 'state']);
        } catch (\Throwable $e) {
            Log::error('Pincode lookup failed for '.$pincode.': '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Pincode lookup is not available right now.',
            ], 503);
        }

        if ($rows->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Pincode not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'areas' => $rows->pluck('office_name')->unique()->sort()->values()->all(),
            'state' => $rows->first()->state,
        ]);
    }
}
