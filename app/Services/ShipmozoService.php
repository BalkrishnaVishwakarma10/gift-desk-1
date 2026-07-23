<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipmozoService
{
    /**
     * Track a shipment by AWB number.
     *
     * @param  array  $partner  — Active courier partner settings
     * @param  string  $awb     — Waybill/AWB tracking number
     * @return array  ['success', 'status', 'raw_response']
     */
    public function trackShipment(array $partner, string $awb): array
    {
        $isUat = ($partner['active_environment'] ?? 'production') === 'test';

        if ($isUat) {
            Log::info('[Shipmozo] trackShipment: UAT fallback mock.');
            // Cycle/randomize test statuses to allow checking transitions
            $statuses = ['In Transit', 'Out for Delivery', 'Shipment Delivered'];
            $randStatus = $statuses[array_rand($statuses)];
            return [
                'success'      => true,
                'status'       => $randStatus,
                'raw_response' => ['status' => $randStatus, 'source' => 'mock'],
            ];
        }

        $url = rtrim($partner['api_base_url'] ?? '', '/') . '/track';

        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'public-key'  => $partner['public_key']  ?? '',
                    'private-key' => $partner['private_key'] ?? '',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'awb' => $awb,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful()) {
                return [
                    'success'      => true,
                    'status'       => $data['status'] ?? $data['data']['status'] ?? 'In Transit',
                    'raw_response' => $data,
                ];
            }

            return [
                'success'      => false,
                'message'      => 'Shipmozo returned HTTP ' . $response->status(),
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[Shipmozo] Tracking exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }
}
