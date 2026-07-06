<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Manifest;
use App\Models\Project;
use App\Services\Contracts\ManifestServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ManifestController extends Controller
{
    public function __construct(private readonly ManifestServiceInterface $manifestService)
    {
    }

    /**
     * List all past manifests (newest first).
     */
    public function index(Request $request): View
    {
        $manifests = Manifest::query()
            ->with(['project', 'creator'])
            ->withCount('items')
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->project_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('items.order', function ($orderQuery) use ($term) {
                        $orderQuery->where('order_number', 'like', '%' . $term . '%');
                    })->orWhereHas('items', function ($itemQuery) use ($term) {
                        $itemQuery->where('awb_number', 'like', '%' . $term . '%');
                    });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $baseQuery = Manifest::query()
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->project_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim($request->search);
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('items.order', function ($orderQuery) use ($term) {
                        $orderQuery->where('order_number', 'like', '%' . $term . '%');
                    })->orWhereHas('items', function ($itemQuery) use ($term) {
                        $itemQuery->where('awb_number', 'like', '%' . $term . '%');
                    });
                });
            });

        $counts = [
            'all'        => (clone $baseQuery)->count(),
            'pending'    => (clone $baseQuery)->where('status', 'pending')->count(),
            'manifested' => (clone $baseQuery)->where('status', 'manifested')->count(),
            'in_transit' => (clone $baseQuery)->where('status', 'in_transit')->count(),
            'delivered'  => (clone $baseQuery)->where('status', 'delivered')->count(),
            'RTO'        => (clone $baseQuery)->where('status', 'RTO')->count(),
            'cancelled'  => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        return view('manifest.index', [
            'manifests' => $manifests,
            'projects'  => Project::query()->orderBy('name')->get(),
            'counts'    => $counts,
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
            'awb'        => ['required', 'string', 'max:100'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'manifest_id' => ['nullable', 'integer', 'exists:manifests,id'],
        ]);

        try {
            // Reuse or create a draft manifest for this scan session
            if (!empty($validated['manifest_id'])) {
                $manifest = Manifest::query()->findOrFail($validated['manifest_id']);
            } else {
                $manifest = $this->manifestService->createDraft((int) $validated['project_id']);
            }

            $item = $this->manifestService->scan($manifest, trim($validated['awb']));
            $order = $item->order;

            return response()->json([
                'success'      => true,
                'manifest_id'  => $manifest->id,
                'item' => [
                    'id'              => $order->id,
                    'order_number'    => $order->order_number,
                    'customer_name'   => $order->customer_name,
                    'awb_number'      => $item->awb_number,
                    'courier_name'    => $order->courier_name ?? '—',
                    'packaging_status'=> $order->packaging_status,
                    'scanned_at'      => $item->scanned_at->format('d M Y, H:i:s'),
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }
    }

    /**
     * Finalize the manifest: mark all scanned orders as shipped.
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

    public function finalizeIndividual(Manifest $manifest): RedirectResponse
    {
        try {
            $this->manifestService->finalize($manifest);
            return back()->with('status', 'manifest-finalized');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    public function cancelIndividual(Manifest $manifest): RedirectResponse
    {
        try {
            $this->manifestService->cancel($manifest);
            return back()->with('status', 'manifest-cancelled');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'         => ['required', 'array', 'min:1'],
            'ids.*'       => ['integer', 'exists:manifests,id'],
            'bulk_action' => ['required', 'string', 'in:manifest,cancel'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['bulk_action'];
        $successCount = 0;
        $errors = [];

        foreach ($ids as $id) {
            try {
                $manifest = Manifest::findOrFail($id);
                if ($action === 'manifest') {
                    $this->manifestService->finalize($manifest);
                } else {
                    $this->manifestService->cancel($manifest);
                }
                $successCount++;
            } catch (ValidationException $e) {
                $errors[] = "Manifest MFT-" . str_pad((string)$id, 4, '0', STR_PAD_LEFT) . ": " . $e->getMessage();
            }
        }

        $statusMsg = $action === 'manifest' ? "manifests-finalized" : "manifests-cancelled";
        
        $redirect = back()->with('status', $statusMsg)->with('bulk_count', $successCount);
        if (!empty($errors)) {
            $redirect = $redirect->withErrors($errors);
        }
        return $redirect;
    }
}
