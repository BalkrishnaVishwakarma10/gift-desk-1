<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Contracts\ShipmentServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ShipmentStatusController extends Controller
{
    public function __construct(private readonly ShipmentServiceInterface $packaging) {}

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:not_booked,booked,manifested,in_transit,ofd,ndr,delivered,RTO,cancelled,OFD,NDR,rto,rto_delivered,RTO_DELIVERED'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->packaging->updateStatus($order, $validated['status'], $validated['notes'] ?? null);

        return back()->with('status', 'shipment-updated');
    }
}
