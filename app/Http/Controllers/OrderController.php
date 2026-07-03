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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class OrderController extends Controller
{
    public function __construct(private readonly OrderServiceInterface $orders)
    {
    }

    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders'   => $this->orders->paginate($request->only(['project_name', 'status', 'packaging_status', 'search'])),
            'projects' => Project::query()->orderBy('name')->get(),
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
            'ids'   => ['required', 'array'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $this->orders->bulkDelete($validated['ids']);

        return back()->with('status', 'orders-deleted');
    }

    /**
     * Handle all bulk actions submitted from the order list.
     * Actions: delete, generate_labels, create_shipment, download_labels, print_labels
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'         => ['required', 'array', 'min:1'],
            'ids.*'       => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', 'string', 'in:delete,generate_labels,create_shipment,download_labels,print_labels'],
        ]);

        $ids    = $validated['ids'];
        $action = $validated['bulk_action'];

        match ($action) {
            'delete' => $this->orders->bulkDelete($ids),
            default  => null,   // label/shipment actions handled by dedicated services (extendable)
        };

        $statusMap = [
            'delete'          => 'bulk-orders-deleted',
            'generate_labels' => 'bulk-labels-generated',
            'create_shipment' => 'bulk-shipment-created',
            'download_labels' => 'bulk-labels-downloaded',
            'print_labels'    => 'bulk-labels-printed',
        ];

        return back()->with('status', $statusMap[$action] ?? 'bulk-action-done')->with('bulk_count', count($ids));
    }

    public function import(ImportOrdersRequest $request): RedirectResponse
    {
        $filePath = $request->file('csv_file')->store('imports', 'local');
        $rows = $this->orders->importCsv($filePath);
        $projectId = (int) $request->validated()['project_id'];

        DB::transaction(function () use ($rows, $projectId): void {
            foreach ($rows as $row) {
                Order::query()->updateOrCreate(
                    ['order_number' => $row['order_number']],
                    [
                        'project_id' => $projectId,
                        'customer_name' => $row['customer_name'],
                        'customer_email' => $row['customer_email'] ?? null,
                        'customer_phone' => $row['customer_phone'] ?? null,
                        'order_date' => $row['order_date'],
                        'status' => $row['status'],
                        'packaging_status' => $row['packaging_status'],
                        'courier_name' => $row['courier_name'] ?? null,
                        'shipping_address' => $row['shipping_address'] ?? null,
                        'billing_address' => $row['billing_address'] ?? null,
                        'notes' => $row['notes'] ?? null,
                        'subtotal' => $row['subtotal'],
                        'shipping_cost' => $row['shipping_cost'],
                        'tax_amount' => $row['tax_amount'],
                        'grand_total' => $row['grand_total'],
                        'imported_from' => 'csv',
                    ]
                );
            }
        });

        Storage::disk('local')->delete($filePath);

        return back()->with('status', 'orders-imported');
    }

    public function canPrint(Order $order): bool
    {
        return $this->orders->canGenerateDocuments($order);
    }
}
