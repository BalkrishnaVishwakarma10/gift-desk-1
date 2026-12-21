<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\NormalizedShipmentStatus;
use App\Exceptions\OrderImportValidationException;
use App\Http\Requests\Order\ImportOrdersRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Services\Orders\OrderService;
use App\Support\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderServiceInterface $orders,
        private readonly DocumentServiceInterface $documents,
        private readonly ActivityLogger $activityLogger
    ) {}

    public function downloadSample(): StreamedResponse
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=sample_orders.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'order_number',
            'customer_name',
            'customer_phone',
            'alternate_phone',
            'address_line1',
            'address_line2',
            'landmark',
            'city',
            'pincode',
            'zone',
            'order_date',
            'target_date',
            'customer_email',
            'amount',
            'length',
            'width',
            'height',
            'weight',
            'billing_address',
            'notes',
        ];

        $sampleRow = [
            'ORD-00001',
            'John Doe',
            '9876543210',
            '9876543211',
            'Flat 402, Sunshine Heights',
            'MG Road, Sector 5',
            'Opp. City Mall',
            'Mumbai',
            '400001',
            'West',
            date('Y-m-d'),
            date('Y-m-d', strtotime('+10 days')),
            'johndoe@example.com',
            '250.00',
            '10.00',
            '10.00',
            '10.00',
            '500',
            'Flat 402, Sunshine Heights, MG Road, Sector 5',
            'Handle with care',
        ];

        $callback = function () use ($columns, $sampleRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, $sampleRow);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function index(Request $request): View
    {
        $filters = $request->only([
            'project_name',
            'printing_status',
            'printing_statuses',
            'shipment_status',
            'shipment_statuses',
            'courier_partner',
            'courier_name',
            'target_date_filter',
            'dob_filter',
            'search',
            'zone',
            'zones',
            'date',
            'order_date',
            'from_date',
            'to_date',
            'sort',
        ]);
        $activeProject = Project::activeFromSession();

        if ($activeProject) {
            $filters['project_id'] = $activeProject->id;
        } elseif ($request->filled('project_id')) {
            $filters['project_id'] = $request->input('project_id');
        }
        $perPage = (int) $request->input('per_page', 100);
        session(['orders_last_url' => $request->fullUrl()]);

        $availableZones = OrderService::availableZones();
        $availableCouriers = OrderService::availableCouriers();

        $baseCountQuery = Order::query()
            ->when($filters['project_id'] ?? null, fn ($q, $pId) => $q->where('project_id', $pId))
            ->when($filters['project_name'] ?? null, fn ($q, $name) => $q->whereHas('project', fn ($pq) => $pq->where('name', 'like', '%'.$name.'%')));

        $totalOrderCount = (clone $baseCountQuery)->count();

        $shipmentCountsRaw = (clone $baseCountQuery)
            ->selectRaw("
                SUM(CASE WHEN shipment_status = 'not_booked' OR shipment_status IS NULL OR shipment_status = '' THEN 1 ELSE 0 END) as `not_booked`,
                SUM(CASE WHEN shipment_status = 'booked' THEN 1 ELSE 0 END) as `booked`,
                SUM(CASE WHEN shipment_status = 'manifested' THEN 1 ELSE 0 END) as `manifested`,
                SUM(CASE WHEN shipment_status = 'in_transit' THEN 1 ELSE 0 END) as `in_transit`,
                SUM(CASE WHEN LOWER(shipment_status) = 'ofd' THEN 1 ELSE 0 END) as `ofd`,
                SUM(CASE WHEN shipment_status = 'delivered' THEN 1 ELSE 0 END) as `delivered`,
                SUM(CASE WHEN LOWER(shipment_status) = 'ndr' THEN 1 ELSE 0 END) as `ndr`,
                SUM(CASE WHEN LOWER(shipment_status) IN ('rto', 'rto_delivered') THEN 1 ELSE 0 END) as `rto`,
                SUM(CASE WHEN shipment_status = 'cancelled' THEN 1 ELSE 0 END) as `cancelled`,
                SUM(CASE WHEN is_stuck = 1 AND LOWER(shipment_status) IN ('in_transit', 'ofd', 'ndr', 'shipped') THEN 1 ELSE 0 END) as `no_movement`
            ")
            ->first();

        $shipmentStatusCounts = [
            'not_booked'  => (int) ($shipmentCountsRaw->not_booked ?? 0),
            'booked'      => (int) ($shipmentCountsRaw->booked ?? 0),
            'manifested'  => (int) ($shipmentCountsRaw->manifested ?? 0),
            'in_transit'  => (int) ($shipmentCountsRaw->in_transit ?? 0),
            'ofd'         => (int) ($shipmentCountsRaw->ofd ?? 0),
            'delivered'   => (int) ($shipmentCountsRaw->delivered ?? 0),
            'ndr'         => (int) ($shipmentCountsRaw->ndr ?? 0),
            'rto'         => (int) ($shipmentCountsRaw->rto ?? 0),
            'cancelled'   => (int) ($shipmentCountsRaw->cancelled ?? 0),
            'no_movement' => (int) ($shipmentCountsRaw->no_movement ?? 0),
        ];

        $labelCountsRaw = (clone $baseCountQuery)
            ->selectRaw("
                SUM(CASE WHEN printing_status = 'not_printed' OR printing_status IS NULL OR printing_status = '' THEN 1 ELSE 0 END) as `not_printed`,
                SUM(CASE WHEN printing_status = 'generated' THEN 1 ELSE 0 END) as `generated`,
                SUM(CASE WHEN printing_status = 'downloaded' THEN 1 ELSE 0 END) as `downloaded`,
                SUM(CASE WHEN printing_status = 'printed' THEN 1 ELSE 0 END) as `printed`
            ")
            ->first();

        $labelStatusCounts = [
            'not_printed' => (int) ($labelCountsRaw->not_printed ?? 0),
            'generated'   => (int) ($labelCountsRaw->generated ?? 0),
            'downloaded'  => (int) ($labelCountsRaw->downloaded ?? 0),
            'printed'     => (int) ($labelCountsRaw->printed ?? 0),
        ];

        return view('orders.index', [
            'orders' => $this->orders->paginate($filters, $perPage),
            'projects' => Project::query()->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'availableZones' => $availableZones,
            'availableCouriers' => $availableCouriers,
            'shipmentStatusCounts' => $shipmentStatusCounts,
            'labelStatusCounts' => $labelStatusCounts,
            'totalOrderCount' => $totalOrderCount,
            'deliveredPlantsCount' => $this->orders->deliveredPlantsCount($filters),
            'activeProject' => $activeProject,
        ]);
    }

    public function create(): View
    {
        return view('orders.create', [
            'projects' => Project::query()->orderBy('name')->get(),
            'activeProject' => Project::activeFromSession(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['project', 'items', 'rtoDecidedByUser', 'orderNotes.user', 'manifest.creator', 'manifestItem.manifest.creator']);

        // Fetch ShipmentLog entries
        $shipmentLogs = ShipmentLog::query()
            ->where('order_id', $order->id)
            ->get();
        $order->setRelation('shipmentLogs', $shipmentLogs);

        $isShipmentBooked = $shipmentLogs->isNotEmpty() || ! in_array($order->shipment_status, ['not_booked', null], true);

        // Load all users to resolve Gift Desk actor names
        $users = User::all()->keyBy('id');
        $resolveUserName = static fn (mixed $userId = null, ?string $fallbackName = null): ?string =>
            ($userId !== null && $userId !== '' && $users->has((int) $userId))
                ? $users->get((int) $userId)->name
                : (trim((string) ($fallbackName ?? '')) ?: null);

        // Preload order-related ActivityLogs
        $orderActivityLogs = ActivityLog::query()
            ->with('user')
            ->where(function ($query) use ($order) {
                $query->where('metadata->order_id', $order->id)
                    ->orWhere('new_value->id', $order->id)
                    ->orWhere('previous_value->id', $order->id);
            })
            ->get();

        $initialEvents = [];
        $actionEvents = [];
        $courierEvents = [];
        $seenKeys = [];

        // 1. Order Created / Imported lifecycle event
        if ($order->created_at || $order->order_date) {
            $createLog = $orderActivityLogs
                ->filter(fn ($l) => strtolower((string) $l->module) === 'orders' && in_array($l->action, ['create', 'import'], true))
                ->sortBy('created_at')
                ->first();

            if (! $createLog && $order->imported_from === 'csv') {
                $createLog = ActivityLog::query()
                    ->with('user')
                    ->whereIn('module', ['orders', 'Orders'])
                    ->where('action', 'import')
                    ->latest()
                    ->limit(50)
                    ->get()
                    ->first(function (ActivityLog $log) use ($order): bool {
                        $meta = is_array($log->metadata) ? $log->metadata : [];

                        return in_array((int) $order->id, array_map('intval', $meta['order_ids'] ?? []), true)
                            || in_array((string) $order->order_number, $meta['order_numbers'] ?? [], true);
                    });
            }

            // Sourced directly from orders table
            $createdDate = $order->created_at ?? ($order->order_date ? \Carbon\Carbon::parse($order->order_date) : ($createLog?->created_at ?? now()));
            $createdUser = $resolveUserName($createLog?->user_id, $createLog?->user?->name);
            $createAction = ($createLog && $createLog->action === 'import') || $order->imported_from === 'csv'
                ? 'Order Imported'
                : 'Order Created';

            $initialEvents[] = [
                'type' => 'lifecycle',
                'order_seq' => 1,
                'label' => $createAction,
                'action' => $createAction,
                'user' => $createdUser,
                'location' => $order->project?->name ?: ($order->city ?: 'System'),
                'timestamp' => $createdDate->toIso8601String(),
                'date' => $createdDate,
                'description' => "Order #{$order->order_number} created in system" . ($order->customer_name ? " for {$order->customer_name}" : ''),
                'details' => "Order #{$order->order_number} created in system",
                'status' => 'info',
            ];
        }

        $defaultWh = \App\Models\Warehouse::query()->where('is_default', true)->first() ?? \App\Models\Warehouse::query()->first();
        $warehouseLocation = $defaultWh?->address_title ?: ($defaultWh?->name ?: 'Plantsguru Warehouse');

        // 2. Shipment Booked event
        $bookingLog = $shipmentLogs->first(fn ($l) => $l->shipment_status === 'booked')
            ?? $shipmentLogs->sortBy('created_at')->first(fn ($l) => ! empty($l->tracking_number));

        $hasBooking = $bookingLog !== null
            || ! empty($order->awb_number)
            || in_array(strtolower((string) $order->shipment_status), ['booked', 'manifest_pending', 'manifested', 'shipped', 'in_transit', 'ofd', 'ndr', 'delivered', 'rto', 'rto_delivered', 'cancelled'], true);

        if ($hasBooking) {
            $bookingUserLog = $shipmentLogs
                ->where('shipment_status', 'booked')
                ->sortByDesc('id')
                ->first(fn ($l) => ! empty($l->metadata['booked_by']) || ! empty($l->metadata['user_id']) || ! empty($l->metadata['booked_by_name']))
                ?? $bookingLog;
            $bookingActLog = $orderActivityLogs->firstWhere('action', 'manual_booking');

            $bookingDate = $bookingLog?->created_at ?? ($order->shipped_at ?? $order->created_at);
            $bookingCourier = $order->courier_name ?: ($bookingLog?->courier_name ?: 'Courier');
            $bookingAwb = $order->awb_number ?: ($bookingLog?->tracking_number ?: '');
            $bookingUser = $resolveUserName(
                $bookingUserLog?->metadata['booked_by'] ?? $bookingUserLog?->metadata['user_id'] ?? $bookingActLog?->user_id,
                $bookingUserLog?->metadata['booked_by_name'] ?? $bookingActLog?->user?->name
            );

            $bookingDesc = "Shipment booked via {$bookingCourier}" . ($bookingAwb ? " (AWB: {$bookingAwb})" : '');
            $initialEvents[] = [
                'type' => 'lifecycle',
                'order_seq' => 2,
                'label' => 'Shipment Booked',
                'action' => 'Shipment Booked',
                'location' => $warehouseLocation,
                'timestamp' => $bookingDate?->toIso8601String(),
                'date' => $bookingDate,
                'description' => $bookingDesc,
                'details' => $bookingDesc,
                'status' => 'info',
                'user' => $bookingUser,
            ];
        }

        // 3. Shipment Manifested event (Single unique event showing actual manifest time)
        $manifestObj = $order->manifest ?: $order->manifestItem?->manifest;
        $manifestIdVal = $manifestObj?->id ?? $order->manifest_id;
        $manifestLocation = $manifestObj?->pickup_location ?: $warehouseLocation;
        $manifestLog = $shipmentLogs->first(fn ($l) => in_array($l->shipment_status, ['manifested', 'shipped'], true));
        $isManifested = $manifestObj !== null
            || ! empty($order->manifest_id)
            || $manifestLog !== null
            || in_array(strtolower((string) $order->shipment_status), ['manifested', 'shipped', 'in_transit', 'ofd', 'ndr', 'delivered', 'rto', 'rto_delivered'], true);

        if ($isManifested) {
            $actualManifestDate = $manifestObj?->manifested_at
                ?? $order->manifested_at_date
                ?? $manifestObj?->created_at
                ?? ($manifestLog?->created_at ?? ($order->shipped_at ?? $order->updated_at));

            $carbonManifestDate = $actualManifestDate instanceof \Carbon\CarbonInterface
                ? $actualManifestDate
                : ($actualManifestDate ? \Carbon\Carbon::parse($actualManifestDate) : now());

            $manifestUserLog = $shipmentLogs
                ->filter(fn ($l) => in_array($l->shipment_status, ['manifested', 'shipped'], true))
                ->sortByDesc('id')
                ->first(fn ($l) => ! empty($l->metadata['user_id']) || ! empty($l->metadata['created_by']))
                ?? $manifestLog;
            $manifestActLog = $orderActivityLogs->firstWhere('action', 'manifest_order');

            $manifestUser = $resolveUserName(
                $manifestUserLog?->metadata['user_id']
                    ?? $manifestUserLog?->metadata['created_by']
                    ?? $manifestActLog?->user_id
                    ?? $manifestObj?->created_by,
                $manifestActLog?->user?->name
                    ?? $manifestObj?->creator?->name
                    ?? (($manifestObj?->manager_name && $manifestObj->manager_name !== 'Manager') ? $manifestObj->manager_name : null)
            );

            $manifestCode = $manifestIdVal ? 'MFT-'.str_pad((string) $manifestIdVal, 4, '0', STR_PAD_LEFT) : '';
            $manifestIdRef = $manifestIdVal ? "Manifest #{$manifestIdVal}" : '';
            $manifestDesc = 'Shipment manifested and handed over to courier'.($manifestCode ? " ({$manifestCode}" . ($manifestIdRef ? " · {$manifestIdRef}" : '') . ")" : '');

            $initialEvents[] = [
                'type' => 'lifecycle',
                'order_seq' => 3,
                'label' => 'Shipment Manifested',
                'action' => 'Shipment Manifested',
                'location' => $manifestLocation,
                'timestamp' => $carbonManifestDate?->toIso8601String(),
                'date' => $carbonManifestDate,
                'description' => $manifestDesc,
                'details' => $manifestDesc,
                'status' => 'info',
                'user' => $manifestUser,
            ];
        }

        $hasReshipActivity = $orderActivityLogs->contains(fn ($l) => $l->action === 'rto_reship');

        // 4. Special internal Gift Desk shipment logs
        foreach ($shipmentLogs as $log) {
            $logStatus = strtolower((string) $log->shipment_status);
            if (in_array($logStatus, ['manifested', 'booked', 'shipped', 'draft'], true)) {
                continue;
            }
            if ($logStatus === 'rto_reship' && $hasReshipActivity) {
                continue;
            }

            $meta = is_array($log->metadata) ? $log->metadata : [];
            $isInternalAction = empty($log->awb_response)
                || in_array($logStatus, ['cancelled', 'lost', 'rto_reship', 'manifest_pending'], true)
                || ! empty($meta['user_id']);

            if ($isInternalAction) {
                $label = match ($logStatus) {
                    'manifest_pending' => 'Shipment Manifest Pending',
                    'cancelled' => 'Shipment Booking Cancelled',
                    'lost' => 'Shipment Marked as Lost',
                    'rto_delivered' => 'Shipment Marked as RTO Delivered',
                    default => 'Shipment ' . ucwords(str_replace('_', ' ', $logStatus)),
                };

                $fallbackActLog = match ($logStatus) {
                    'cancelled' => $orderActivityLogs->firstWhere('action', 'cancel_booking'),
                    'lost' => $orderActivityLogs->firstWhere('action', 'mark_shipment_lost'),
                    'rto_delivered' => $orderActivityLogs->firstWhere('action', 'mark_rto_delivered'),
                    'manifest_pending' => $orderActivityLogs->firstWhere('action', 'manifest_pending'),
                    default => null,
                };

                $logUser = $resolveUserName(
                    $meta['cancelled_by']
                        ?? $meta['marked_by']
                        ?? $meta['decided_by']
                        ?? $meta['user_id']
                        ?? $fallbackActLog?->user_id,
                    $meta['marked_by_name'] ?? $meta['decided_by_name'] ?? $fallbackActLog?->user?->name
                );

                $logDate = $log->created_at ?? now();
                $actionEvents[] = [
                    'type' => 'lifecycle',
                    'order_seq' => 4,
                    'label' => $label,
                    'action' => $label,
                    'location' => $warehouseLocation,
                    'timestamp' => $logDate->toIso8601String(),
                    'date' => $logDate,
                    'description' => $log->remarks ?: ($log->cancel_reason ? 'Reason: '.$log->cancel_reason : $label),
                    'details' => $log->remarks ?: $label,
                    'status' => in_array($logStatus, ['cancelled', 'lost', 'damaged'], true) ? 'danger' : 'info',
                    'user' => $logUser,
                ];
            }
        }

        // 5. Activity Logs for Manifest Cancellation or other Gift Desk special actions
        foreach ($orderActivityLogs as $actLog) {
            $actUser = $resolveUserName($actLog->user_id, $actLog->user?->name);

            if ($actLog->action === 'cancel_manifest') {
                $manifestId = $actLog->metadata['manifest_id'] ?? null;
                $actDesc = $actLog->metadata['remarks'] ?? ($manifestId ? "Manifest #{$manifestId} cancelled — reverted to booked" : 'Manifest cancelled');
                $actionEvents[] = [
                    'type' => 'activity',
                    'order_seq' => 5,
                    'label' => 'Manifest Cancelled',
                    'action' => 'Manifest Cancelled',
                    'location' => 'Warehouse',
                    'timestamp' => $actLog->created_at->toIso8601String(),
                    'date' => $actLog->created_at,
                    'description' => $actDesc,
                    'details' => $actDesc,
                    'status' => 'warning',
                    'user' => $actUser,
                ];
            } elseif ($actLog->action === 'incident_close') {
                $disposition = $actLog->metadata['disposition'] ?? ($order->rto_disposition ?? 'closed');
                $dispositionLabel = match ($disposition) {
                    'carrier_lost' => 'Carrier Lost / Written Off',
                    'restocked' => 'Restocked to Inventory',
                    'damaged' => 'Damaged / Discarded',
                    'customer_cancelled' => 'Customer Cancelled',
                    'project_completed' => 'Client Project Completed',
                    default => ucfirst(str_replace('_', ' ', (string) $disposition)),
                };
                $reasonNote = $order->rto_decision_notes ? "Reason: {$order->rto_decision_notes}" : "Disposition: {$dispositionLabel}";
                $actionEvents[] = [
                    'type' => 'activity',
                    'order_seq' => 10,
                    'label' => "Shipment Discarded ({$dispositionLabel})",
                    'action' => 'Shipment Discarded',
                    'location' => 'Warehouse',
                    'timestamp' => $actLog->created_at->toIso8601String(),
                    'date' => $actLog->created_at,
                    'description' => $reasonNote,
                    'details' => $reasonNote,
                    'status' => 'danger',
                    'user' => $actUser,
                ];
            } elseif ($actLog->action === 'rto_reship') {
                $actionEvents[] = [
                    'type' => 'activity',
                    'order_seq' => 10,
                    'label' => 'Order Queued for Reshipment',
                    'action' => 'Queued for Reshipment',
                    'location' => 'Warehouse',
                    'timestamp' => $actLog->created_at->toIso8601String(),
                    'date' => $actLog->created_at,
                    'description' => $order->rto_decision_notes ?: 'Order marked for reshipping.',
                    'details' => $order->rto_decision_notes ?: 'Order marked for reshipping.',
                    'status' => 'info',
                    'user' => $actUser,
                ];
            } elseif ($actLog->action === 'cancel_order') {
                $actionEvents[] = [
                    'type' => 'activity',
                    'order_seq' => 6,
                    'label' => 'Order Cancelled',
                    'action' => 'Order Cancelled',
                    'location' => $warehouseLocation,
                    'timestamp' => $actLog->created_at->toIso8601String(),
                    'date' => $actLog->created_at,
                    'description' => "Order #{$order->order_number} marked as cancelled",
                    'details' => "Order #{$order->order_number} marked as cancelled",
                    'status' => 'danger',
                    'user' => $actUser,
                ];
            }
        }

        // 6. Courier Tracking Events (Scans & Updates)
        $rawScanIndex = 0;
        foreach ($shipmentLogs as $log) {
            $raw = $log->awb_response;
            if (is_array($raw)) {
                $isShipmozo = isset($raw['data']['scan_detail'])
                    || isset($raw['data']['order_status'])
                    || stripos((string) ($log->courier_name ?? ''), 'mozo') !== false;

                // 1. Shree Maruti / Unified statuses format: data.statuses or statuses or events
                $statuses = $raw['data']['statuses']
                    ?? $raw['statuses']
                    ?? $raw['events']
                    ?? ($raw['data']['data']['statuses'] ?? null);

                if (is_array($statuses) && ! empty($statuses)) {
                    foreach ($statuses as $st) {
                        if (! is_array($st)) {
                            continue;
                        }
                        $rawScanIndex++;
                        $label = $st['label'] ?? $st['status'] ?? ($st['statusCode'] ?? 'Tracking Update');
                        $ts = $st['timestamp'] ?? ($st['status_date'] ?? ($st['date'] ?? null));
                        $location = $st['location'] ?? ($st['city'] ?? '');
                        $description = $st['description'] ?? ($st['status_remark'] ?? ($st['remark'] ?? ($st['status'] ?? '')));

                        $dateObj = null;
                        if (! empty($ts)) {
                            try {
                                if (is_string($ts) && (str_contains($ts, 'Z') || preg_match('/[+-]\d{2}:?\d{2}$/', $ts))) {
                                    $dateObj = \Carbon\Carbon::parse($ts)->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                                } else {
                                    $dateObj = \Carbon\Carbon::parse($ts);
                                }
                            } catch (\Throwable) {
                                $dateObj = $log->created_at;
                            }
                        } else {
                            $dateObj = $log->created_at;
                        }

                        $key = strtoupper((string) $label).'|'.($ts ?: ($dateObj ? $dateObj->toIso8601String() : '')).'|'.strtoupper((string) $location);
                        if (! isset($seenKeys[$key])) {
                            $seenKeys[$key] = true;
                            $statusCodeUpper = strtoupper(str_replace(' ', '_', (string) ($st['statusCode'] ?? $label)));
                            $statusBadge = match ($statusCodeUpper) {
                                'DELIVERED' => 'success',
                                'OUT_FOR_DELIVERY', 'OFD' => 'info',
                                'RTO', 'RTO_DELIVERED', 'CANCELLED', 'UNDELIVERED', 'NDR' => 'danger',
                                default => 'info',
                            };

                            $courierEvents[] = [
                                'type' => 'tracking_event',
                                'label' => $label,
                                'action' => $label,
                                'location' => $location,
                                'timestamp' => $dateObj ? $dateObj->toIso8601String() : $ts,
                                'date' => $dateObj,
                                'description' => $description,
                                'details' => $description,
                                'status' => $statusBadge,
                                'user' => $log->courier_name ?: 'Courier',
                                'raw_index' => $rawScanIndex,
                            ];
                        }
                    }
                }

                // 2. BlueDart / Shipmozo scans format
                $shipmentData = $raw['ShipmentData'] ?? null;
                if (is_array($shipmentData) && isset($shipmentData['Shipment'])) {
                    $shipmentData = is_array($shipmentData['Shipment']) && isset($shipmentData['Shipment'][0])
                        ? $shipmentData['Shipment'][0]
                        : $shipmentData['Shipment'];
                } elseif (is_array($shipmentData) && isset($shipmentData[0]) && is_array($shipmentData[0])) {
                    $shipmentData = $shipmentData[0];
                }

                $scans = $raw['scans']
                    ?? ($raw['data']['tracking']
                    ?? ($raw['data']['scans']
                    ?? ($raw['data']['scan_detail']
                    ?? ($raw['data']['scan_details']
                    ?? ($shipmentData['Scans']['ScanDetail'] ?? ($shipmentData['Scans'] ?? null))))));

                if (is_array($scans) && ! empty($scans)) {
                    // Normalise single item vs array
                    if (isset($scans['Scan']) || isset($scans['ScanDetail']) || isset($scans['status']) || isset($scans['activity'])) {
                        $scans = [$scans];
                    }
                    foreach ($scans as $item) {
                        $scan = is_array($item) && isset($item['ScanDetail']) && is_array($item['ScanDetail'])
                            ? $item['ScanDetail']
                            : $item;

                        if (! is_array($scan)) {
                            continue;
                        }
                        $rawScanIndex++;
                        $label = $scan['Scan'] ?? ($scan['status'] ?? ($scan['label'] ?? ($scan['scantype'] ?? ($scan['activity'] ?? 'Scan Update'))));
                        $scanDate = $scan['ScanDate'] ?? '';
                        $scanTime = $scan['ScanTime'] ?? '';
                        $ts = ! empty($scanDate) ? trim("{$scanDate} {$scanTime}") : ($scan['scan_date_time'] ?? ($scan['date'] ?? ($scan['timestamp'] ?? null)));
                        $location = $scan['ScannedLocation'] ?? ($scan['location'] ?? ($scan['scancity'] ?? ($scan['city'] ?? '')));
                        $description = $scan['Scan'] ?? ($scan['description'] ?? ($scan['scandetail'] ?? ($scan['remark'] ?? ($scan['activity'] ?? ($scan['status'] ?? '')))));

                        $dateObj = null;
                        if (! empty($ts)) {
                            try {
                                if ($isShipmozo && is_string($ts) && ! str_contains($ts, 'Z') && ! preg_match('/[+-]\d{2}:?\d{2}$/', $ts)) {
                                    $dateObj = \Carbon\Carbon::parse($ts, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                                } elseif (is_string($ts) && (str_contains($ts, 'Z') || preg_match('/[+-]\d{2}:?\d{2}$/', $ts))) {
                                    $dateObj = \Carbon\Carbon::parse($ts)->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                                } else {
                                    $dateObj = \Carbon\Carbon::parse($ts);
                                }
                            } catch (\Throwable) {
                                $dateObj = $log->created_at;
                            }
                        } else {
                            $dateObj = $log->created_at;
                        }

                        $key = strtoupper((string) $label).'|'.($ts ?: ($dateObj ? $dateObj->toIso8601String() : '')).'|'.strtoupper((string) $location);
                        if (! isset($seenKeys[$key])) {
                            $seenKeys[$key] = true;
                            $norm = NormalizedShipmentStatus::fromRawStatus((string) $label, $isShipmozo ? 'Shipmozo' : null);
                            $statusBadge = match ($norm) {
                                NormalizedShipmentStatus::DELIVERED => 'success',
                                NormalizedShipmentStatus::CANCELLED,
                                NormalizedShipmentStatus::RETURNED,
                                NormalizedShipmentStatus::UNDELIVERED,
                                NormalizedShipmentStatus::DELIVERY_ATTEMPTED,
                                NormalizedShipmentStatus::EXCEPTION,
                                NormalizedShipmentStatus::DELAYED => 'danger',
                                default => 'info',
                            };

                            $courierEvents[] = [
                                'type' => 'tracking_event',
                                'label' => $label,
                                'action' => $label,
                                'location' => $location,
                                'timestamp' => $dateObj ? $dateObj->toIso8601String() : $ts,
                                'date' => $dateObj,
                                'description' => $description,
                                'details' => $description,
                                'status' => $statusBadge,
                                'user' => $log->courier_name ?: 'Courier',
                                'raw_index' => $rawScanIndex,
                            ];
                        }
                    }
                }
            }
        }

        // 7. Combine tracking and action events (sorted by date/time descending)
        $actionAndTrackingEvents = array_merge($courierEvents, $actionEvents);

        usort($actionAndTrackingEvents, function ($a, $b) {
            $dateA = $a['date'] instanceof \Carbon\CarbonInterface ? $a['date'] : ($a['date'] ? \Carbon\Carbon::parse($a['date']) : null);
            $dateB = $b['date'] instanceof \Carbon\CarbonInterface ? $b['date'] : ($b['date'] ? \Carbon\Carbon::parse($b['date']) : null);

            if ($dateA && $dateB) {
                $cmp = $dateB <=> $dateA; // Descending: newest scan/action first
                if ($cmp !== 0) {
                    return $cmp;
                }
            } elseif ($dateA && ! $dateB) {
                return -1;
            } elseif (! $dateA && $dateB) {
                return 1;
            }

            // Tie breaker: preserve raw response order
            return ($a['raw_index'] ?? 0) <=> ($b['raw_index'] ?? 0);
        });

        // Initial lifecycle sequence: Order Created (1) -> Shipment Booked (2) -> Shipment Manifested (3)
        usort($initialEvents, function ($a, $b) {
            return ($a['order_seq'] ?? 99) <=> ($b['order_seq'] ?? 99);
        });

        // Top to bottom in UI:
        // [Latest action or courier event -> Earliest action or courier event]
        // [Shipment Manifested]
        // [Shipment Booked]
        // [Order Created] (Bottom-most event)
        $timeline = array_merge($actionAndTrackingEvents, array_reverse($initialEvents));

        return view('orders.show', compact('order', 'timeline'));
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

        $redirectUrl = session('orders_last_url') ?: route('orders.index');

        return redirect($redirectUrl)->with('status', 'order-updated');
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

    /**
     * Handle all bulk actions: delete, generate_labels, create_shipment,
     * download_labels, print_labels, export_selected.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', 'string', 'in:delete,generate_labels,create_shipment,download_labels,print_labels,export_selected'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['bulk_action'];
        $count = count($ids);

        switch ($action) {
            case 'export_selected':
                $ordersQuery = Order::query()->with(['project', 'latestShipmentLog'])->whereIn('id', $ids)->orderBy('order_date', 'desc');

                $headers = [
                    'Content-type' => 'text/csv',
                    'Content-Disposition' => 'attachment; filename=orders_export_'.date('Ymd_His').'.csv',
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
                        'Shipping Address',
                        'City',
                        'Pincode',
                        'Zone',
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
                        $targetDate = $order->effective_target_date;
                        $occCtx = $order->occasion_context;
                        $rawAwb = trim((string) ($order->awb_number ?: ($order->latest_shipment_log ? $order->latest_shipment_log->tracking_number : '')));
                        $awbValue = $rawAwb !== '' ? (is_numeric($rawAwb) ? '="' . $rawAwb . '"' : $rawAwb) : 'N/A';

                        fputcsv($file, [
                            $order->order_number,
                            CsvSanitizer::sanitize($order->project ? $order->project->name : 'N/A'),
                            CsvSanitizer::sanitize($order->project?->occasion ?: ($occCtx['label'] ?? 'N/A')),
                            CsvSanitizer::sanitize($order->customer_name),
                            CsvSanitizer::sanitize($order->customer_email),
                            CsvSanitizer::sanitize($order->customer_phone),
                            CsvSanitizer::sanitize($order->alternate_phone ?: ''),
                            CsvSanitizer::sanitize($order->formatted_shipping_address ?: $order->shipping_address ?: ''),
                            CsvSanitizer::sanitize($order->city),
                            CsvSanitizer::sanitize($order->pincode),
                            CsvSanitizer::sanitize($order->zone ?: ''),
                            $order->order_date ? $order->order_date->format('Y-m-d') : '',
                            $targetDate ? $targetDate->format('Y-m-d') : '',
                            $order->ship_by_date ? $order->ship_by_date->format('Y-m-d') : '',
                            $order->status,
                            $order->printing_status,
                            $order->shipment_status,
                            CsvSanitizer::sanitize($order->courier_name ?: ($order->latest_shipment_log ? $order->latest_shipment_log->courier_name : 'N/A')),
                            $order->shipment_id ?: ($order->latest_shipment_log ? $order->latest_shipment_log->id : 'N/A'),
                            ($order->manifest_id && in_array($order->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO', 'rto_delivered', 'RTO_DELIVERED'], true)) ? $order->manifest_id : 'N/A',
                            $awbValue,
                            $order->amount,
                            $order->shipping_cost,
                            $order->length,
                            $order->width,
                            $order->height,
                            $order->weight,
                        ]);
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, $headers);

            case 'delete':
                abort_unless(auth()->user()?->isAdmin(), 403, 'Unauthorized action. Admin privileges required.');

                $deleted = $this->orders->bulkDelete($ids);

                return back()
                    ->with('status', 'bulk-orders-deleted')
                    ->with('bulk_count', $deleted);

            case 'generate_labels':
                $results = $this->documents->bulkGenerateLabels($ids);
                $success = collect($results)->where('status', 'success')->count();
                $skipped = collect($results)->where('status', 'skipped')->count();

                return back()
                    ->with('status', 'bulk-labels-generated')
                    ->with('bulk_count', $success)
                    ->with('bulk_skipped', $skipped)
                    ->with('bulk_results', $results);

            case 'create_shipment':
                $unbookedIds = Order::query()
                    ->whereIn('id', $ids)
                    ->where(function ($q) {
                        $q->whereNull('shipment_status')
                            ->orWhereNotIn('shipment_status', ['booked', 'manifested', 'in_transit', 'delivered']);
                    })
                    ->pluck('id')
                    ->toArray();

                if (empty($unbookedIds)) {
                    return back()->with('error', 'Bulk shipment creation is only allowed for unbooked orders. Selected order(s) are already booked.');
                }

                $results = $this->documents->bulkCreateShipment($unbookedIds);
                $success = collect($results)->where('status', 'success')->count();
                $skipped = collect($results)->where('status', 'skipped')->count();

                return back()
                    ->with('status', 'bulk-shipment-created')
                    ->with('bulk_count', $success)
                    ->with('bulk_skipped', $skipped)
                    ->with('bulk_results', $results);

            case 'download_labels':
                // Automatically ensure labels exist for all requested orders
                $this->documents->bulkGenerateLabels($ids);

                Order::query()
                    ->whereIn('id', $ids)
                    ->where('printing_status', '!=', 'printed')
                    ->update(['printing_status' => 'downloaded']);

                $orders = Order::query()
                    ->with(['project', 'items', 'labels' => fn ($q) => $q->latest()->limit(1)])
                    ->whereIn('id', $ids)
                    ->get();

                $html = view('labels.sheet', [
                    'orders' => $orders,
                    'mode' => 'download_labels',
                ])->render();

                $filename = count($orders) === 1
                    ? 'shipping_label_'.($orders->first()->order_number ?? 'order').'.html'
                    : 'shipping_labels_'.count($orders).'_orders.html';

                return response($html, 200, [
                    'Content-Type' => 'text/html; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                    'Content-Length' => strlen($html),
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'Access-Control-Expose-Headers' => 'Content-Disposition',
                ]);

            case 'print_labels':
                // Check if any selected order is not yet downloaded
                $unDownloadedCount = Order::query()
                    ->whereIn('id', $ids)
                    ->whereNotIn('printing_status', ['downloaded', 'printed'])
                    ->count();

                if ($unDownloadedCount > 0) {
                    return back()->with('error', 'Shipping labels must be downloaded before printing. Please download labels first.');
                }

                session(['label_sheet_ids' => $ids, 'label_sheet_mode' => 'print_labels']);

                return back()
                    ->with('status', 'bulk-labels-ready')
                    ->with('bulk_count', count($ids))
                    ->with('label_sheet_ids', $ids)
                    ->with('label_sheet_mode', 'print_labels');
        }

        return back()->with('status', 'bulk-action-done')->with('bulk_count', $count);
    }

    /**
     * Render a printable / downloadable label sheet for selected orders.
     * Opened in a new browser tab by JS after bulk action completes.
     */
    public function bulkLabelSheet(Request $request): View|Response
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'mode' => ['required', 'string', 'in:download_labels,print_labels'],
        ]);

        // Automatically ensure labels exist for all requested orders
        $this->documents->bulkGenerateLabels($validated['ids']);

        $orders = Order::query()
            ->with(['project', 'items', 'labels' => fn ($q) => $q->latest()->limit(1)])
            ->whereIn('id', $validated['ids'])
            ->get();

        if ($validated['mode'] === 'download_labels') {
            Order::query()
                ->whereIn('id', $validated['ids'])
                ->where('printing_status', '!=', 'printed')
                ->update(['printing_status' => 'downloaded']);

            $html = view('labels.sheet', [
                'orders' => $orders,
                'mode' => 'download_labels',
            ])->render();

            $filename = count($orders) === 1
                ? 'shipping_label_'.($orders->first()->order_number ?? 'order').'.html'
                : 'shipping_labels_'.count($orders).'_orders.html';

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Content-Length' => strlen($html),
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Access-Control-Expose-Headers' => 'Content-Disposition',
            ]);
        }

        return view('labels.sheet', [
            'orders' => $orders,
            'mode' => $validated['mode'],
        ]);
    }

    /**
     * Mark selected orders as downloaded or printed after user confirmation/action.
     */
    public function bulkMarkPrinted(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'status' => ['nullable', 'string', 'in:not_printed,generated,downloaded,printed'],
        ]);

        $status = $validated['status'] ?? 'printed';

        $updatedCount = Order::query()
            ->whereIn('id', $validated['ids'])
            ->update(['printing_status' => $status]);

        return response()->json([
            'success' => true,
            'status' => $status,
            'updated_count' => $updatedCount,
            'message' => "Successfully marked {$updatedCount} order(s) as {$status}.",
        ]);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $orderNumber = trim((string) $request->query('order_number', ''));
        $ignoreId = $request->query('ignore_id');

        if ($orderNumber === '') {
            return response()->json(['exists' => false]);
        }

        $query = Order::query()
            ->with('project')
            ->where('order_number', $orderNumber);

        if (! empty($ignoreId)) {
            $query->where('id', '!=', (int) $ignoreId);
        }

        $existing = $query->first();

        if ($existing) {
            return response()->json([
                'exists' => true,
                'order' => [
                    'id' => $existing->id,
                    'order_number' => $existing->order_number,
                    'customer_name' => $existing->customer_name,
                    'project_name' => $existing->project ? $existing->project->name : 'N/A',
                    'order_date' => $existing->order_date ? $existing->order_date->format('Y-m-d') : null,
                    'status' => $existing->status,
                ],
            ]);
        }

        return response()->json(['exists' => false]);
    }

    public function import(ImportOrdersRequest $request): RedirectResponse
    {
        $filePath = $request->file('csv_file')->store('imports', 'local');
        $projectId = (int) $request->validated()['project_id'];

        try {
            $rows = $this->orders->importCsv($filePath);
        } catch (OrderImportValidationException $e) {
            $baseToken = date('Ymd_His').'_'.Str::random(8);
            $csvFileName = 'validation_errors_'.$baseToken.'.csv';
            $xlsxFileName = 'validation_errors_'.$baseToken.'.xlsx';

            $this->orders->generateErrorCsv($filePath, $e->getRowErrors(), $csvFileName);
            $this->orders->generateErrorSpreadsheet($filePath, $e->getRowErrors(), $xlsxFileName);
            Storage::disk('local')->delete($filePath);

            return back()
                ->withInput()
                ->with('validation_import_error', [
                    'errors' => $e->getRowErrors(),
                    'count' => $e->getErrorCount(),
                    'message' => $e->getMessage(),
                    'error_file_token' => $xlsxFileName,
                    'xlsx_token' => $xlsxFileName,
                    'csv_token' => $csvFileName,
                ])
                ->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            Storage::disk('local')->delete($filePath);
            throw $e;
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($filePath);

            return back()
                ->withInput()
                ->with('error', 'Failed to import CSV file: '.$e->getMessage());
        }

        $orderNumbers = $rows->pluck('order_number')
            ->filter()
            ->map(fn ($v) => trim((string) $v))
            ->values();

        // 1. Check for duplicates within the CSV file itself
        $fileDuplicates = $orderNumbers->duplicates()->unique()->values()->all();

        // 2. Check for duplicate order numbers that already exist in the database
        $dbDuplicates = Order::query()
            ->whereIn('order_number', $orderNumbers->unique())
            ->pluck('order_number')
            ->all();

        if (! empty($fileDuplicates) || ! empty($dbDuplicates)) {
            $dupErrors = [];
            foreach ($rows as $index => $row) {
                $rowNum = $index + 2; // line in CSV (index 0 is line 2)
                $ordNo = trim((string) ($row['order_number'] ?? ''));
                $reasons = [];
                if (in_array($ordNo, $dbDuplicates, true)) {
                    $reasons[] = "Order number '{$ordNo}' already exists in database.";
                }
                if (in_array($ordNo, $fileDuplicates, true)) {
                    $reasons[] = "Duplicate order number '{$ordNo}' found within CSV file.";
                }
                if (! empty($reasons)) {
                    $dupErrors[] = [
                        'row' => $rowNum,
                        'order_number' => $ordNo,
                        'errors' => $reasons,
                    ];
                }
            }

            $baseToken = date('Ymd_His').'_'.Str::random(8);
            $csvFileName = 'duplicate_errors_'.$baseToken.'.csv';
            $xlsxFileName = 'duplicate_errors_'.$baseToken.'.xlsx';

            $this->orders->generateErrorCsv($filePath, $dupErrors, $csvFileName);
            $this->orders->generateErrorSpreadsheet($filePath, $dupErrors, $xlsxFileName);
            Storage::disk('local')->delete($filePath);

            $allDuplicates = array_values(array_unique(array_merge($dbDuplicates, $fileDuplicates)));
            $count = count($allDuplicates);
            $msg = "Import cancelled: {$count} duplicate order number(s) detected.";

            return back()
                ->withInput()
                ->with('duplicate_import_error', [
                    'db_duplicates' => $dbDuplicates,
                    'file_duplicates' => $fileDuplicates,
                    'count' => $count,
                    'message' => $msg,
                    'error_file_token' => $xlsxFileName,
                    'xlsx_token' => $xlsxFileName,
                    'csv_token' => $csvFileName,
                ])
                ->with('error', $msg);
        }

        $originalFileName = $request->file('csv_file')->getClientOriginalName();
        $project = Project::query()->find($projectId);
        $projectName = $project?->name ?? "Project #{$projectId}";

        $importedOrderIds = [];
        ActivityLogger::withoutAuditing(function () use ($rows, $projectId, &$importedOrderIds): void {
            DB::transaction(function () use ($rows, $projectId, &$importedOrderIds): void {
                foreach ($rows as $row) {
                    $orderRecord = Order::query()->create([
                        'project_id' => $projectId,
                        'order_number' => $row['order_number'],
                        'customer_name' => $row['customer_name'],
                        'customer_email' => $row['customer_email'] ?? null,
                        'customer_phone' => $row['customer_phone'] ?? null,
                        'alternate_phone' => $row['alternate_phone'] ?? null,
                        'order_date' => $row['order_date'],
                        'target_date' => $row['target_date'] ?? $row['dob'] ?? null,
                        'dob' => $row['target_date'] ?? $row['dob'] ?? null,
                        'status' => $row['status'],
                        'shipment_status' => $row['shipment_status'],
                        'courier_name' => $row['courier_name'] ?? null,
                        'shipping_address' => $row['shipping_address'] ?? null,
                        'address_line1' => $row['address_line1'] ?? null,
                        'address_line2' => $row['address_line2'] ?? null,
                        'landmark' => $row['landmark'] ?? null,
                        'billing_address' => $row['billing_address'] ?? null,
                        'notes' => $row['notes'] ?? null,
                        'shipping_cost' => $row['shipping_cost'] ?? 0,
                        'amount' => $row['amount'] ?? 0,
                        'imported_from' => 'csv',
                        'length' => $row['length'] ?? 0,
                        'width' => $row['width'] ?? 0,
                        'height' => $row['height'] ?? 0,
                        'weight' => $row['weight'] ?? 0,
                        'city' => $row['city'] ?? null,
                        ...(Schema::hasColumn('orders', 'state') ? ['state' => $row['state'] ?? null] : []),
                        'pincode' => $row['pincode'] ?? null,
                        'zone' => $row['zone'] ?? null,
                    ]);

                    $orderRecord->ensureItemsSynced();
                    $importedOrderIds[] = $orderRecord->id;
                }
            });
        });

        $this->activityLogger->record(
            module: 'orders',
            action: 'import',
            previousValue: [],
            newValue: [],
            status: 'success',
            metadata: [
                'project_id' => $projectId,
                'project_name' => $projectName,
                'file_name' => $originalFileName,
                'imported_count' => $rows->count(),
                'order_ids' => $importedOrderIds,
                'order_numbers' => $orderNumbers->take(10)->all(),
                'summary' => "Imported {$rows->count()} orders for project '{$projectName}' from {$originalFileName}",
            ]
        );

        Storage::disk('local')->delete($filePath);

        return back()->with('status', 'orders-imported');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,confirmed,cancelled,completed'],
        ]);

        $this->orders->update($order, ['status' => $validated['status']]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $validated['status'],
                'message' => 'Order status updated successfully.',
            ]);
        }

        return back()->with('status', 'order-status-updated');
    }

    public function updateDimensions(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data = [
            'length' => ! empty($validated['length']) ? floatval($validated['length']) : 0.00,
            'width' => ! empty($validated['width']) ? floatval($validated['width']) : 0.00,
            'height' => ! empty($validated['height']) ? floatval($validated['height']) : 0.00,
            'weight' => ! empty($validated['weight']) ? floatval($validated['weight']) : 0.00,
        ];

        $this->orders->update($order, $data);

        $freshOrder = $order->fresh();

        return response()->json([
            'success' => true,
            'suggestion' => $freshOrder->best_courier_suggestion,
        ]);
    }

    public function getSuggestion(Order $order): JsonResponse
    {
        return response()->json([
            'success' => true,
            'suggestion' => $order->best_courier_suggestion,
        ]);
    }

    public function canPrint(Order $order): bool
    {
        return $this->orders->canGenerateDocuments($order);
    }

    public function shipmentForm(Order $order): View|RedirectResponse
    {
        if ($order->rto_decision === 'closed') {
            return redirect()->route('orders.show', $order)->withErrors('Cannot create shipment. This order shipment has been discarded / closed.');
        }

        $order->loadMissing(['items', 'project']);
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $resolvedBooking = $order->resolveBookingItemsAndPackSize();
        $items = $resolvedBooking['items'];
        $packSize = $resolvedBooking['box_pack_size'];
        $calculatedAmount = $resolvedBooking['amount'];

        // Try to parse pincode if order->pincode is empty
        $pincode = $order->extracted_pincode ?? $order->pincode;
        if (empty($pincode)) {
            $address = $order->shipping_address;
            if ($address && preg_match('/\b\d{6}\b/', $address, $matches)) {
                $pincode = $matches[0];
            }
        }

        return view('orders.shipment', compact('order', 'pincode', 'warehouses', 'items', 'packSize', 'calculatedAmount'));
    }

    public function bookShipment(Request $request, Order $order)
    {
        if ($order->rto_decision === 'closed') {
            return redirect()->route('orders.show', $order)->withErrors('Cannot create shipment. This order shipment has been discarded / closed.');
        }

        $validated = $request->validate([
            'length' => ['required', 'numeric', 'min:0.01'],
            'width' => ['required', 'numeric', 'min:0.01'],
            'height' => ['required', 'numeric', 'min:0.01'],
            'weight' => ['required', 'numeric', 'gt:100'],
            'courier_name' => ['required', 'string', 'in:Bluedart,Shipmozo'/* ,Shree Maruti */],
            'tracking_number' => ['required', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
        ]);

        // Save order updates
        $order->update([
            'length' => $validated['length'],
            'width' => $validated['width'],
            'height' => $validated['height'],
            'weight' => $validated['weight'],
            'courier_name' => $validated['courier_name'],
            'shipment_status' => 'booked',
            'pincode' => $validated['pincode'] ?: $order->pincode,
        ]);

        // Create ShipmentLog entry
        ShipmentLog::create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => $validated['tracking_number'],
            'courier_name' => $validated['courier_name'],
            'remarks' => 'Shipment booked.',
            'metadata' => [
                'pincode' => $validated['pincode'],
                'booked_by' => auth()->id(),
            ],
        ]);

        return view('orders.shipment_success', compact('order'));
    }

    public function manualBooking(Request $request, Order $order): JsonResponse
    {
        if ($order->rto_decision === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot book shipment. This order shipment has been discarded / closed.',
            ], 422);
        }

        $validated = $request->validate([
            'courier_name' => ['required', 'string', 'max:100'],
            'awb_number' => ['required', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'string', 'max:500'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'booking_date' => ['nullable', 'date'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'box_pack_size' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array'],
            'items.*.product_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.line_total' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        // Synchronize order items & recalculate total amount before logging/booking
        $requestedPackSize = ! empty($validated['box_pack_size']) ? (int) $validated['box_pack_size'] : null;
        $syncedItems = $order->syncBookingItems($requestedPackSize, $validated['items'] ?? null);
        $order->refresh();
        $effectivePackSize = $requestedPackSize ?? max(1, (int) ($syncedItems[0]['quantity'] ?? ($order->project?->box_pack_size ?? 1)));

        $courierName = trim($validated['courier_name']);
        $awbNumber = trim($validated['awb_number']);
        $bookingDate = ! empty($validated['booking_date']) ? $validated['booking_date'] : now()->toDateString();
        $shippingCost = isset($validated['shipping_cost']) && $validated['shipping_cost'] !== null
            ? round(floatval($validated['shipping_cost']), 2)
            : ($order->shipping_cost ? floatval($order->shipping_cost) : null);
        if ($shippingCost !== null) {
            $shippingCost = $order->calculateNewShippingCost($shippingCost);
        }
        $remarks = trim((string) ($validated['remarks'] ?? ''));

        $trackingUrl = $this->resolveTrackingUrl(
            $courierName,
            $awbNumber,
            $validated['tracking_url'] ?? null
        );

        // 1. Create ShipmentLog record
        $log = ShipmentLog::create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => $awbNumber,
            'courier_name' => $courierName,
            'remarks' => $remarks ?: 'Manually booked.',
            'pickup_date' => $bookingDate,
            'metadata' => [
                'manual' => true,
                'shipping_cost' => $shippingCost,
                'rate' => $shippingCost,
                'dimensions' => [
                    'length' => $validated['length'] ?? $order->length,
                    'width' => $validated['width'] ?? $order->width,
                    'height' => $validated['height'] ?? $order->height,
                ],
                'weight' => $validated['weight'] ?? $order->weight,
                'box_pack_size' => $effectivePackSize,
                'items' => $syncedItems,
                'order_amount' => floatval($order->amount),
                'booked_by' => auth()->id(),
                'booked_by_name' => auth()->user()?->name,
            ],
        ]);

        // 2. Update Order
        $newStatus = $order->status === 'pending' ? 'processing' : $order->status;
        $updateData = [
            'status' => $newStatus,
            'shipment_status' => 'booked',
            'courier_name' => $courierName,
            'awb_number' => $awbNumber,
            'tracking_url' => $trackingUrl,
            'shipment_id' => $log->id,
            'shipped_at' => $order->shipped_at ?: $bookingDate,
        ];

        if ($shippingCost !== null) {
            $updateData['shipping_cost'] = $shippingCost;
        }
        if (isset($validated['length']) && $validated['length'] !== null && floatval($validated['length']) > 0) {
            $updateData['length'] = floatval($validated['length']);
        }
        if (isset($validated['width']) && $validated['width'] !== null && floatval($validated['width']) > 0) {
            $updateData['width'] = floatval($validated['width']);
        }
        if (isset($validated['height']) && $validated['height'] !== null && floatval($validated['height']) > 0) {
            $updateData['height'] = floatval($validated['height']);
        }
        if (isset($validated['weight']) && $validated['weight'] !== null && floatval($validated['weight']) > 0) {
            $updateData['weight'] = floatval($validated['weight']);
        }

        $order->update($updateData);

        // 3. Record Activity Log without raw before/after field diff
        $this->activityLogger->record(
            module: 'orders',
            action: 'manual_booking',
            previousValue: [],
            newValue: [],
            status: 'success',
            metadata: [
                'order_id' => $order->id,
                'record_id' => $order->id,
                'record_name' => $order->order_number,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'courier_name' => $courierName,
                'awb_number' => $awbNumber,
                'tracking_url' => $trackingUrl,
                'shipping_cost' => $shippingCost !== null ? floatval($shippingCost) : 0,
                'booking_type' => 'Manual Booking',
                'booking_date' => $bookingDate,
                'weight' => $order->weight,
                'length' => $order->length,
                'width' => $order->width,
                'height' => $order->height,
                'summary' => "Manual booking for Order #{$order->order_number} ({$courierName} - AWB: {$awbNumber})",
            ]
        );

        $fresh = $order->fresh();

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->order_number} manually booked successfully.",
            'order' => [
                'id' => $fresh->id,
                'order_number' => $fresh->order_number,
                'status' => $fresh->status,
                'shipment_status' => $fresh->shipment_status,
                'courier_name' => $fresh->courier_name,
                'awb_number' => $fresh->awb_number,
                'tracking_url' => $fresh->tracking_url,
                'shipping_cost' => $fresh->shipping_cost,
                'length' => floatval($fresh->length),
                'width' => floatval($fresh->width),
                'height' => floatval($fresh->height),
                'weight' => floatval($fresh->weight),
                'amount' => floatval($fresh->amount),
                'box_pack_size' => $effectivePackSize,
                'items' => $syncedItems,
                'shipped_at' => $fresh->shipped_at ? $fresh->shipped_at->format('Y-m-d') : null,
            ],
        ]);
    }

    public function markShipmentLost(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $isBookedOrDispatched = ! empty($order->awb_number)
            || in_array(strtolower((string) $order->shipment_status), ['booked', 'manifest_pending', 'manifested', 'shipped', 'in_transit', 'ofd', 'ndr', 'exception', 'delayed'], true);

        if (! $isBookedOrDispatched || in_array(strtolower((string) $order->shipment_status), ['cancelled', 'not_booked'], true)) {
            return back()->withErrors('Only booked or in-transit shipments can be marked as lost.');
        }

        $reason = trim($validated['reason']);
        $userNote = trim($validated['note'] ?? '');
        $oldAwb = $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? 'N/A');
        $oldCourier = $order->courier_name ?: ($order->latest_shipment_log?->courier_name ?? 'N/A');
        $previousCost = (float) ($order->shipping_cost ?? 0);

        DB::transaction(function () use ($order, $reason, $userNote, $oldAwb, $oldCourier, $previousCost) {
            // 1. Create ShipmentLog with 'lost' status
            ShipmentLog::create([
                'order_id' => $order->id,
                'shipment_status' => 'lost',
                'tracking_number' => $oldAwb,
                'courier_name' => $oldCourier,
                'cancel_reason' => $reason,
                'remarks' => $userNote ? "Shipment marked as {$reason}. Note: {$userNote}" : "Shipment marked as {$reason}.",
                'metadata' => [
                    'lost_reason' => $reason,
                    'user_note' => $userNote,
                    'previous_shipping_cost' => $previousCost,
                    'marked_by' => auth()->id(),
                    'marked_by_name' => auth()->user()?->name,
                ],
            ]);

            // 2. Create OrderNote
            $courierVal = ($oldCourier && $oldCourier !== 'N/A') ? $oldCourier : '—';
            $awbVal = ($oldAwb && $oldAwb !== 'N/A') ? $oldAwb : '—';
            $noteVal = $userNote ? $userNote : '—';

            $noteContent = "Lost Shipment\n"
                . "Reason: {$reason}\n"
                . "Courier: {$courierVal}\n"
                . "AWB: {$awbVal}\n"
                . "Note: {$noteVal}";

            OrderNote::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'note' => $noteContent,
            ]);

            // 3. Reset shipment fields on Order, KEEPING shipping_cost intact
            $order->forceFill([
                'shipment_status' => 'not_booked',
                'printing_status' => 'not_printed',
                'awb_number' => null,
                'tracking_url' => null,
                'courier_name' => null,
                'manifest_id' => null,
                'shipment_id' => null,
                'ship_id' => null,
                'reference_id' => null,
                'is_stuck' => false,
                'stuck_reason' => null,
                'stuck_detected_at' => null,
                'current_location' => null,
                'last_movement_at' => null,
                'last_tracking_at' => null,
                'expected_delivery_at' => null,
                'normalized_shipment_status' => null,
                'movement_summary' => null,
            ])->save();

            // 4. Create ActivityLog via activityLogger without raw field diff
            $summaryText = "Shipment marked as lost for Order #{$order->order_number}";

            $this->activityLogger->record(
                module: 'orders',
                action: 'mark_shipment_lost',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'order_id' => $order->id,
                    'record_id' => $order->id,
                    'record_name' => $order->order_number,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'reason' => $reason,
                    'courier_name' => $oldCourier,
                    'awb_number' => $oldAwb,
                    'shipping_cost_retained' => $previousCost > 0 ? ('₹' . number_format($previousCost, 2)) : '₹0.00',
                    'user_note' => $userNote ?: null,
                    'new_shipment_status' => 'not_booked',
                    'summary' => $summaryText,
                ]
            );
        });

        return back()->with('success', "Shipment marked as {$reason}. Order #{$order->order_number} is now ready for re-booking.");
    }

    public function markRtoDelivered(
        Request $request,
        Order $order,
        ShipmentServiceInterface $shipmentService
    ): RedirectResponse {
        if (strtolower((string) $order->shipment_status) !== 'rto' || $order->isRtoDelivered() || $order->rto_decision === 'closed') {
            return back()->withErrors('Only active RTO in-transit orders can be marked as RTO Delivered.');
        }

        $awb = $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? '—');
        $courier = $order->courier_name ?: ($order->latest_shipment_log?->courier_name ?? '—');

        DB::transaction(function () use ($order, $shipmentService, $awb, $courier): void {
            $shipmentService->updateStatus(
                $order,
                'rto_delivered',
                'Manually marked as RTO Delivered (received at warehouse).'
            );

            $order->forceFill([
                'normalized_shipment_status' => NormalizedShipmentStatus::RETURNED->value,
                'is_stuck' => false,
                'stuck_reason' => null,
                'stuck_detected_at' => null,
            ])->save();

            OrderNote::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'note' => "Manually Marked as RTO Delivered\nCourier: {$courier}\nAWB: {$awb}\nStatus updated manually after warehouse receipt.",
            ]);

            $this->activityLogger->record(
                module: 'orders',
                action: 'mark_rto_delivered',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'courier_name' => $courier,
                    'awb_number' => $awb,
                    'summary' => "Manually marked RTO in-transit Order #{$order->order_number} as RTO Delivered.",
                ]
            );
        });

        if ($request->filled('redirect_to')) {
            return redirect((string) $request->input('redirect_to'))
                ->with('success', "Order #{$order->order_number} marked as RTO Delivered.");
        }

        return back()->with('success', "Order #{$order->order_number} marked as RTO Delivered.");
    }

    public function reshipRto(Request $request, Order $order): RedirectResponse
    {
        if (! $order->isRtoDelivered()) {
            return back()->withErrors('Only RTO Delivered orders can be reshipped.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldAwb = $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? 'N/A');
        $oldCourier = $order->courier_name ?: ($order->latest_shipment_log?->courier_name ?? 'N/A');
        $reason = trim($validated['reason']);
        $notes = trim($validated['notes'] ?? '');

        DB::transaction(function () use ($order, $validated, $oldAwb, $oldCourier, $reason, $notes) {
            // 1. Log previous shipment history before reset
            ShipmentLog::create([
                'order_id' => $order->id,
                'shipment_status' => 'rto_reship',
                'tracking_number' => $oldAwb,
                'courier_name' => $oldCourier,
                'remarks' => "RTO Reship initiated: {$reason}." . ($notes ? " Note: {$notes}" : ''),
                'metadata' => [
                    'previous_awb' => $oldAwb,
                    'previous_courier' => $oldCourier,
                    'reship_reason' => $reason,
                    'user_note' => $notes,
                    'decided_by' => auth()->id(),
                    'decided_by_name' => auth()->user()?->name,
                ],
            ]);

            // 2. Add OrderNote
            $noteText = "RTO Reship Initiated\n"
                . "Previous Courier: {$oldCourier}\n"
                . "Previous AWB: {$oldAwb}\n"
                . "Reason: {$reason}\n"
                . ($notes ? "Notes: {$notes}\n" : '')
                . "Destination: {$validated['customer_name']} ({$validated['customer_phone']}), {$validated['city']} - {$validated['pincode']}";

            OrderNote::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'note' => $noteText,
            ]);

            // 3. Update destination details and reset shipment state for rebooking
            $addressParts = array_filter([
                $validated['address_line1'],
                $validated['address_line2'] ?? null,
                ! empty($validated['landmark']) ? 'Landmark: '.$validated['landmark'] : null,
            ]);
            $shippingAddress = implode(', ', $addressParts);

            $order->forceFill([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'address_line1' => $validated['address_line1'],
                'address_line2' => $validated['address_line2'] ?? null,
                'landmark' => $validated['landmark'] ?? null,
                'shipping_address' => $shippingAddress ?: $order->shipping_address,
                'city' => $validated['city'],
                'pincode' => $validated['pincode'],
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'printing_status' => 'not_printed',
                'awb_number' => null,
                'tracking_url' => null,
                'courier_name' => null,
                'manifest_id' => null,
                'shipment_id' => null,
                'ship_id' => null,
                'reference_id' => null,
                'is_stuck' => false,
                'stuck_reason' => null,
                'stuck_detected_at' => null,
                'current_location' => null,
                'last_movement_at' => null,
                'last_tracking_at' => null,
                'expected_delivery_at' => null,
                'normalized_shipment_status' => null,
                'movement_summary' => null,
                'rto_decision' => 'reship',
                'rto_disposition' => 'reship_queued',
                'rto_decision_notes' => $notes ?: $reason,
                'rto_decided_at' => now(),
                'rto_decided_by' => auth()->id(),
                'reship_count' => ((int) $order->reship_count) + 1,
            ])->save();

            // 4. Activity Log
            $this->activityLogger->record(
                module: 'orders',
                action: 'rto_reship',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'reason' => $reason,
                    'summary' => "RTO Order #{$order->order_number} marked for reshipment (Cycle #{$order->reship_count}).",
                ]
            );
        });

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))
                ->with('success', "Order #{$order->order_number} has been queued for reshipment. You can now book a new courier.");
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "Order #{$order->order_number} has been queued for reshipment. You can now book a new courier.");
    }

    public function closeRto(Request $request, Order $order): RedirectResponse
    {
        $isEligible = $order->isRtoDelivered()
            || $order->hasLostShipment()
            || in_array(strtolower((string) $order->shipment_status), ['rto', 'lost', 'cancelled'], true);

        if (! $isEligible) {
            return back()->withErrors('Only RTO, Lost, or Cancelled incident orders can be closed.');
        }

        $validated = $request->validate([
            'disposition' => ['required', 'string', 'in:restocked,damaged,carrier_lost,customer_cancelled,project_completed,other'],
            'order_status' => ['required', 'string', 'in:completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposition = $validated['disposition'];
        $notes = trim($validated['notes'] ?? '');
        $status = $validated['order_status'];

        $dispositionLabel = match ($disposition) {
            'carrier_lost' => 'Carrier Lost / Written Off',
            'restocked' => 'Restocked to Inventory',
            'damaged' => 'Damaged / Discarded',
            'customer_cancelled' => 'Customer Cancelled',
            'project_completed' => 'Client Project Completed',
            default => 'Closed / Other',
        };

        DB::transaction(function () use ($order, $disposition, $notes, $status, $dispositionLabel) {
            // 1. OrderNote
            $noteText = "Incident Closed: {$dispositionLabel}\n"
                . "Order Status: " . ucfirst($status) . "\n"
                . ($notes ? "Notes: {$notes}" : '');

            OrderNote::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'note' => $noteText,
            ]);

            // 2. Update order
            $order->forceFill([
                'status' => $status,
                'rto_decision' => 'closed',
                'rto_disposition' => $disposition,
                'rto_decision_notes' => $notes ?: $dispositionLabel,
                'rto_decided_at' => now(),
                'rto_decided_by' => auth()->id(),
            ])->save();

            // 3. Activity Log
            $this->activityLogger->record(
                module: 'orders',
                action: 'incident_close',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'disposition' => $disposition,
                    'status' => $status,
                    'summary' => "Incident Order #{$order->order_number} closed with disposition: {$dispositionLabel}.",
                ]
            );
        });

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))
                ->with('success', "Order #{$order->order_number} has been closed ({$dispositionLabel}).");
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "Order #{$order->order_number} has been closed ({$dispositionLabel}).");
    }

    private function resolveTrackingUrl(string $courier, string $awb, ?string $providedUrl = null): string
    {
        if (! empty($providedUrl) && filter_var($providedUrl, FILTER_VALIDATE_URL)) {
            return $providedUrl;
        }

        $courierLower = strtolower(trim($courier));
        if (str_contains($courierLower, 'maruti') || str_contains($courierLower, 'shree')) {
            return "https://www.shreemaruticourier.com/track-consignment/?consignment_no={$awb}";
        }
        if (str_contains($courierLower, 'bluedart') || str_contains($courierLower, 'blue')) {
            return "https://www.bluedart.com/tracking?handler=tracking&awb={$awb}";
        }
        if (str_contains($courierLower, 'mozo') || str_contains($courierLower, 'shipmozo')) {
            return "https://shipmozo.com/track?awb={$awb}";
        }
        if (str_contains($courierLower, 'delhivery')) {
            return "https://www.delhivery.com/track/package/{$awb}";
        }

        return "https://www.google.com/search?q=track+package+{$awb}";
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $filters = [
            'from_date' => $request->input('start_date') ?: $request->input('from_date'),
            'to_date' => $request->input('end_date') ?: $request->input('to_date'),
            'project_ids' => $request->input('project_ids', $request->input('project_id')),
            'shipment_statuses' => $request->input('shipment_statuses', $request->input('shipment_status')),
            'order_statuses' => $request->input('order_statuses', $request->input('order_status')),
            'printing_statuses' => $request->input('printing_statuses', $request->input('printing_status')),
            'courier_partner' => $request->input('courier_partners', $request->input('courier_partner')),
            'zones' => $request->input('zones', $request->input('zone')),
        ];

        $query = $this->orders->filteredQuery($filters)
            ->with(['project', 'latestShipmentLog'])
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $allColumns = OrderService::EXPORT_COLUMNS;
        $requestedColumns = array_values(array_filter(
            (array) $request->input('columns', []),
            static fn ($col): bool => is_string($col) && array_key_exists($col, $allColumns)
        ));

        $selectedColumns = empty($requestedColumns)
            ? array_keys($allColumns)
            : array_values(array_intersect(array_keys($allColumns), $requestedColumns));

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=orders_report_'.date('Ymd_His').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query, $allColumns, $selectedColumns): void {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, array_map(static fn (string $col): string => $allColumns[$col], $selectedColumns));

            foreach ($query->lazy(200) as $order) {
                fputcsv($file, array_map(
                    fn (string $col): mixed => $this->resolveExportColumnValue($order, $col),
                    $selectedColumns
                ));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function resolveExportColumnValue(Order $order, string $column): mixed
    {
        $rawAwb = trim((string) ($order->awb_number ?: ($order->latest_shipment_log ? $order->latest_shipment_log->tracking_number : '')));
        $awbValue = $rawAwb !== '' ? (is_numeric($rawAwb) ? '="'.$rawAwb.'"' : $rawAwb) : 'N/A';

        return match ($column) {
            'order_number' => $order->order_number,
            'project' => CsvSanitizer::sanitize($order->project ? $order->project->name : 'N/A'),
            'customer_name' => CsvSanitizer::sanitize($order->customer_name),
            'customer_email' => CsvSanitizer::sanitize($order->customer_email),
            'customer_phone' => CsvSanitizer::sanitize($order->customer_phone),
            'alternate_phone' => CsvSanitizer::sanitize($order->alternate_phone ?: ''),
            'shipping_address' => CsvSanitizer::sanitize($order->formatted_shipping_address ?: $order->shipping_address ?: ''),
            'city' => CsvSanitizer::sanitize($order->city),
            'pincode' => CsvSanitizer::sanitize($order->pincode),
            'zone' => CsvSanitizer::sanitize($order->zone ?: ''),
            'order_date' => $order->order_date ? $order->order_date->format('Y-m-d') : '',
            'dob' => $order->dob ? $order->dob->format('Y-m-d') : '',
            'ship_by_date' => $order->ship_by_date ? $order->ship_by_date->format('Y-m-d') : '',
            'status' => $order->status,
            'printing_status' => $order->printing_status,
            'shipment_status' => $order->shipment_status,
            'courier_name' => CsvSanitizer::sanitize($order->courier_name ?: ($order->latest_shipment_log ? $order->latest_shipment_log->courier_name : 'N/A')),
            'shipment_id' => $order->shipment_id ?: ($order->latest_shipment_log ? $order->latest_shipment_log->id : 'N/A'),
            'manifest_id' => ($order->manifest_id && in_array($order->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO', 'rto_delivered', 'RTO_DELIVERED'], true)) ? $order->manifest_id : 'N/A',
            'awb_number' => $awbValue,
            'amount' => $order->amount,
            'shipping_cost' => $order->shipping_cost,
            'length' => $order->length,
            'width' => $order->width,
            'height' => $order->height,
            'weight' => $order->weight,
            default => '',
        };
    }

    public function downloadImportErrors(string $token): StreamedResponse|BinaryFileResponse|RedirectResponse
    {
        if (! preg_match('/^[a-zA-Z0-9_\-]+\.(csv|xlsx)$/', $token)) {
            abort(404, 'Invalid error file token.');
        }

        $relativePath = 'error_imports/'.$token;

        if (! Storage::disk('local')->exists($relativePath)) {
            return back()->with('error', 'The requested error file has expired or does not exist. Please re-upload your file.');
        }

        $extension = pathinfo($token, PATHINFO_EXTENSION);
        $mimeType = $extension === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8';

        return Storage::disk('local')->download(
            $relativePath,
            'orders_with_errors_'.date('Ymd_His').'.'.$extension,
            ['Content-Type' => $mimeType]
        );
    }

    public function refreshTracking(
        Request $request,
        ShipmentServiceInterface $shipmentService
    ): JsonResponse {
        $excludedStatuses = ['pending', 'not_booked', 'draft', 'booked', 'manifest_pending', 'delivered'];

        $activeProjectId = session('active_project_id') ?: ($request->filled('project_id') && $request->input('project_id') !== 'all' ? (int) $request->input('project_id') : null);

        $orders = Order::query()
            ->when($activeProjectId, fn ($q) => $q->where('project_id', $activeProjectId))
            ->where(function ($q) {
                $q->whereNotNull('awb_number')
                    ->orWhereHas('shipmentLogs', fn ($logQ) => $logQ->whereNotNull('tracking_number'));
            })
            ->whereNotIn('shipment_status', $excludedStatuses)
            ->get();

        $project = $activeProjectId ? Project::find($activeProjectId) : null;
        $projectName = $project?->name;

        $totalCount = $orders->count();

        if ($totalCount === 0) {
            $msg = $projectName
                ? "No eligible shipment orders found to refresh for '{$projectName}'."
                : 'No eligible shipment orders found to refresh.';

            return response()->json([
                'success' => true,
                'total' => 0,
                'updated' => 0,
                'message' => $msg,
            ]);
        }

        $updated = 0;
        $errors = 0;

        foreach ($orders as $order) {
            try {
                $oldStatus = $order->shipment_status;
                $newStatus = $shipmentService->syncTrackingStatus($order);

                if ($newStatus && $newStatus !== $oldStatus) {
                    $updated++;
                }
            } catch (\Throwable $e) {
                Log::error("Failed to refresh tracking for order #{$order->id}: {$e->getMessage()}");
                $errors++;
            }
        }

        $msg = $projectName
            ? "Refreshed {$totalCount} shipment order(s) for '{$projectName}'. {$updated} status(es) updated."
            : "Refreshed {$totalCount} shipment order(s). {$updated} status(es) updated.";

        return response()->json([
            'success' => true,
            'total' => $totalCount,
            'updated' => $updated,
            'errors' => $errors,
            'message' => $msg,
        ]);
    }
}
