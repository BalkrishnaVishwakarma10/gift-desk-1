<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Rentals\Http\Requests\CompleteRentalVisitRequest;
use App\Modules\Rentals\Http\Requests\StoreRentalVisitRequest;
use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Services\RentalVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RentalVisitController extends Controller
{
    public function __construct(private readonly RentalVisitService $service) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->input('tab', 'all');

        $query = RentalVisit::query()->with(['site', 'assignedStaff', 'replacementStaff', 'completedBy'])->withCount('photos');

        match ($tab) {
            'unassigned' => $query
                ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
                ->whereNull('assigned_staff_id'),
            'today' => $query->today(),
            'overdue' => $query->overdue(),
            'upcoming' => $query->upcoming(),
            'completed' => $query->where('status', RentalVisit::STATUS_COMPLETED),
            'missed' => $query->where('status', RentalVisit::STATUS_MISSED),
            default => null,
        };

        if ($request->filled('visit_type')) {
            $query->where('visit_type', $request->input('visit_type'));
        }

        if ($request->filled('staff_id')) {
            $query->where('assigned_staff_id', (int) $request->input('staff_id'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->whereHas('site', function ($q) use ($term): void {
                $q->where('company_name', 'like', '%'.$term.'%')
                    ->orWhere('site_name', 'like', '%'.$term.'%')
                    ->orWhere('site_code', 'like', '%'.$term.'%');
            });
        }

        $visits = $tab === 'completed'
            ? $query->orderByDesc('completed_at')->paginate(20)->withQueryString()
            : $query->orderBy('scheduled_date')->orderByDesc('id')->paginate(20)->withQueryString();

        $counts = [
            'unassigned' => RentalVisit::query()
                ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
                ->whereNull('assigned_staff_id')
                ->count(),
            'today' => RentalVisit::query()->today()->count(),
            'overdue' => RentalVisit::query()->overdue()->count(),
            'upcoming' => RentalVisit::query()->upcoming()->count(),
            'completed' => RentalVisit::query()->where('status', RentalVisit::STATUS_COMPLETED)->count(),
        ];

        $staffMembers = $this->staffList();
        $modalSites = RentalSite::query()
            ->orderBy('company_name')
            ->get(['id', 'site_code', 'company_name', 'site_name', 'assigned_staff_id']);

        return view('rentals::visits.index', compact('visits', 'tab', 'counts', 'staffMembers', 'modalSites'));
    }

    public function myVisits(Request $request): View
    {
        $user = $request->user();

        $base = RentalVisit::query()
            ->with(['site', 'photos'])
            ->forStaff((int) $user->id);

        $overdueVisits = (clone $base)->overdue()->orderBy('scheduled_date')->get();
        $todayVisits = (clone $base)->today()->orderBy('id')->get();
        $upcomingVisits = (clone $base)->upcoming()->orderBy('scheduled_date')->limit(20)->get();
        $recentCompleted = (clone $base)
            ->where('status', RentalVisit::STATUS_COMPLETED)
            ->orderByDesc('completed_at')
            ->limit(10)
            ->get();

        return view('rentals::visits.my-visits', compact(
            'overdueVisits',
            'todayVisits',
            'upcomingVisits',
            'recentCompleted'
        ));
    }

    public function create(Request $request): View
    {
        $sites = RentalSite::query()->orderBy('company_name')->get(['id', 'site_code', 'company_name', 'site_name', 'assigned_staff_id', 'visit_frequency']);
        $selectedSiteId = $request->integer('site_id') ?: null;
        $selectedType = $request->input('visit_type', RentalVisit::TYPE_MAINTENANCE);
        $staffMembers = $this->staffList();

        return view('rentals::visits.create', compact('sites', 'selectedSiteId', 'selectedType', 'staffMembers'));
    }

    public function store(StoreRentalVisitRequest $request): RedirectResponse
    {
        $site = RentalSite::query()->findOrFail($request->integer('rental_site_id'));
        $visit = $this->service->scheduleVisit($site, $request->validated(), $request->user());

        if ($request->boolean('redirect_to_site')) {
            return redirect()
                ->route('rentals.sites.show', $site)
                ->with('status', 'Visit scheduled for '.$visit->scheduled_date->format('d M Y').'.');
        }

        return redirect()
            ->route('rentals.visits.show', $visit)
            ->with('status', 'Visit scheduled for '.$visit->scheduled_date->format('d M Y').'.');
    }

    public function generateSeries(Request $request, RentalSite $site): RedirectResponse
    {
        $validated = $request->validate([
            'visit_type' => ['required', 'in:'.implode(',', array_keys(RentalVisit::TYPES))],
            'assigned_staff_id' => ['nullable', 'exists:users,id'],
            'interval_days' => ['required', 'integer', 'min:1', 'max:365'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'scheduled_time_slot' => ['nullable', 'string', 'max:100'],
        ]);

        $count = $this->service->generateVisitSeries($site, $validated, $request->user());

        $message = $count > 0
            ? "Created {$count} visit(s) automatically (every {$validated['interval_days']} day(s))."
            : 'No new visits created — visits already exist on all those dates.';

        return redirect()
            ->route('rentals.sites.show', $site)
            ->with('status', $message);
    }

    public function show(Request $request, RentalVisit $visit): View
    {
        $this->authorizeVisitAccess($visit, $request->user());

        $visit->load(['site', 'assignedStaff', 'replacementStaff', 'completedBy', 'creator', 'nextVisit', 'photos.uploader']);

        return view('rentals::visits.show', compact('visit'));
    }

    public function completeForm(Request $request, RentalVisit $visit): View|RedirectResponse
    {
        $this->authorizeVisitAccess($visit, $request->user());

        if (! $visit->canBeCompleted()) {
            return redirect()
                ->route('rentals.visits.show', $visit)
                ->with('status', 'This visit is already '.$visit->status_label.'.');
        }

        $visit->load(['site', 'photos']);

        $suggestedNextDate = $visit->visit_type === RentalVisit::TYPE_MAINTENANCE
            ? $visit->site->calculateNextVisitDate(now())?->toDateString()
            : null;

        return view('rentals::visits.complete', compact('visit', 'suggestedNextDate'));
    }

    public function complete(CompleteRentalVisitRequest $request, RentalVisit $visit): RedirectResponse
    {
        if (! $visit->canBeCompleted()) {
            return redirect()
                ->route('rentals.visits.show', $visit)
                ->with('status', 'This visit cannot be completed in its current status.');
        }

        $photos = $request->file('photos', []);
        $categorizedPhotos = [
            'before' => $request->file('before_photos', []),
            'after' => $request->file('after_photos', []),
            'issue' => $request->file('issue_photos', []),
            'survey' => $request->file('survey_photos', []),
        ];
        $updated = $this->service->completeVisit(
            $visit,
            $request->validated(),
            is_array($photos) ? $photos : [],
            $request->user(),
            $categorizedPhotos
        );

        $message = 'Visit marked completed.';
        if ($updated->nextVisit) {
            $message .= ' Next visit scheduled for '.$updated->nextVisit->scheduled_date->format('d M Y').'.';
        }

        return redirect()
            ->route('rentals.visits.show', $updated)
            ->with('status', $message);
    }

    public function assignStaff(Request $request, RentalVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_staff_id' => ['nullable', 'exists:users,id'],
        ]);

        $staffId = $validated['assigned_staff_id'] ? (int) $validated['assigned_staff_id'] : null;
        $updated = $this->service->assignStaff($visit, $staffId, $request->user());

        $message = $updated->assignedStaff
            ? 'Assigned visit to '.$updated->assignedStaff->name.'.'
            : 'Visit unassigned.';

        return back()->with('status', $message);
    }

    public function assignAnother(Request $request, RentalVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'replacement_staff_id' => ['nullable', 'exists:users,id'],
            'replacement_staff_note' => ['nullable', 'string', 'max:255'],
        ]);

        $replacementId = ! empty($validated['replacement_staff_id'])
            ? (int) $validated['replacement_staff_id']
            : null;

        if ($replacementId !== null && $replacementId === (int) $visit->assigned_staff_id) {
            return back()->with('status', 'Selected staff is already the originally assigned staff.');
        }

        $updated = $this->service->assignReplacementStaff(
            $visit,
            $replacementId,
            $validated['replacement_staff_note'] ?? null,
            $request->user()
        );

        $message = $updated->replacementStaff
            ? 'Assigned '.$updated->replacementStaff->name.' as replacement staff (original staff unchanged).'
            : 'Replacement staff removed.';

        return back()->with('status', $message);
    }

    public function markDone(Request $request, RentalVisit $visit): RedirectResponse
    {
        if (! $visit->canBeCompleted()) {
            return back()->with('status', 'This visit is already '.$visit->status_label.'.');
        }

        $this->service->markDone($visit, $request->user());

        return back()->with('status', 'Visit marked as completed.');
    }

    public function markMissed(Request $request, RentalVisit $visit): RedirectResponse
    {
        $this->service->markMissed($visit, $request->user());

        return back()->with('status', 'Visit marked as missed.');
    }

    public function cancel(Request $request, RentalVisit $visit): RedirectResponse
    {
        $this->service->cancelVisit($visit, $request->user());

        return back()->with('status', 'Visit cancelled.');
    }

    public function destroy(Request $request, RentalVisit $visit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Only admins can delete visits.');

        $siteId = $visit->rental_site_id;
        $this->service->deleteVisit($visit, $request->user());

        return redirect()
            ->route('rentals.sites.show', $siteId)
            ->with('status', 'Visit deleted.');
    }

    private function authorizeVisitAccess(RentalVisit $visit, ?User $user): void
    {
        if (! $user) {
            abort(403);
        }

        if ($user->canManageOffice()) {
            return;
        }

        if ($user->isFieldStaff() && $visit->isAssignedTo($user)) {
            return;
        }

        abort(403, 'You do not have access to this visit.');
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
