<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\ShipmentLog;
use App\Models\ShipmentStatus;
use App\Services\BlueDartService;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use App\Support\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ManifestController extends Controller
{
    public function __construct(
        private readonly ManifestServiceInterface $manifestService,
        private readonly ActivityLogger $activityLogger,
        private readonly BlueDartService $blueDart,
        private readonly ShreeMarutiService $shreeMaruti,
        private readonly ShipmozoService $shipmozo
    ) {}

    /**
     * List all booked shipment orders.
     */
    public function index(Request $request): View
    {
        $allBookedStatuses = ['booked', 'manifest_pending', 'manifested', 'shipped', 'in_transit', 'ofd', 'ndr', 'delivered', 'rto', 'RTO', 'cancelled'];

        $baseScope = Order::query()
            ->where(function ($q) use ($allBookedStatuses) {
                $q->whereIn('shipment_status', $allBookedStatuses)
                    ->orWhereNotNull('awb_number')
                    ->orWhereNotNull('manifest_id')
                    ->orWhereHas('manifestItem');
            });

        // Filter by project
        if ($request->filled('project_id')) {
            $baseScope->where('project_id', $request->project_id);
        }

        // Filter by courier name
        if ($request->filled('courier_name')) {
            $courier = trim((string) $request->courier_name);
            $baseScope->where(function ($q) use ($courier) {
                $q->where('courier_name', $courier)
                    ->orWhereHas('latestShipmentLog', fn ($lq) => $lq->where('courier_name', $courier));
            });
        }

        // Filter by date range (on updated_at or shipped_at)
        if ($request->filled('from_date')) {
            $baseScope->whereDate('updated_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $baseScope->whereDate('updated_at', '<=', $request->to_date);
        }


        // Search filter
        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $cleanManifestId = ltrim(preg_replace('/^mft-?/i', '', $term), '0');
            $manifestInt = is_numeric($cleanManifestId) ? (int) $cleanManifestId : null;

            $baseScope->where(function ($inner) use ($term, $manifestInt) {
                $inner->where('order_number', 'like', '%'.$term.'%')
                    ->orWhere('awb_number', 'like', '%'.$term.'%')
                    ->orWhere('customer_name', 'like', '%'.$term.'%')
                    ->orWhere('customer_phone', 'like', '%'.$term.'%')
                    ->orWhere('city', 'like', '%'.$term.'%')
                    ->orWhere('extracted_city', 'like', '%'.$term.'%')
                    ->orWhereHas('shipmentLogs', function ($logQuery) use ($term) {
                        $logQuery->where('tracking_number', 'like', '%'.$term.'%');
                    })
                    ->orWhereHas('manifestItem', function ($itemQuery) use ($term) {
                        $itemQuery->where('awb_number', 'like', '%'.$term.'%');
                    });

                if ($manifestInt !== null && $manifestInt > 0) {
                    $inner->orWhere('manifest_id', $manifestInt)
                        ->orWhereHas('manifestItem', fn ($iq) => $iq->where('manifest_id', $manifestInt));
                }
            });
        }

        // Calculate counts for the top status cards matching current filters (search, project, courier, date)
        $counts = [
            'total' => (clone $baseScope)->count(),
            'booked' => (clone $baseScope)->where(function ($q) {
                $q->whereIn('shipment_status', ['booked', 'manifest_pending'])
                    ->whereNull('manifest_id')
                    ->whereDoesntHave('manifestItem');
            })->count(),
            'manifested' => (clone $baseScope)->where(function ($q) {
                $q->whereIn('shipment_status', ['manifested', 'shipped'])
                    ->orWhere(function ($inner) {
                        $inner->whereNotNull('manifest_id')
                            ->whereNotIn('shipment_status', ['in_transit', 'IN_TRANSIT', 'ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY', 'delivered', 'DELIVERED', 'ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered', 'rto', 'RTO', 'returned', 'cancelled', 'CANCELLED']);
                    })
                    ->orWhereHas('manifestItem', function ($itemQ) {
                        $itemQ->whereNotIn('orders.shipment_status', ['in_transit', 'IN_TRANSIT', 'ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY', 'delivered', 'DELIVERED', 'ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered', 'rto', 'RTO', 'returned', 'cancelled', 'CANCELLED']);
                    });
            })->count(),
            'in_transit' => (clone $baseScope)->whereIn('shipment_status', ['in_transit', 'IN_TRANSIT', 'at_hub', 'picked_up'])->count(),
            'ofd' => (clone $baseScope)->whereIn('shipment_status', ['ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY'])->count(),
            'delivered' => (clone $baseScope)->whereIn('shipment_status', ['delivered', 'DELIVERED'])->count(),
            'ndr' => (clone $baseScope)->whereIn('shipment_status', ['ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered'])->count(),
            'rto' => (clone $baseScope)->whereIn('shipment_status', ['rto', 'RTO', 'returned'])->count(),
            'cancelled' => (clone $baseScope)->whereIn('shipment_status', ['cancelled', 'CANCELLED'])->count(),
            'no_movement' => (clone $baseScope)->where('is_stuck', true)->whereNotIn('shipment_status', ['delivered', 'DELIVERED', 'cancelled', 'CANCELLED', 'rto', 'RTO', 'returned'])->count(),
        ];

        // Apply status filter if selected
        $ordersQuery = clone $baseScope;
        if ($request->filled('status') && $request->status !== 'total' && $request->status !== 'all') {
            $status = strtolower(trim((string) $request->status));
            match ($status) {
                'booked', 'pending' => $ordersQuery->where(function ($q) {
                    $q->whereIn('shipment_status', ['booked', 'manifest_pending'])
                        ->whereNull('manifest_id')
                        ->whereDoesntHave('manifestItem');
                }),
                'manifested' => $ordersQuery->where(function ($q) {
                    $q->whereIn('shipment_status', ['manifested', 'shipped'])
                        ->orWhere(function ($inner) {
                            $inner->whereNotNull('manifest_id')
                                ->whereNotIn('shipment_status', ['in_transit', 'IN_TRANSIT', 'ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY', 'delivered', 'DELIVERED', 'ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered', 'rto', 'RTO', 'returned', 'cancelled', 'CANCELLED']);
                        })
                        ->orWhereHas('manifestItem', function ($itemQ) {
                            $itemQ->whereNotIn('orders.shipment_status', ['in_transit', 'IN_TRANSIT', 'ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY', 'delivered', 'DELIVERED', 'ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered', 'rto', 'RTO', 'returned', 'cancelled', 'CANCELLED']);
                        });
                }),
                'in_transit' => $ordersQuery->whereIn('shipment_status', ['in_transit', 'IN_TRANSIT', 'at_hub', 'picked_up']),
                'ofd' => $ordersQuery->whereIn('shipment_status', ['ofd', 'OFD', 'out_for_delivery', 'OUT_FOR_DELIVERY']),
                'delivered' => $ordersQuery->whereIn('shipment_status', ['delivered', 'DELIVERED']),
                'ndr' => $ordersQuery->whereIn('shipment_status', ['ndr', 'NDR', 'delivery_attempted', 'exception', 'delayed', 'undelivered']),
                'rto' => $ordersQuery->whereIn('shipment_status', ['rto', 'RTO', 'returned']),
                'cancelled' => $ordersQuery->whereIn('shipment_status', ['cancelled', 'CANCELLED']),
                'no_movement', 'stuck' => $ordersQuery->where('is_stuck', true)->whereNotIn('shipment_status', ['delivered', 'DELIVERED', 'cancelled', 'CANCELLED', 'rto', 'RTO', 'returned']),
                default => null,
            };
        }

        $orders = $ordersQuery
            ->with(['project', 'manifest', 'manifestItem.manifest', 'shipmentLogs', 'latestShipmentLog'])
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        // Get list of distinct courier partners
        $dbCouriers = Order::query()
            ->whereNotNull('courier_name')
            ->where('courier_name', '!=', '')
            ->distinct()
            ->pluck('courier_name')
            ->filter()
            ->values()
            ->toArray();

        $couriers = array_values(array_unique(array_merge(['Shree Maruti', 'Blue Dart', 'Shipmozo'], $dbCouriers)));

        return view('manifest.index', [
            'orders' => $orders,
            'projects' => Project::query()->orderBy('name')->get(),
            'couriers' => $couriers,
            'counts' => $counts,
        ]);
    }

    /**
     * Show the barcode scanner / manifest creation page.
     */
    public function create(): View
    {
        return view('manifest.create', [
            'projects' => Project::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * AJAX: look up an order by AWB/order number and add it to the manifest.
     * Creates a draft manifest on the fly if none exists in session.
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'awb' => ['required', 'string', 'max:100'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'manifest_id' => ['nullable', 'integer', 'exists:manifests,id'],
        ]);

        try {
            $awb = trim($validated['awb']);

            // Locate order across all projects
            $order = Order::query()
                ->with(['project', 'manifestItem.manifest'])
                ->where(function ($q) use ($awb) {
                    $q->where('order_number', $awb)
                        ->orWhere('awb_number', $awb)
                        ->orWhereHas('shipmentLogs', function ($sl) use ($awb) {
                            $sl->where('tracking_number', $awb);
                        });
                })
                ->first();

            if ($order === null) {
                return response()->json([
                    'success' => false,
                    'message' => "No order found with AWB/order number \"{$awb}\".",
                ], 422);
            }

            // Check if order is already manifested or completed
            if (in_array($order->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO'], true) || ($order->manifest_id && $order->manifestItem?->manifest?->status === 'manifested')) {
                $manifestNo = $order->manifest_id ? " (Manifest #{$order->manifest_id})" : '';

                return response()->json([
                    'success' => false,
                    'already_manifested' => true,
                    'order_number' => $order->order_number,
                    'awb_number' => $order->awb_number,
                    'message' => "Order #{$order->order_number} is already manifested{$manifestNo}.",
                ], 422);
            }

            // Ensure shipment is booked
            if (! in_array($order->shipment_status, ['booked', 'manifest_pending'], true)) {
                if ($order->shipment_status === 'cancelled') {
                    return response()->json([
                        'success' => false,
                        'message' => "Order #{$order->order_number} shipment is cancelled.",
                    ], 422);
                }

                return response()->json([
                    'success' => false,
                    'not_booked' => true,
                    'message' => "Order #{$order->order_number} must be booked before manifesting. Current status: ".ucfirst(str_replace('_', ' ', $order->shipment_status ?? 'not booked')).'.',
                ], 422);
            }

            // Reuse or create a draft manifest for this scan session
            if (! empty($validated['manifest_id'])) {
                $manifest = Manifest::query()->findOrFail($validated['manifest_id']);

                // Enforce project consistency for items in the same manifest
                if ($order->project_id !== $manifest->project_id) {
                    $manifestProjectName = $manifest->project?->name ?? 'Unknown';
                    $orderProjectName = $order->project?->name ?? 'Unknown';

                    return response()->json([
                        'success' => false,
                        'message' => "Order #{$order->order_number} belongs to project \"{$orderProjectName}\". This manifest is for project \"{$manifestProjectName}\".",
                    ], 422);
                }
            } else {
                $manifest = $this->manifestService->createDraft((int) $order->project_id);
            }

            $item = $this->manifestService->scan($manifest, $awb);

            return response()->json([
                'success' => true,
                'manifest_id' => $manifest->id,
                'item' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'awb_number' => $order->awb_number ?? $awb,
                    'courier_name' => $order->courier_name ?? '—',
                    'shipment_status' => $order->shipment_status,
                    'scanned_at' => $item->scanned_at->format('d M Y, H:i:s'),
                ],
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first();
            $isAlready = str_contains(strtolower($msg), 'already manifested');

            return response()->json([
                'success' => false,
                'already_manifested' => $isAlready,
                'message' => $msg,
            ], 422);
        }
    }

    /**
     * Finalize the manifest: mark all scanned orders as manifested.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'manifest_id' => ['required', 'integer', 'exists:manifests,id'],
        ]);

        try {
            $manifest = Manifest::query()->findOrFail($validated['manifest_id']);
            $this->manifestService->finalize($manifest);

            return redirect()
                ->route('manifest.show', $manifest)
                ->with('status', 'manifest-finalized');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * View a finalized manifest (print/handover report).
     */
    public function show(Manifest $manifest): View
    {
        $report = $this->manifestService->getReport($manifest);

        return view('manifest.show', $report);
    }

    /**
     * Manifest a single order individually.
     */
    public function manifestIndividual(Order $order): RedirectResponse
    {
        if ($order->shipment_status !== 'booked') {
            return back()->withErrors('Order must be in booked status to be marked as manifest pending.');
        }

        $before = $order->toArray();

        $order->forceFill([
            'shipment_status' => 'manifest_pending',
        ])->save();

        ShipmentStatus::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'status' => 'manifest_pending',
                'updated_by' => auth()->id(),
                'notes' => 'Marked as manifest pending',
            ]
        );

        ShipmentLog::create([
            'order_id' => $order->id,
            'shipment_status' => 'manifest_pending',
            'tracking_number' => $order->awb_number,
            'courier_name' => $order->courier_name,
            'remarks' => 'Order marked as manifest pending',
            'metadata' => [
                'user_id' => auth()->id(),
            ],
        ]);

        $this->activityLogger->record(
            module: Module::SHIPMENTS,
            action: 'manifest_pending',
            previousValue: $before,
            newValue: $order->fresh()->toArray(),
            status: 'success',
            metadata: [
                'order_id' => $order->id,
                'remarks' => 'Order marked as manifest pending',
            ]
        );

        return back()->with('status', 'manifest-pending-updated');
    }

    /**
     * Cancel a booking (revert to not_booked and clear AWB/Courier details).
     */
    public function cancelBookingIndividual(Request $request, Order $order): RedirectResponse
    {
        if (! in_array($order->shipment_status, ['booked', 'manifest_pending', 'manifested'])) {
            return back()->withErrors('Only booked, manifest pending, or manifested orders can have their booking cancelled.');
        }

        $reason = $request->input('reason');
        $before = $order->toArray();

        $latestLog = $order->latest_shipment_log;
        $courierName = $order->courier_name ?: ($latestLog?->courier_name ?? '');
        $awbToCancel = $order->awb_number ?: ($latestLog?->tracking_number ?? '');

        // ── Call Courier Cancellation API & Revert Maruti AWB Inventory ───────
        $cancelResult = $this->cancelCourierWaybill($order, $reason);

        if (! $cancelResult['success']) {
            return back()->withErrors('Cannot cancel shipment: '.($cancelResult['message'] ?? 'No booking found.'));
        }

        // Create ShipmentLog before status reset to record cancellation reason
        ShipmentLog::create([
            'order_id' => $order->id,
            'shipment_status' => 'cancelled',
            'tracking_number' => $awbToCancel,
            'courier_name' => $courierName,
            'cancel_reason' => $reason,
            'remarks' => 'Shipment booking cancelled. '.($reason ? 'Reason: '.$reason : ''),
            'metadata' => ['cancelled_by' => auth()->id()],
        ]);

        // Revert status, clear courier, shipment_id, and manifest_id
        $order->forceFill([
            'shipment_status' => 'cancelled',
            'printing_status' => 'cancelled',
            'courier_name' => null,
            'shipment_id' => null,
            'manifest_id' => null,
        ])->save();

        // Delete packaging status entries
        ShipmentStatus::query()->where('order_id', $order->id)->delete();

        // Delete manifest items
        ManifestItem::query()->where('order_id', $order->id)->delete();

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'cancel_booking',
            previousValue: $before,
            newValue: $order->fresh()->toArray(),
            status: 'success'
        );

        return back()->with('status', 'booking-cancelled');
    }

    /**
     * Bulk actions for manifesting, cancelling bookings, or exporting selected orders.
     */
    public function bulkAction(Request $request): RedirectResponse|StreamedResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', 'string', 'in:manifest,cancel_booking,export_selected'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['bulk_action'];

        if ($action === 'export_selected') {
            $ordersQuery = Order::query()->with(['project', 'latestShipmentLog'])->whereIn('id', $ids)->orderBy('updated_at', 'desc');

            $headers = [
                'Content-type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename=manifest_orders_export_'.date('Ymd_His').'.csv',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($ordersQuery) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, [
                    'Order Number',
                    'Project',
                    'Occasion',
                    'Customer Name',
                    'Customer Email',
                    'Customer Phone',
                    'Alternate Phone',
                    'Address Line 1',
                    'Address Line 2',
                    'Landmark',
                    'Shipping Address',
                    'City',
                    'Pincode',
                    'Order Date',
                    'Target Delivery Date',
                    'Ship By Date',
                    'Status',
                    'Label Status',
                    'Shipment Status',
                    'Courier Name',
                    'Shipment ID',
                    'Manifest ID',
                    'AWB Number',
                    'Amount',
                    'Shipping Cost',
                    'Length',
                    'Width',
                    'Height',
                    'Weight',
                ]);

                foreach ($ordersQuery->lazy(200) as $order) {
                    $targetDate = $order->effective_target_date ?: $order->dob;
                    $occCtx = $order->occasion_context;
                    $shippingCost = $order->shipping_cost > 0
                        ? $order->shipping_cost
                        : (isset($order->latestShipmentLog?->metadata['rate']) && is_numeric($order->latestShipmentLog->metadata['rate']) && $order->latestShipmentLog->metadata['rate'] > 0
                            ? (float) $order->latestShipmentLog->metadata['rate']
                            : ($order->shipping_cost ?? 0.00));

                    fputcsv($file, [
                        $order->order_number,
                        $order->project ? $order->project->name : 'N/A',
                        $order->project?->occasion ?: ($occCtx['label'] ?? 'N/A'),
                        $order->customer_name,
                        $order->customer_email,
                        $order->customer_phone,
                        $order->alternate_phone ?: '',
                        $order->address_line1 ?: '',
                        $order->address_line2 ?: '',
                        $order->landmark ?: '',
                        $order->formatted_shipping_address ?: $order->shipping_address ?: '',
                        $order->city,
                        $order->pincode,
                        $order->order_date ? $order->order_date->format('Y-m-d') : '',
                        $targetDate ? $targetDate->format('Y-m-d') : '',
                        $order->ship_by_date ? $order->ship_by_date->format('Y-m-d') : '',
                        $order->status,
                        $order->printing_status,
                        $order->shipment_status,
                        $order->courier_name ?: ($order->latest_shipment_log ? $order->latest_shipment_log->courier_name : 'N/A'),
                        $order->shipment_id ?: ($order->latest_shipment_log ? $order->latest_shipment_log->id : 'N/A'),
                        ($order->manifest_id && in_array($order->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO'], true)) ? $order->manifest_id : 'N/A',
                        $order->awb_number ?: ($order->latest_shipment_log ? $order->latest_shipment_log->tracking_number : 'N/A'),
                        $order->amount,
                        number_format((float) ($shippingCost ?? 0), 2, '.', ''),
                        $order->length,
                        $order->width,
                        $order->height,
                        $order->weight,
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        $successCount = 0;
        $errors = [];

        if ($action === 'manifest') {
            // Group by project_id so we don't mix projects in a single manifest
            $orders = Order::whereIn('id', $ids)->get()->groupBy('project_id');

            foreach ($orders as $projectId => $projectOrders) {
                try {
                    $manifest = $this->manifestService->createDraft((int) $projectId);
                    foreach ($projectOrders as $order) {
                        if (in_array($order->shipment_status, ['booked', 'manifest_pending'], true)) {
                            $this->manifestService->scan($manifest, $order->order_number);
                            $successCount++;
                        } else {
                            $errors[] = "Order #{$order->order_number}: Must be in booked status to be manifested.";
                        }
                    }

                    if ($manifest->items()->count() > 0) {
                        $this->manifestService->finalize($manifest);
                    } else {
                        $manifest->delete();
                    }
                } catch (\Exception $e) {
                    $errors[] = "Error creating manifest for project ID {$projectId}: ".$e->getMessage();
                }
            }
            $statusMsg = 'manifests-finalized';
        } else {
            // Cancel booking
            $reason = $request->input('reason');
            $orders = Order::whereIn('id', $ids)->get();
            foreach ($orders as $order) {
                if (in_array($order->shipment_status, ['booked', 'manifest_pending', 'manifested'])) {
                    $latestLog = $order->latest_shipment_log;
                    $courierName = $order->courier_name ?: ($latestLog?->courier_name ?? '');
                    $awbToCancel = $order->awb_number ?: ($latestLog?->tracking_number ?? '');

                    // ── Call Courier Cancellation API & Revert Maruti AWB Inventory ───────
                    $cancelResult = $this->cancelCourierWaybill($order, $reason);

                    if (! $cancelResult['success']) {
                        $errors[] = "Order #{$order->order_number}: Cannot cancel shipment - ".($cancelResult['message'] ?? 'No booking found.');

                        continue;
                    }

                    ShipmentLog::create([
                        'order_id' => $order->id,
                        'shipment_status' => 'cancelled',
                        'tracking_number' => $awbToCancel,
                        'courier_name' => $courierName,
                        'cancel_reason' => $reason,
                        'remarks' => 'Shipment booking cancelled. '.($reason ? 'Reason: '.$reason : ''),
                        'metadata' => ['cancelled_by' => auth()->id()],
                    ]);

                    $order->forceFill([
                        'shipment_status' => 'cancelled',
                        'printing_status' => 'cancelled',
                        'courier_name' => null,
                        'shipment_id' => null,
                        'manifest_id' => null,
                    ])->save();
                    ShipmentStatus::query()->where('order_id', $order->id)->delete();
                    ManifestItem::query()->where('order_id', $order->id)->delete();
                    $successCount++;
                } else {
                    $errors[] = "Order #{$order->order_number}: Only booked, pending, or manifested orders can be cancelled.";
                }
            }
            $statusMsg = 'booking-cancelled';
        }

        $redirect = back()->with('status', $statusMsg)->with('bulk_count', $successCount);
        if (! empty($errors)) {
            $redirect = $redirect->withErrors($errors);
        }

        return $redirect;
    }

    /**
     * Helper to invoke courier API cancellations (BlueDart, Shree Maruti, Shipmozo) and revert Maruti AWBs.
     */
    private function cancelCourierWaybill(Order $order, ?string $reason = null): array
    {
        $latestLog = $order->latest_shipment_log;
        $courierName = $order->courier_name ?: ($latestLog?->courier_name ?? '');
        $awbToCancel = $order->awb_number ?: ($latestLog?->tracking_number ?? '');

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
        $res = null;

        if (stripos($courierName, 'blue') !== false) {
            // Blue Dart Cancellation
            $partner = collect($partners)->first(fn ($p) => stripos($p['name'] ?? '', 'blue') !== false)
                    ?? collect($partners)->firstWhere('is_active', true);

            if ($partner && $awbToCancel) {
                $res = $this->blueDart->cancelWaybill($partner, $awbToCancel, $reason ?? 'Customer requested');
            }
        } elseif (stripos($courierName, 'maruti') !== false) {
            // Shree Maruti Cancellation
            $partner = collect($partners)->first(fn ($p) => stripos($p['name'] ?? '', 'maruti') !== false)
                    ?? collect($partners)->firstWhere('is_active', true)
                    ?? ['active_environment' => 'test'];

            if ($awbToCancel) {
                $res = $this->shreeMaruti->cancelWaybill($partner, $awbToCancel);
            }

            if (! $res || ($res['success'] ?? false)) {
                // Mark assigned Maruti AWB inventory record as cancelled upon cancellation
                MarutiAwb::where('order_id', $order->id)
                    ->orWhere('awb_number', $awbToCancel)
                    ->update([
                        'status' => 'cancelled',
                        'order_id' => $order->id,
                        'assigned_at' => now(),
                    ]);
            }
        } elseif (! empty($courierName) && (stripos($courierName, 'shipmozo') !== false || collect($partners)->firstWhere('is_active', true))) {
            // Shipmozo Cancellation
            $partner = collect($partners)->first(fn ($p) => stripos($p['name'] ?? '', 'shipmozo') !== false)
                    ?? collect($partners)->firstWhere('is_active', true);

            if ($partner) {
                $identifier = $order->order_number ?: $awbToCancel;
                if ($identifier) {
                    $res = $this->shipmozo->cancelWaybill($partner, (string) $identifier);
                }
            }
        }

        return $res ?? ['success' => true, 'message' => 'Shipment cancelled'];
    }
}
