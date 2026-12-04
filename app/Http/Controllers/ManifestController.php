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
use App\Models\Warehouse;
use App\Services\BlueDartService;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Services\Manifest\ManifestService;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use App\Support\CsvSanitizer;
use App\Support\Module;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
     * List all manifests.
     */
    public function index(Request $request): View
    {
        $activeProjectId = session('active_project_id');

        $baseQuery = Manifest::query()
            ->with(['project', 'creator', 'items.order'])
            ->withCount('items')
            ->when($activeProjectId, fn ($q) => $q->where('project_id', $activeProjectId))
            ->when($request->filled('courier'), function ($q) use ($request) {
                $courier = trim((string) $request->courier);
                $normalized = strtolower($courier);

                if (str_contains($normalized, 'blue') || str_contains($normalized, 'dart')) {
                    $q->where(function ($sub) {
                        $sub->where('courier_name', 'like', '%blue%')
                            ->orWhere('courier_name', 'like', '%dart%');
                    });
                } elseif (str_contains($normalized, 'maruti') || str_contains($normalized, 'shree')) {
                    $q->where(function ($sub) {
                        $sub->where('courier_name', 'like', '%maruti%')
                            ->orWhere('courier_name', 'like', '%shree%');
                    });
                } elseif (str_contains($normalized, 'mozo') || str_contains($normalized, 'shipmozo')) {
                    $q->where(function ($sub) {
                        $sub->where('courier_name', 'like', '%shipmozo%')
                            ->orWhere('courier_name', 'like', '%mozo%')
                            ->orWhere(function ($other) {
                                $other->whereNotNull('courier_name')
                                    ->where('courier_name', '!=', '')
                                    ->where('courier_name', 'not like', '%blue%')
                                    ->where('courier_name', 'not like', '%dart%')
                                    ->where('courier_name', 'not like', '%maruti%')
                                    ->where('courier_name', 'not like', '%shree%');
                            });
                    });
                } else {
                    $q->where('courier_name', 'like', '%'.$courier.'%');
                }
            })
            ->when($request->filled('from_date'), function ($q) use ($request) {
                $fromDate = $request->from_date;
                $q->where(function ($inner) use ($fromDate) {
                    $inner->whereDate('handover_at', '>=', $fromDate)
                        ->orWhere(function ($mQ) use ($fromDate) {
                            $mQ->whereNull('handover_at')->whereDate('manifested_at', '>=', $fromDate);
                        })
                        ->orWhere(function ($cQ) use ($fromDate) {
                            $cQ->whereNull('handover_at')->whereNull('manifested_at')->whereDate('created_at', '>=', $fromDate);
                        });
                });
            })
            ->when($request->filled('to_date'), function ($q) use ($request) {
                $toDate = $request->to_date;
                $q->where(function ($inner) use ($toDate) {
                    $inner->whereDate('handover_at', '<=', $toDate)
                        ->orWhere(function ($mQ) use ($toDate) {
                            $mQ->whereNull('handover_at')->whereDate('manifested_at', '<=', $toDate);
                        })
                        ->orWhere(function ($cQ) use ($toDate) {
                            $cQ->whereNull('handover_at')->whereNull('manifested_at')->whereDate('created_at', '<=', $toDate);
                        });
                });
            })
            ->when(! $request->filled('from_date') && ! $request->filled('to_date') && $request->filled('date'), function ($q) use ($request) {
                $date = $request->date;
                $q->where(function ($inner) use ($date) {
                    $inner->whereDate('handover_at', $date)
                        ->orWhereDate('manifested_at', $date)
                        ->orWhere(function ($fallback) use ($date) {
                            $fallback->whereNull('handover_at')
                                ->whereNull('manifested_at')
                                ->whereDate('created_at', $date);
                        });
                });
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $cleanId = preg_replace('/^mft-0*/i', '', $term);

                $q->where(function ($inner) use ($term, $cleanId) {
                    if (is_numeric($cleanId)) {
                        $inner->where('id', (int) $cleanId);
                    }
                    $inner->orWhere('courier_name', 'like', '%'.$term.'%')
                        ->orWhere('pickup_location', 'like', '%'.$term.'%')
                        ->orWhere('manager_name', 'like', '%'.$term.'%')
                        ->orWhereHas('creator', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', '%'.$term.'%')
                                ->orWhere('email', 'like', '%'.$term.'%');
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($term) {
                            $itemQuery->where('awb_number', 'like', '%'.$term.'%')
                                ->orWhereHas('order', function ($orderQuery) use ($term) {
                                    $orderQuery->where('order_number', 'like', '%'.$term.'%')
                                        ->orWhere('customer_name', 'like', '%'.$term.'%');
                                });
                        });
                });
            });

        $manifests = (clone $baseQuery)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $courierOptions = collect(['Blue Dart', 'Shipmozo', 'Shree Maruti']);

        return view('manifest.index', [
            'manifests' => $manifests,
            'couriers' => $courierOptions,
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
     * AJAX: look up an order by AWB/order number and validate it for manifesting.
     * Does not create a draft manifest in DB until handover is confirmed.
     */
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'awb' => ['required', 'string', 'max:100'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'manifest_id' => ['nullable', 'integer', 'exists:manifests,id'],
            'current_courier' => ['nullable', 'string', 'max:100'],
            'current_project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        try {
            $awb = trim($validated['awb']);

            // Locate order across all projects
            $order = Order::query()
                ->with(['project', 'manifestItem.manifest', 'latestShipmentLog'])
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

            $orderCourier = trim($order->courier_name ?: ($order->latestShipmentLog?->courier_name ?? ''));

            // Legacy / explicit draft manifest flow (if manifest_id is provided)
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

                $item = $this->manifestService->scan($manifest, $awb);

                return response()->json([
                    'success' => true,
                    'manifest_id' => $manifest->id,
                    'courier_name' => $manifest->courier_name ?: ($order->courier_name ?? '—'),
                    'item' => [
                        'id' => $order->id,
                        'project_id' => $order->project_id,
                        'order_number' => $order->order_number,
                        'customer_name' => $order->customer_name,
                        'awb_number' => $order->awb_number ?? $awb,
                        'courier_name' => $order->courier_name ?? '—',
                        'shipment_status' => $order->shipment_status,
                        'scanned_at' => $item->scanned_at->format('d M Y, H:i:s'),
                        'manifest_item_id' => $item->id,
                    ],
                ]);
            }

            // Normal UI scanning session (No draft manifest created in DB yet)
            $activeProjectId = $validated['current_project_id'] ?? $validated['project_id'] ?? null;
            if (! empty($activeProjectId) && (int) $order->project_id !== (int) $activeProjectId) {
                $currentProj = Project::find($activeProjectId);
                $currProjName = $currentProj?->name ?? 'Current Project';
                $orderProjName = $order->project?->name ?? 'Other Project';

                return response()->json([
                    'success' => false,
                    'message' => "Order #{$order->order_number} belongs to project \"{$orderProjName}\". This session is for project \"{$currProjName}\".",
                ], 422);
            }

            $currentCourier = $validated['current_courier'] ?? null;
            if (! empty($currentCourier) && ! empty($orderCourier)) {
                if (! ManifestService::areCouriersMatching($currentCourier, $orderCourier)) {
                    $currentCourierDisplay = ManifestService::getCanonicalCourierDisplay($currentCourier);

                    return response()->json([
                        'success' => false,
                        'courier_mismatch' => true,
                        'current_courier' => $currentCourierDisplay,
                        'scanned_courier' => $orderCourier,
                        'message' => "Currently you are scanning for {$currentCourierDisplay}. If you want to scan any other courier, you need to open a new manifest scan.",
                    ], 422);
                }
            }

            $resolvedCourier = ! empty($orderCourier)
                ? ManifestService::getCanonicalCourierDisplay($orderCourier)
                : ($currentCourier ?: ($order->courier_name ?? '—'));

            return response()->json([
                'success' => true,
                'manifest_id' => null,
                'project_id' => $order->project_id,
                'courier_name' => $resolvedCourier,
                'item' => [
                    'id' => $order->id,
                    'project_id' => $order->project_id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'awb_number' => $order->awb_number ?? $awb,
                    'courier_name' => $resolvedCourier,
                    'shipment_status' => $order->shipment_status,
                    'scanned_at' => now()->format('d M Y, H:i:s'),
                    'manifest_item_id' => null,
                ],
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first();
            $isAlready = str_contains(strtolower($msg), 'already manifested');
            $isCourierMismatch = str_contains(strtolower($msg), 'scanning for') || isset($e->errors()['courier']);

            $currentCourier = null;
            if ($isCourierMismatch && preg_match('/scanning for (.*?)\. If you want/i', $msg, $m)) {
                $currentCourier = trim($m[1]);
            }

            return response()->json([
                'success' => false,
                'already_manifested' => $isAlready,
                'courier_mismatch' => $isCourierMismatch,
                'current_courier' => $currentCourier,
                'message' => $msg,
            ], 422);
        }
    }

    /**
     * AJAX: Remove a scanned order item from a draft manifest.
     */
    public function removeItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'manifest_id' => ['required', 'integer', 'exists:manifests,id'],
            'order_id' => ['nullable', 'integer'],
            'awb' => ['nullable', 'string', 'max:100'],
        ]);

        $manifest = Manifest::query()->findOrFail($validated['manifest_id']);

        if (in_array($manifest->status, ['manifested', 'cancelled', 'in_transit', 'delivered', 'rto', 'RTO'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot remove items from a finalized or dispatched manifest.',
            ], 422);
        }

        $query = ManifestItem::query()->where('manifest_id', $manifest->id);
        if (! empty($validated['order_id'])) {
            $query->where('order_id', $validated['order_id']);
        } elseif (! empty($validated['awb'])) {
            $query->where('awb_number', $validated['awb']);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Order ID or AWB is required to remove an item.',
            ], 422);
        }

        $query->delete();

        $remainingCount = $manifest->items()->count();
        if ($remainingCount === 0) {
            $manifest->forceFill(['courier_name' => null])->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Item removed successfully.',
            'remaining_count' => $remainingCount,
            'courier_name' => $manifest->courier_name,
        ]);
    }

    /**
     * Finalize the manifest: create manifest entry and mark all scanned orders as manifested.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'manifest_id' => ['nullable', 'integer', 'exists:manifests,id'],
            'order_ids' => ['nullable', 'array'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        try {
            // Case 1: Created from scanned order_ids in client-side session
            if (! empty($validated['order_ids'])) {
                $orderIds = array_values(array_unique(array_filter($validated['order_ids'])));
                $orders = Order::query()->with(['project', 'latestShipmentLog'])->whereIn('id', $orderIds)->get();

                if ($orders->isEmpty()) {
                    return back()->withErrors(['manifest' => 'No orders selected for manifest.'])->withInput();
                }

                // Check none are already manifested
                $alreadyManifested = $orders->first(fn ($o) => in_array($o->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO'], true));
                if ($alreadyManifested) {
                    return back()->withErrors(['manifest' => "Order #{$alreadyManifested->order_number} is already manifested."])->withInput();
                }

                $firstOrder = $orders->first();
                $firstCourier = trim($firstOrder->courier_name ?: ($firstOrder->latestShipmentLog?->courier_name ?? ''));
                $canonicalCourier = ! empty($firstCourier) ? ManifestService::getCanonicalCourierDisplay($firstCourier) : null;

                $wh = Warehouse::where('is_default', true)->first() ?? Warehouse::first();
                $pickupLocation = $wh?->address_title ?: ($wh?->name ?: 'Plantsguru');

                $manifest = Manifest::query()->create([
                    'project_id' => $firstOrder->project_id,
                    'courier_name' => $canonicalCourier,
                    'pickup_location' => $pickupLocation,
                    'manager_name' => auth()->user()?->name ?? 'Manager',
                    'created_by' => auth()->id() ?? User::query()->first()?->id ?? 1,
                    'status' => 'pending',
                ]);

                foreach ($orders as $order) {
                    ManifestItem::query()->create([
                        'manifest_id' => $manifest->id,
                        'order_id' => $order->id,
                        'awb_number' => $order->awb_number ?: $order->order_number,
                        'scanned_at' => now(),
                    ]);
                }

                $this->manifestService->finalize($manifest);

                return redirect()
                    ->route('manifest.show', $manifest)
                    ->with('status', 'manifest-finalized');
            }

            // Case 2: Finalizing an existing draft manifest by ID
            if (! empty($validated['manifest_id'])) {
                $manifest = Manifest::query()->findOrFail($validated['manifest_id']);
                $this->manifestService->finalize($manifest);

                return redirect()
                    ->route('manifest.show', $manifest)
                    ->with('status', 'manifest-finalized');
            }

            return back()->withErrors(['manifest' => 'No orders or manifest specified to finalize.'])->withInput();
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
     * Download the standard A4 PDF Handover Receipt for a manifest.
     */
    public function downloadReceipt(Manifest $manifest): Response
    {
        @ini_set('pcre.jit', '0');

        $manifest->load(['items.order.project', 'project', 'creator']);
        $warehouse = Warehouse::where('is_default', true)->first() ?? Warehouse::first();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'sans-serif');

        $dompdf = new Dompdf($options);
        $html = view('manifest.pdf-receipt', [
            'manifest' => $manifest,
            'project' => $manifest->project,
            'creator' => $manifest->creator,
            'items' => $manifest->items,
            'warehouse' => $warehouse,
        ])->render();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = "Manifest-{$manifest->formatted_id}-Handover-Receipt.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Upload signed handover receipt copy (PDF, PNG, JPG).
     */
    public function uploadReceipt(Request $request, Manifest $manifest): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'receipt' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:20480'],
            'pickup_person_name' => ['nullable', 'string', 'max:150'],
            'pickup_person_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $file = $request->file('receipt');
        $ext = $file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $fileName = 'manifest_'.$manifest->id.'_signed_receipt_'.time().'.'.$ext;
        $path = $file->storeAs('documents/manifests', $fileName, 'local');

        $updateData = [
            'signed_receipt_path' => $path,
            'signed_receipt_name' => $originalName,
            'signed_receipt_uploaded_at' => now(),
        ];

        if ($request->filled('pickup_person_name')) {
            $updateData['pickup_person_name'] = $request->input('pickup_person_name');
        }
        if ($request->filled('pickup_person_phone')) {
            $updateData['pickup_person_phone'] = $request->input('pickup_person_phone');
        }
        if (! $manifest->handover_at) {
            $updateData['handover_at'] = now();
        }

        $manifest->update($updateData);
        $manifest->refresh();

        $this->activityLogger->record(
            module: Module::SHIPMENTS,
            action: 'upload_manifest_receipt',
            newValue: [
                'manifest_id' => $manifest->id,
                'file_name' => $originalName,
                'file_path' => $path,
            ],
            status: 'success'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Signed handover receipt uploaded successfully.',
                'manifest_id' => $manifest->id,
                'download_url' => route('manifest.download-uploaded-receipt', $manifest),
                'handover_date' => $manifest->handover_at ? $manifest->handover_at->format('d M Y') : now()->format('d M Y'),
                'handover_time' => $manifest->handover_at ? $manifest->handover_at->format('h:i A') : now()->format('h:i A'),
            ]);
        }

        return back()->with('status', 'receipt-uploaded');
    }

    /**
     * Download the uploaded signed handover receipt.
     */
    public function downloadUploadedReceipt(Manifest $manifest): BinaryFileResponse|RedirectResponse
    {
        if (empty($manifest->signed_receipt_path) || ! Storage::disk('local')->exists($manifest->signed_receipt_path)) {
            return back()->withErrors('Uploaded receipt file not found on server.');
        }

        $extension = pathinfo($manifest->signed_receipt_path, PATHINFO_EXTENSION);
        $downloadName = $manifest->signed_receipt_name ?: "Manifest-{$manifest->formatted_id}-Signed-Receipt.{$extension}";

        return response()->download(Storage::disk('local')->path($manifest->signed_receipt_path), $downloadName);
    }

    /**
     * Download AWB CSV report for a manifest.
     */
    public function downloadAwb(Manifest $manifest): StreamedResponse
    {
        $manifest->load(['items.order.project']);
        $filename = "Manifest-{$manifest->formatted_id}-AWB-Report.csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($manifest): void {
            $file = fopen('php://output', 'w');
            // UTF-8 BOM for Excel
            fputs($file, "\xEF\xBB\xBF");

            // CSV Header Row
            fputcsv($file, [
                'Manifest ID',
                'Shipment ID / Order No.',
                'AWB Number',
                'Courier Name',
                'Customer Name',
                'Destination City',
                'Destination Pincode',
                'Date Time',
                'Status',
            ]);

            $items = $manifest->items;
            foreach ($items as $item) {
                $order = $item->order;
                $rawAwb = trim((string) ($order?->awb_number ?: ($item->awb_number ?: '')));
                $awb = $rawAwb !== '' ? (is_numeric($rawAwb) ? '="' . $rawAwb . '"' : $rawAwb) : '';
                $orderNo = $order?->order_number ?? '';
                $courier = $order?->courier_name ?: ($manifest->courier_name ?: '');
                $customer = $order?->customer_name ?? '';
                $city = $order ? ($order->extracted_city ?: ($order->city ?: '')) : '';
                $pincode = $order ? ($order->extracted_pincode ?: ($order->pincode ?: '')) : '';
                $dateTime = ($item->scanned_at ?? $manifest->handover_at ?? $manifest->manifested_at ?? $manifest->created_at)->format('Y-m-d H:i:s');
                $status = ucfirst($order?->shipment_status ?? $manifest->status ?? 'Manifested');

                fputcsv($file, [
                    $manifest->formatted_id,
                    $orderNo,
                    $awb,
                    CsvSanitizer::sanitize($courier),
                    CsvSanitizer::sanitize($customer),
                    CsvSanitizer::sanitize($city),
                    CsvSanitizer::sanitize($pincode),
                    $dateTime,
                    CsvSanitizer::sanitize($status),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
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

        // Revert status, clear courier, shipment_id, manifest_id, ship_id, and reference_id
        $orderStatus = $order->status !== 'cancelled' ? 'pending' : 'cancelled';
        $order->forceFill([
            'status' => $orderStatus,
            'shipment_status' => 'cancelled',
            'printing_status' => 'cancelled',
            'shipping_cost' => 0.00,
            'courier_name' => null,
            'shipment_id' => null,
            'manifest_id' => null,
            'ship_id' => null,
            'reference_id' => null,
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
     * Bulk actions for manifesting or cancelling bookings.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', 'string', 'in:manifest,cancel_booking'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['bulk_action'];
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

                    $orderStatus = $order->status !== 'cancelled' ? 'pending' : 'cancelled';
                    $order->forceFill([
                        'status' => $orderStatus,
                        'shipment_status' => 'cancelled',
                        'printing_status' => 'cancelled',
                        'shipping_cost' => 0.00,
                        'courier_name' => null,
                        'shipment_id' => null,
                        'manifest_id' => null,
                        'ship_id' => null,
                        'reference_id' => null,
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

        $res = null;

        if (stripos($courierName, 'blue') !== false) {
            // Blue Dart Cancellation
            $partner = Setting::getCourierPartner('bluedart') ?? Setting::getActiveCourierPartner();

            if ($partner && $awbToCancel) {
                $res = $this->blueDart->cancelWaybill($partner, $awbToCancel, $reason ?? 'Customer requested');
            }
        } elseif (stripos($courierName, 'maruti') !== false) {
            // Shree Maruti Cancellation
            $partner = Setting::getCourierPartner('maruti')
                    ?? Setting::getActiveCourierPartner()
                    ?? ['active_environment' => config('app.courier_default_env', 'production')];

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
        } elseif (! empty($courierName)) {
            // Shipmozo Cancellation
            $partner = Setting::getCourierPartner('shipmozo') ?? Setting::getActiveCourierPartner();

            if ($partner) {
                $shipId = $order->ship_id;
                if (empty($shipId)) {
                    $shipmentLog = ShipmentLog::where('order_id', $order->id)
                        ->whereNotNull('metadata')
                        ->latest()
                        ->first();
                    $shipId = $shipmentLog?->metadata['ship_id'] ?? $shipmentLog?->metadata['shipmozo_order_id'] ?? null;
                }
                $identifier = $shipId ?: $order->order_number ?: $awbToCancel;
                if ($identifier) {
                    $res = $this->shipmozo->cancelWaybill($partner, (string) $identifier);
                }
            }
        }

        return $res ?? ['success' => true, 'message' => 'Shipment cancelled'];
    }
}
