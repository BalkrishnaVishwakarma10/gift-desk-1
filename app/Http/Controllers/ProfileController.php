<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class ProfileController extends Controller
{
    public function edit(): View
    {
        $warehouses = \App\Models\Warehouse::query()->where('user_id', auth()->id())->orderBy('name')->get();
        return view('profile.edit', compact('warehouses'));
    }

    public function updateWarehouse(\Illuminate\Http\Request $request, \App\Models\Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'organization_name' => ['required', 'string', 'max:100'],
            'user_name' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'optional_field' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'state' => ['required', 'string', 'max:100'],
        ]);

        $warehouse->update($validated);

        return back()->with('status', 'warehouse-updated')->with('tab', 'warehouses');
    }

    public function destroyWarehouse(\App\Models\Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->user_id !== auth()->id()) {
            abort(403);
        }

        $user = auth()->user();
        if ($user->warehouse === $warehouse->warehouse_id) {
            $user->warehouse = null;
            $user->save();
        }

        $warehouse->delete();

        return back()->with('status', 'warehouse-deleted')->with('tab', 'warehouses');
    }

    public function storeWarehouse(\Illuminate\Http\Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'organization_name' => ['required', 'string', 'max:100'],
            'user_name' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'optional_field' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'state' => ['required', 'string', 'max:100'],
        ]);

        $statePrefix = strtoupper(substr($validated['state'], 0, 2));
        do {
            $warehouseId = 'WH-' . $statePrefix . '-' . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6));
        } while (\App\Models\Warehouse::query()->where('warehouse_id', $warehouseId)->exists());

        $validated['warehouse_id'] = $warehouseId;
        $validated['user_id'] = auth()->id();

        \App\Models\Warehouse::query()->create($validated);

        return back()->with('status', 'warehouse-created')->with('created_warehouse_id', $warehouseId)->with('tab', 'warehouses');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $data['profile_image'] = $request->file('profile_image')->store('profile-images', 'public');
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'profile_image' => $data['profile_image'] ?? $user->profile_image,
            'warehouse' => $data['warehouse'] ?? null,
        ])->save();

        return back()->with('status', 'profile-updated');
    }
}
