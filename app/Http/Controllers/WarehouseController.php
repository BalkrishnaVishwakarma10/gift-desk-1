<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\WarehouseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class WarehouseController extends Controller
{
    public function __construct(
        private readonly WarehouseService $warehouseService
    ) {}

    /**
     * Display listing of warehouses.
     */
    public function index(): View|JsonResponse
    {
        $warehouses = Warehouse::query()->where('user_id', auth()->id())->orderBy('name')->get();

        if (request()->wantsJson()) {
            return response()->json([
                'success'    => true,
                'warehouses' => $warehouses,
            ]);
        }

        return view('profile.edit', compact('warehouses'));
    }

    /**
     * Store new warehouse locally and sync with Shipmozo create-warehouse API.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'address_title'    => ['required', 'string', 'max:100'],
            'name'             => ['required', 'string', 'max:100'],
            'phone'            => ['required', 'string', 'max:10'],
            'alternate_phone'  => ['nullable', 'string', 'max:10'],
            'email'            => ['required', 'email', 'max:100'],
            'address_line_one' => ['required', 'string', 'max:255'],
            'address_line_two' => ['nullable', 'string', 'max:255'],
            'pin_code'         => ['required', 'string', 'max:6'],
        ]);

        $phone = (int)preg_replace('/\D/', '', $validated['phone']);
        $altPhone = ($validated['alternate_phone'] ?? null) ? (int)preg_replace('/\D/', '', $validated['alternate_phone']) : $phone;
        $pincode = (int)preg_replace('/\D/', '', $validated['pin_code']);

        $apiPayload = [
            'address_title'    => $validated['address_title'],
            'name'             => $validated['name'],
            'phone'            => $phone,
            'alternate_phone'  => $altPhone,
            'email'            => $validated['email'],
            'address_line_one' => $validated['address_line_one'],
            'address_line_two' => $validated['address_line_two'] ?? '',
            'pin_code'         => $pincode,
        ];

        // Call Shipmozo create-warehouse API
        $apiResult = $this->warehouseService->createWarehouseApi($apiPayload);

        $warehouseId = $apiResult['warehouse_id'] ?? null;

        if (!$warehouseId) {
            $isConnectionError = str_contains($apiResult['message'] ?? '', 'Connection error') || str_contains($apiResult['message'] ?? '', 'Could not resolve host');
            if (!$isConnectionError) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'api_error' => $apiResult['message'] ?? 'Failed to create warehouse on Shipmozo API.',
                ]);
            }

            // Fallback generation of warehouse ID
            do {
                $warehouseId = 'WH-' . 'PG' . '-' . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6));
            } while (Warehouse::query()->where('warehouse_id', $warehouseId)->exists());

            session()->flash('warning', 'Warehouse created locally. ' . $apiResult['message']);
        }

        $data = array_merge($validated, [
            'warehouse_id' => $warehouseId,
            'user_id'      => auth()->id(),
        ]);

        $warehouse = Warehouse::create($data);

        if (request()->wantsJson()) {
            return response()->json([
                'success'      => true,
                'warehouse'    => $warehouse,
                'api_response' => $apiResult,
            ]);
        }

        return back()->with('status', 'warehouse-created')->with('created_warehouse_id', $warehouseId)->with('tab', 'warehouses');
    }

    /**
     * Update existing warehouse locally and sync with Shipmozo order/update-warehouse API.
     */
    public function update(Request $request, Warehouse $warehouse): RedirectResponse|JsonResponse
    {
        if ($warehouse->user_id !== auth()->id() && !auth()->user()?->isAdmin()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'address_title'    => ['required', 'string', 'max:100'],
            'name'             => ['required', 'string', 'max:100'],
            'phone'            => ['required', 'string', 'max:20'],
            'alternate_phone'  => ['nullable', 'string', 'max:20'],
            'email'            => ['required', 'email', 'max:100'],
            'address_line_one' => ['required', 'string', 'max:255'],
            'address_line_two' => ['nullable', 'string', 'max:255'],
            'pin_code'         => ['required', 'string', 'max:20'],
        ]);

        $warehouse->update($validated);

        $phone = (int)preg_replace('/\D/', '', $validated['phone']);
        $altPhone = ($validated['alternate_phone'] ?? null) ? (int)preg_replace('/\D/', '', $validated['alternate_phone']) : $phone;
        $pincode = (int)preg_replace('/\D/', '', $validated['pin_code']);

        $apiPayload = [
            'warehouse_id'     => $warehouse->warehouse_id,
            'address_title'    => $validated['address_title'],
            'name'             => $validated['name'],
            'phone'            => $phone,
            'alternate_phone'  => $altPhone,
            'email'            => $validated['email'],
            'address_line_one' => $validated['address_line_one'],
            'address_line_two' => $validated['address_line_two'] ?? '',
            'pin_code'         => $pincode,
        ];

        // Call Shipmozo order/update-warehouse API
        $apiResult = $this->warehouseService->updateWarehouseApi($apiPayload);

        if (!$apiResult['success']) {
            $isConnectionError = str_contains($apiResult['message'] ?? '', 'Connection error') || str_contains($apiResult['message'] ?? '', 'Could not resolve host');
            if (!$isConnectionError) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'api_error' => $apiResult['message'] ?? 'Failed to update warehouse on Shipmozo API.',
                ]);
            }
            session()->flash('warning', 'Warehouse updated locally. ' . $apiResult['message']);
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success'      => true,
                'warehouse'    => $warehouse,
                'api_response' => $apiResult,
            ]);
        }

        return back()->with('status', 'warehouse-updated');
    }

    /**
     * Delete warehouse.
     */
    public function destroy(Warehouse $warehouse): RedirectResponse|JsonResponse
    {
        if ($warehouse->user_id !== auth()->id() && !auth()->user()?->isAdmin()) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $user = auth()->user();
        if ($user && $user->warehouse === $warehouse->warehouse_id) {
            $user->warehouse = null;
            $user->save();
        }

        $warehouse->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Warehouse deleted']);
        }

        return back()->with('status', 'warehouse-deleted')->with('tab', 'warehouses');
    }

    /**
     * Query live warehouses from Shipmozo API (/get-warehouses).
     */
    public function getWarehousesFromApi(): JsonResponse
    {
        $result = $this->warehouseService->getWarehousesFromApi();
        return response()->json($result);
    }

    /**
     * Fetch warehouses from Shipmozo API, save any new ones locally, and redirect back.
     */
    public function syncFromApi(): RedirectResponse
    {
        $apiResult = $this->warehouseService->getWarehousesFromApi();

        if (!$apiResult['success']) {
            return back()->with('warning', 'Failed to fetch warehouses from API: ' . ($apiResult['message'] ?? 'Unknown error'))
                         ->with('tab', 'warehouses');
        }

        $apiWarehouses = $apiResult['data'] ?? [];
        $newCount = 0;
        $userId = auth()->id();

        foreach ($apiWarehouses as $item) {
            $whId = (string)($item['id'] ?? '');
            if (empty($whId)) {
                continue;
            }

            // Check if warehouse already exists in database matching by warehouse_id
            $exists = Warehouse::where('warehouse_id', $whId)->exists();
            if (!$exists) {
                Warehouse::create([
                    'warehouse_id'     => $whId,
                    'address_title'    => $item['address_title'] ?? '',
                    'name'             => $item['name'] ?? '',
                    'phone'            => $item['phone'] ?? '',
                    'alternate_phone'  => $item['alt_phone'] ?? '',
                    'email'            => $item['email'] ?? '',
                    'address_line_one' => $item['address_line_one'] ?? '',
                    'address_line_two' => $item['address_line_two'] ?? '',
                    'pin_code'         => $item['pincode'] ?? '',
                    'user_id'          => $userId,
                ]);
                $newCount++;
            }
        }

        if ($newCount === 0) {
            return back()->with('warning', 'No any othe ware house')->with('tab', 'warehouses');
        }

        return back()->with('status', 'warehouse-created')
                     ->with('message', "Successfully imported {$newCount} warehouse(s) from API.")
                     ->with('tab', 'warehouses');
    }

    /**
     * Get pickup pincode & warehouse details by warehouse_id.
     */
    public function getDetails(Request $request): JsonResponse
    {
        $warehouseId = $request->query('warehouse_id');
        $warehouse = $this->warehouseService->getWarehouseDetails($warehouseId);
        $pincode = $this->warehouseService->getPickupPincode($warehouseId);

        return response()->json([
            'success'        => true,
            'warehouse_id'   => $warehouseId,
            'pickup_pincode' => $pincode,
            'warehouse'      => $warehouse,
        ]);
    }

    /**
     * Mark a warehouse as the default warehouse.
     */
    public function setDefault(string $warehouseId): RedirectResponse|JsonResponse
    {
        $userId = auth()->id();

        $warehouse = Warehouse::where('warehouse_id', $warehouseId)
            ->where('user_id', $userId)
            ->firstOrFail();

        // Set all user's warehouses to non-default
        Warehouse::where('user_id', $userId)->update(['is_default' => false]);

        // Set this warehouse to default
        $warehouse->update(['is_default' => true]);

        // Also update user's default warehouse attribute
        $user = auth()->user();
        if ($user) {
            $user->warehouse = $warehouse->warehouse_id;
            $user->save();
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Warehouse set as default successfully.',
                'warehouse' => $warehouse,
            ]);
        }

        return back()->with('status', 'warehouse-updated')
                     ->with('message', "Warehouse '{$warehouse->address_title}' has been set as default.")
                     ->with('tab', 'warehouses');
    }
}
