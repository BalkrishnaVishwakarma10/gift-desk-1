<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Modules\Rentals\Http\Requests\StoreRentalSiteRequest;
use App\Modules\Rentals\Http\Requests\UpdateRentalSiteRequest;
use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalSiteTransaction;
use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Services\RentalVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RentalSiteController extends Controller
{
    public function __construct(private readonly RentalVisitService $service) {}

    public function index(Request $request): View
    {
        $query = RentalSite::query()
            ->with(['assignedStaff', 'project'])
            ->withCount([
                'visits',
                'visits as overdue_visits_count' => fn ($q) => $q->overdue(),
            ]);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('site_code', 'like', '%'.$term.'%')
                    ->orWhere('company_name', 'like', '%'.$term.'%')
                    ->orWhere('site_name', 'like', '%'.$term.'%')
                    ->orWhere('contact_name', 'like', '%'.$term.'%')
                    ->orWhere('contact_phone', 'like', '%'.$term.'%')
                    ->orWhere('city', 'like', '%'.$term.'%')
                    ->orWhereHas('assignedStaff', fn ($s) => $s->where('name', 'like', '%'.$term.'%')->orWhere('phone', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('area')) {
            $query->where('site_name', $request->input('area'));
        }

        if ($request->boolean('overdue')) {
            $query->whereHas('visits', fn ($q) => $q->overdue());
        }

        $sites = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        $summary = [
            'total_sites' => RentalSite::query()->count(),
            'active_sites' => RentalSite::query()->where('status', RentalSite::STATUS_ACTIVE)->count(),
            'completed_sites' => RentalSite::query()->where('status', RentalSite::STATUS_COMPLETED)->count(),
            'hold_sites' => RentalSite::query()->where('status', RentalSite::STATUS_HOLD)->count(),
            'cancelled_sites' => RentalSite::query()->where('status', RentalSite::STATUS_CANCELLED)->count(),
        ];

        $areas = RentalSite::query()
            ->whereNotNull('site_name')
            ->where('site_name', '!=', '')
            ->distinct()
            ->orderBy('site_name')
            ->pluck('site_name');

        return view('rentals::sites.index', compact('sites', 'summary', 'areas'));
    }

    public function create(): View
    {
        $site = new RentalSite([
            'status' => RentalSite::STATUS_PROSPECT,
            'visit_frequency' => RentalSite::FREQ_WEEKLY,
            'total_plants' => 0,
        ]);

        return view('rentals::sites.create', [
            'site' => $site,
            'staffMembers' => $this->staffList(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function store(StoreRentalSiteRequest $request): RedirectResponse
    {
        $site = $this->service->createSite(
            $request->validated(),
            $request->user(),
            $request->file('contract_doc')
        );

        return redirect()
            ->route('rentals.sites.show', $site)
            ->with('status', 'Rental site '.$site->site_code.' created successfully.');
    }

    public function show(Request $request, RentalSite $site): View
    {
        $site->load(['assignedStaff', 'project', 'creator']);

        $financial = $site->getFinancialBreakdown();

        $txTypeFilter = (string) $request->input('tx_type', '');
        $txCategoryFilter = (string) $request->input('tx_category', '');

        $transactions = $site->transactions()
            ->with('creator:id,name')
            ->when(in_array($txTypeFilter, [RentalSiteTransaction::TYPE_EXPENSE, RentalSiteTransaction::TYPE_INCOME], true), fn ($q) => $q->where('type', $txTypeFilter))
            ->when($txCategoryFilter !== '', fn ($q) => $q->where('category', $txCategoryFilter))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $visits = $site->visits()
            ->with(['assignedStaff', 'replacementStaff', 'completedBy', 'photos'])
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'visit_page')
            ->withQueryString();

        $staffMembers = $this->staffList();

        return view('rentals::sites.show', compact(
            'site',
            'financial',
            'transactions',
            'txTypeFilter',
            'txCategoryFilter',
            'visits',
            'staffMembers'
        ));
    }

    public function edit(RentalSite $site): View
    {
        return view('rentals::sites.edit', [
            'site' => $site,
            'staffMembers' => $this->staffList(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function update(UpdateRentalSiteRequest $request, RentalSite $site): RedirectResponse
    {
        $this->service->updateSite(
            $site,
            $request->validated(),
            $request->user(),
            $request->file('contract_doc')
        );

        return redirect()
            ->route('rentals.sites.show', $site)
            ->with('status', 'Rental site updated successfully.');
    }

    public function downloadContract(RentalSite $site): StreamedResponse
    {
        abort_unless(
            $site->contract_doc_path && Storage::disk('public')->exists($site->contract_doc_path),
            404,
            'Contract document not found.'
        );

        return Storage::disk('public')->response(
            $site->contract_doc_path,
            $site->contract_doc_name ?: basename($site->contract_doc_path)
        );
    }

    public function updateStatus(Request $request, RentalSite $site): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(RentalSite::STATUSES))],
        ]);

        $this->service->updateSite($site, ['status' => $validated['status']], $request->user());

        $label = RentalSite::STATUSES[$validated['status']] ?? ucfirst($validated['status']);

        return back()->with('status', "Site {$site->site_code} marked as {$label}.");
    }

    public function destroy(Request $request, RentalSite $site): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Only admins can delete rental sites.');

        $this->service->deleteSite($site, $request->user());

        return redirect()
            ->route('rentals.sites.index')
            ->with('status', 'Rental site deleted.');
    }

    private function staffList()
    {
        return User::query()
            ->whereIn('role', [User::ROLE_FIELD_STAFF, User::ROLE_BACK_OFFICE, User::ROLE_ADMIN])
            ->orderByRaw("CASE WHEN role = 'field_staff' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role']);
    }
}
