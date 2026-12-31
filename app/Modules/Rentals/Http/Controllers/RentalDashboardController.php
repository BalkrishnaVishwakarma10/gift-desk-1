<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalVisit;
use Illuminate\View\View;

final class RentalDashboardController extends Controller
{
    public function __invoke(): View
    {
        $overdueCount = RentalVisit::query()->overdue()->count();
        $unassignedCount = RentalVisit::query()
            ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
            ->whereNull('assigned_staff_id')
            ->count();

        $completedVisits = RentalVisit::query()
            ->where('status', RentalVisit::STATUS_COMPLETED)
            ->get(['plants_checked', 'plants_healthy', 'plants_replaced', 'checklist']);

        $damagedPlants = 0;
        $replacedPlants = 0;
        $damagedFlaggedVisits = 0;

        foreach ($completedVisits as $visit) {
            if ($visit->plants_checked !== null && $visit->plants_healthy !== null) {
                $damagedPlants += max(0, (int) $visit->plants_checked - (int) $visit->plants_healthy);
            }
            $replacedPlants += (int) ($visit->plants_replaced ?? 0);
            if (! empty($visit->checklist['damaged_plants_reported'])) {
                $damagedFlaggedVisits++;
            }
        }

        $kpis = [
            'active_sites' => RentalSite::query()->where('status', RentalSite::STATUS_ACTIVE)->count(),
            'prospect_sites' => RentalSite::query()->where('status', RentalSite::STATUS_PROSPECT)->count(),
            'total_plants' => (int) RentalSite::query()->where('status', RentalSite::STATUS_ACTIVE)->sum('total_plants'),
            'total_pots' => (int) RentalSite::query()->where('status', RentalSite::STATUS_ACTIVE)->sum('total_pots'),
            'monthly_rent' => (float) RentalSite::query()->where('status', RentalSite::STATUS_ACTIVE)->sum('monthly_rent'),
            'damaged_plants' => $damagedPlants,
            'replaced_plants' => $replacedPlants,
            'damaged_flagged_visits' => $damagedFlaggedVisits,
            'overdue_visits' => $overdueCount,
            'unassigned_visits' => $unassignedCount,
            'needs_attention' => RentalVisit::query()
                ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
                ->where(function ($q): void {
                    $q->whereNull('assigned_staff_id')
                        ->orWhereDate('scheduled_date', '<', today());
                })
                ->count(),
            'today_visits' => RentalVisit::query()->today()->count(),
        ];

        $todaySchedule = RentalVisit::query()
            ->with(['site', 'assignedStaff', 'replacementStaff'])
            ->today()
            ->orderBy('scheduled_time_slot')
            ->orderBy('id')
            ->limit(12)
            ->get();

        $actionQueue = RentalVisit::query()
            ->with(['site', 'assignedStaff'])
            ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
            ->where(function ($q): void {
                $q->whereNull('assigned_staff_id')
                    ->orWhereDate('scheduled_date', '<', today());
            })
            ->orderByRaw('CASE WHEN assigned_staff_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('scheduled_date')
            ->limit(8)
            ->get();

        $staffMembers = User::query()
            ->whereIn('role', [User::ROLE_FIELD_STAFF, User::ROLE_BACK_OFFICE, User::ROLE_ADMIN])
            ->orderByRaw("CASE WHEN role = 'field_staff' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $staffWorkload = User::query()
            ->where('role', User::ROLE_FIELD_STAFF)
            ->withCount([
                'assignedRentalVisits as today_count' => fn ($q) => $q->today(),
                'assignedRentalVisits as overdue_count' => fn ($q) => $q->overdue(),
                'assignedRentalVisits as done_month_count' => fn ($q) => $q
                    ->where('status', RentalVisit::STATUS_COMPLETED)
                    ->whereMonth('completed_at', now()->month)
                    ->whereYear('completed_at', now()->year),
            ])
            ->orderBy('name')
            ->get();

        $modalSites = RentalSite::query()
            ->orderBy('company_name')
            ->get(['id', 'site_code', 'company_name', 'site_name', 'assigned_staff_id']);

        return view('rentals::dashboard', compact(
            'kpis',
            'todaySchedule',
            'actionQueue',
            'staffMembers',
            'staffWorkload',
            'modalSites'
        ));
    }
}
