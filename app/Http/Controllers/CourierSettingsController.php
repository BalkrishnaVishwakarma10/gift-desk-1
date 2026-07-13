<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CourierSettingsController extends Controller
{
    private function getDefaultApis(): array
    {
        return [
            ['id' => '1', 'name' => 'Info API', 'method' => 'GET', 'endpoint' => '/info', 'description' => 'Check the operational status of the courier API server.'],
            ['id' => '2', 'name' => 'Push-Order API', 'method' => 'POST', 'endpoint' => '/push-order', 'description' => 'Push newly created order details to the shipment panel.'],
            ['id' => '3', 'name' => 'Push-Return-Order API', 'method' => 'POST', 'endpoint' => '/push-return-order', 'description' => 'Push details of return orders.'],
            ['id' => '4', 'name' => 'Assign-Courier API', 'method' => 'POST', 'endpoint' => '/assign-courier', 'description' => 'Assign a courier partner to a shipment.'],
            ['id' => '5', 'name' => 'Schedule-Pickup API', 'method' => 'POST', 'endpoint' => '/schedule-pickup', 'description' => 'Schedule a parcel pickup request.'],
            ['id' => '6', 'name' => 'Cancel-Order API', 'method' => 'POST', 'endpoint' => '/cancel-order', 'description' => 'Cancel an existing shipment by order ID.'],
            ['id' => '7', 'name' => 'Auto-Assign Order API', 'method' => 'POST', 'endpoint' => '/auto-assign-order', 'description' => 'Automatically assign the best matching courier.'],
            ['id' => '8', 'name' => 'Get-Order-Detail API', 'method' => 'GET', 'endpoint' => '/get-order-detail', 'description' => 'Fetch details of a specific order.'],
            ['id' => '9', 'name' => 'Rate-Calculator API', 'method' => 'POST', 'endpoint' => '/rate-calculator', 'description' => 'Calculate shipping costs based on weight and destination.'],
            ['id' => '10', 'name' => 'Pincode-Serviceability API', 'method' => 'GET', 'endpoint' => '/pincode-serviceability', 'description' => 'Check if a specific pincode is serviceable.'],
            ['id' => '11', 'name' => 'Get-Return-Reason API', 'method' => 'GET', 'endpoint' => '/get-return-reasons', 'description' => 'Retrieve a list of return reasons.'],
            ['id' => '12', 'name' => 'Get-Order-Label API', 'method' => 'GET', 'endpoint' => '/get-order-label/{awb_number}', 'description' => 'Fetch the shipping label (base64 image) by AWB number.'],
            ['id' => '13', 'name' => 'Track-Order API', 'method' => 'GET', 'endpoint' => '/track-order', 'description' => 'Retrieve live tracking status by AWB number.'],
            ['id' => '14', 'name' => 'Create-Warehouse API', 'method' => 'POST', 'endpoint' => '/create-warehouse', 'description' => 'Create a pickup warehouse location.'],
            ['id' => '15', 'name' => 'Update-Warehouse API', 'method' => 'POST', 'endpoint' => '/order/update-warehouse', 'description' => 'Update warehouse details for a specific order.'],
            ['id' => '16', 'name' => 'Get-Warehouses API', 'method' => 'GET', 'endpoint' => '/get-warehouses', 'description' => 'Retrieve a list of all active warehouses.']
        ];
    }

    private function getPartners(): array
    {
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
        foreach ($partners as &$p) {
            if (!isset($p['apis'])) {
                $p['apis'] = $this->getDefaultApis();
            }
        }
        return $partners;
    }

    private function savePartners(array $partners): void
    {
        Setting::setValue('courier_partners', json_encode(array_values($partners)), 'courier');
    }

    public function edit(): View
    {
        return view('courier-settings.edit', [
            'partners' => $this->getPartners(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'api_base_url' => ['required', 'url'],
            'public_key'   => ['required', 'string'],
            'private_key'  => ['required', 'string'],
            'warehouse_id' => ['nullable', 'string'],
        ]);

        $partners = $this->getPartners();
        
        $newPartner = [
            'id'           => Str::uuid()->toString(),
            'name'         => $validated['name'],
            'api_base_url' => rtrim($validated['api_base_url'], '/'),
            'public_key'   => $validated['public_key'],
            'private_key'  => $validated['private_key'],
            'warehouse_id' => $validated['warehouse_id'] ?? '',
            'is_active'    => isset($request->is_active),
            'apis'         => $this->getDefaultApis(),
        ];

        // If this one is active, deactivate others
        if ($newPartner['is_active']) {
            foreach ($partners as &$p) {
                $p['is_active'] = false;
            }
        }

        $partners[] = $newPartner;
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-added');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'api_base_url' => ['required', 'url'],
            'public_key'   => ['required', 'string'],
            'private_key'  => ['required', 'string'],
            'warehouse_id' => ['nullable', 'string'],
        ]);

        $partners = $this->getPartners();
        $found = false;

        foreach ($partners as &$p) {
            if ($p['id'] === $id) {
                $p['name']         = $validated['name'];
                $p['api_base_url'] = rtrim($validated['api_base_url'], '/');
                $p['public_key']   = $validated['public_key'];
                $p['private_key']  = $validated['private_key'];
                $p['warehouse_id'] = $validated['warehouse_id'] ?? '';
                $p['is_active']    = isset($request->is_active);
                $found = true;
            }
        }

        if ($found && isset($request->is_active)) {
            foreach ($partners as &$p) {
                if ($p['id'] !== $id) {
                    $p['is_active'] = false;
                }
            }
        }

        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-updated');
    }

    public function destroy(string $id): RedirectResponse
    {
        $partners = $this->getPartners();
        $partners = array_filter($partners, fn($p) => $p['id'] !== $id);
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-deleted');
    }

    public function toggleActive(string $id): RedirectResponse
    {
        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $id) {
                $p['is_active'] = !$p['is_active'];
            } else {
                $p['is_active'] = false; // only one active partner at a time
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-status-toggled');
    }

    public function addApi(Request $request, string $partnerId): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'method'      => ['required', 'string', 'in:GET,POST,PUT,DELETE,PATCH'],
            'endpoint'    => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $partnerId) {
                $p['apis'][] = [
                    'id'          => Str::uuid()->toString(),
                    'name'        => $validated['name'],
                    'method'      => $validated['method'],
                    'endpoint'    => $validated['endpoint'],
                    'description' => $validated['description'] ?? '',
                ];
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')
            ->with('status', 'api-added')
            ->with('open_api_modal_partner_id', $partnerId);
    }

    public function deleteApi(string $partnerId, string $apiId): RedirectResponse
    {
        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $partnerId) {
                $p['apis'] = array_filter($p['apis'], fn($api) => $api['id'] !== $apiId);
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')
            ->with('status', 'api-deleted')
            ->with('open_api_modal_partner_id', $partnerId);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'api_base_url' => ['required', 'url'],
            'public_key'   => ['required', 'string'],
            'private_key'  => ['required', 'string'],
        ]);

        $url = rtrim($validated['api_base_url'], '/') . '/info';

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'public-key'  => $validated['public_key'],
                'private-key' => $validated['private_key'],
            ])->timeout(10)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['result']) && $data['result'] == '1') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Connection successful! ' . ($data['message'] ?? '') . ' Info: ' . ($data['data']['Info'] ?? ''),
                    ]);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'API returned failure: ' . ($data['message'] ?? 'Unknown error'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'API server returned status code ' . $response->status(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }
}
