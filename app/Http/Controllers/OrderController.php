<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\ImportOrdersRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Models\Order;
use App\Services\Contracts\OrderServiceInterface;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class OrderController extends Controller
{
    public function __construct(private readonly OrderServiceInterface $orders)
    {
    }

    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders' => $this->orders->paginate($request->only(['project_id', 'status', 'packaging_status', 'search'])),
        ]);
    }

    public function create(): View
    {
        return view('orders.create', [
            'projects' => Project::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $this->orders->create($request->validated());

        return redirect()->route('orders.index')->with('status', 'order-created');
    }

    public function edit(Order $order): View
    {
        return view('orders.edit', [
            'order' => $order->load('items', 'project'),
            'projects' => Project::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->update($order, $request->validated());

        return redirect()->route('orders.index')->with('status', 'order-updated');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->orders->delete($order);

        return redirect()->route('orders.index')->with('status', 'order-deleted');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $this->orders->bulkDelete($validated['ids']);

        return back()->with('status', 'orders-deleted');
    }

    public function import(ImportOrdersRequest $request): RedirectResponse
    {
        $rows = $this->orders->importCsv($request->file('csv_file')->store('imports', 'local'));

        foreach ($rows as $row) {
            $this->orders->create([
                'project_id' => (int) $request->validated()['project_id'],
                'order_number' => $row['order_number'] ?? throw new \RuntimeException('Missing order number.'),
                'customer_name' => $row['customer_name'] ?? '',
                'customer_email' => $row['customer_email'] ?? null,
                'customer_phone' => $row['customer_phone'] ?? null,
                'order_date' => $row['order_date'] ?? now()->toDateString(),
                'status' => $row['status'] ?? 'pending',
                'packaging_status' => $row['packaging_status'] ?? 'pending',
                'courier_name' => $row['courier_name'] ?? null,
                'shipping_address' => $row['shipping_address'] ?? null,
                'billing_address' => $row['billing_address'] ?? null,
                'notes' => $row['notes'] ?? null,
                'subtotal' => (float) ($row['subtotal'] ?? 0),
                'shipping_cost' => (float) ($row['shipping_cost'] ?? 0),
                'tax_amount' => (float) ($row['tax_amount'] ?? 0),
                'grand_total' => (float) ($row['grand_total'] ?? 0),
                'imported_from' => 'csv',
            ]);
        }

        return back()->with('status', 'orders-imported');
    }

    public function canPrint(Order $order): bool
    {
        return $this->orders->canGenerateDocuments($order);
    }
}
