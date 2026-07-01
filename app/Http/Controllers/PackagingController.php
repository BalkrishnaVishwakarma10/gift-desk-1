<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Contracts\PackagingServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PackagingController extends Controller
{
    public function __construct(private readonly PackagingServiceInterface $packaging)
    {
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,ready_for_packing,packed,shipped'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->packaging->updateStatus($order, $validated['status'], $validated['notes'] ?? null);

        return back()->with('status', 'packaging-updated');
    }
}

