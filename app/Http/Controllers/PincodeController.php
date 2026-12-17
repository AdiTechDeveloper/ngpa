
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PincodeController extends Controller
{
    public function show($pincode)
    {
        if (!preg_match('/^[0-9]{6}$/', $pincode)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid 6-digit pincode.'
            ], 422);
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(12)
                ->get("https://api.postalpincode.in/pincode/{$pincode}");

            if (!$response->successful()) {
                throw new \Exception('Pincode API request failed.');
            }

            $data = $response->json();

            $result = $data[0] ?? null;

            if (
                !$result ||
                ($result['Status'] ?? '') !== 'Success' ||
                empty($result['PostOffice'])
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pincode not found.'
                ], 404);
            }

            $areas = collect($result['PostOffice'])
                ->pluck('Name')
                ->filter()
                ->unique()
                ->values();

            return response()->json([
                'success' => true,
                'areas' => $areas,
                'state' => $result['PostOffice'][0]['State'] ?? ''
            ]);

        } catch (\Throwable $e) {

            Log::error('Pincode lookup failed', [
                'pincode' => $pincode,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch pincode details. Please enter manually.'
            ], 502);
        }
    }
}
