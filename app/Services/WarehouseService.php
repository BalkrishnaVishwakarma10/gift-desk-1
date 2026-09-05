<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WarehouseService
{
    private const DEFAULT_BASE_URL     = 'https://api.shipmozo.com/v1';
    private const PATH_CREATE_WAREHOUSE = '/create-warehouse';
    private const PATH_UPDATE_WAREHOUSE = '/order/update-warehouse';
    private const PATH_GET_WAREHOUSES   = '/get-warehouses';

    /**
     * Get active partner settings for Shipmozo or fallback settings.
     */
    public function getPartnerSettings(): array
    {
        Log::info('[WarehouseService] getPartnerSettings: Fetching partner settings.');
        $rawSettings = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($rawSettings, true) ?: [];
        $partner = collect($partners)->first(fn ($p) => stripos($p['name'] ?? '', 'shipmozo') !== false);

        return $partner ?: [
            'api_base_url' => self::DEFAULT_BASE_URL,
            'public_key'   => config('services.shipmozo.public_key', ''),
            'private_key'  => config('services.shipmozo.private_key', ''),
        ];
    }

    /**
     * Resolve Base URL for API requests.
     */
    private function baseUrl(array $partner): string
    {
        $url = trim((string)($partner['api_base_url'] ?? ''));
        return rtrim($url ?: self::DEFAULT_BASE_URL, '/');
    }

    /**
     * Build HTTP headers for Shipmozo API calls.
     */
    private function headers(array $partner): array
    {
        return [
            'public-key'   => $partner['public_key'] ?? '',
            'private-key'  => $partner['private_key'] ?? '',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * 1. Get Warehouses from Shipmozo API (/get-warehouses).
     * Endpoint: https://api.shipmozo.com/v1/get-warehouses
     */
    public function getWarehousesFromApi(?array $partner = null): array
    {
        $partner = $partner ?: $this->getPartnerSettings();
        $url = $this->baseUrl($partner) . self::PATH_GET_WAREHOUSES;

        Log::info('[WarehouseService] getWarehousesFromApi: Querying warehouses.', ['url' => $url]);

        try {
            $response = Http::withoutVerifying()
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->get($url);

            $data = $response->json() ?? [];
            if ($response->successful() && (string)($data['result'] ?? '0') === '1') {
                Log::info('[WarehouseService] getWarehousesFromApi: Success. Count = ' . count($data['data'] ?? []));
                return [
                    'success'      => true,
                    'data'         => $data['data'] ?? [],
                    'raw_response' => $data,
                ];
            }

            Log::warning('[WarehouseService] getWarehousesFromApi: Failed response.', ['status' => $response->status(), 'response' => $data]);
            return [
                'success'      => false,
                'message'      => $data['message'] ?? 'Failed to fetch warehouses from API.',
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[WarehouseService] getWarehousesFromApi exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * 2. Create Warehouse via Shipmozo API (/create-warehouse).
     * Endpoint: https://api.shipmozo.com/v1/create-warehouse
     */
    public function createWarehouseApi(array $payload, ?array $partner = null): array
    {
        $partner = $partner ?: $this->getPartnerSettings();
        $url = $this->baseUrl($partner) . self::PATH_CREATE_WAREHOUSE;

        Log::info('[WarehouseService] createWarehouseApi: Creating warehouse.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->post($url, $payload);

            $data = $response->json() ?? [];
            if ($response->successful() && (string)($data['result'] ?? '0') === '1') {
                $whId = $data['data']['warehouse_id'] ?? $data['data']['id'] ?? null;
                Log::info('[WarehouseService] createWarehouseApi: Success. Warehouse ID = ' . ($whId ?? 'null'));
                return [
                    'success'      => true,
                    'warehouse_id' => $whId,
                    'data'         => $data['data'] ?? [],
                    'message'      => $data['message'] ?? 'Warehouse created successfully.',
                    'raw_response' => $data,
                ];
            }

            Log::warning('[WarehouseService] createWarehouseApi: Failed response.', ['status' => $response->status(), 'response' => $data]);
            return [
                'success'      => false,
                'message'      => $data['message'] ?? ($data['data']['error'] ?? 'Failed to create warehouse.'),
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[WarehouseService] createWarehouseApi exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * 3. Update Warehouse via Shipmozo API (/order/update-warehouse).
     * Endpoint: https://api.shipmozo.com/v1/order/update-warehouse
     */
    public function updateWarehouseApi(array $payload, ?array $partner = null): array
    {
        $partner = $partner ?: $this->getPartnerSettings();
        $url = $this->baseUrl($partner) . self::PATH_UPDATE_WAREHOUSE;

        Log::info('[WarehouseService] updateWarehouseApi: Updating warehouse.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->post($url, $payload);

            $data = $response->json() ?? [];
            if ($response->successful() && (string)($data['result'] ?? '0') === '1') {
                Log::info('[WarehouseService] updateWarehouseApi: Success.');
                return [
                    'success'      => true,
                    'data'         => $data['data'] ?? [],
                    'message'      => $data['message'] ?? 'Warehouse updated successfully.',
                    'raw_response' => $data,
                ];
            }

            Log::warning('[WarehouseService] updateWarehouseApi: Failed response.', ['status' => $response->status(), 'response' => $data]);
            return [
                'success'      => false,
                'message'      => $data['message'] ?? ($data['data']['error'] ?? 'Failed to update warehouse.'),
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[WarehouseService] updateWarehouseApi exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Helper: Get pickup pincode for a given warehouse ID.
     */
    public function getPickupPincode(?string $warehouseId): string
    {
        if (empty($warehouseId)) {
            $default = $this->getDefaultWarehouse();
            $pin = $default->pin_code ?? '412201';
            Log::info('[WarehouseService] getPickupPincode: Empty warehouseId, returning default = ' . $pin);
            return $pin;
        }

        $warehouse = Warehouse::where('warehouse_id', $warehouseId)->first();
        if ($warehouse && !empty($warehouse->pin_code)) {
            Log::info('[WarehouseService] getPickupPincode: Resolved for warehouseId = ' . $warehouseId . ', returning = ' . $warehouse->pin_code);
            return (string)$warehouse->pin_code;
        }

        Log::info('[WarehouseService] getPickupPincode: Not resolved for warehouseId = ' . $warehouseId . ', returning fallback = 412201');
        return '412201';
    }

    /**
     * Helper: Get warehouse details by warehouse ID.
     */
    public function getWarehouseDetails(?string $warehouseId): ?Warehouse
    {
        Log::info('[WarehouseService] getWarehouseDetails: Resolving details for warehouseId = ' . ($warehouseId ?? 'null'));
        if (empty($warehouseId)) {
            return $this->getDefaultWarehouse();
        }

        return Warehouse::where('warehouse_id', $warehouseId)->first() ?: $this->getDefaultWarehouse();
    }

    /**
     * Helper: Get default warehouse.
     */
    public function getDefaultWarehouse(): ?Warehouse
    {
        Log::info('[WarehouseService] getDefaultWarehouse: Retrieving default warehouse record.');
        $default = Warehouse::query()->where('is_default', true)->first();
        if ($default) {
            return $default;
        }
        return Warehouse::query()->orderBy('id', 'asc')->first();
    }
}
