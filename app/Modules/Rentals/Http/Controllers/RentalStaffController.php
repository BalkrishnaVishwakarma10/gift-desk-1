<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Rentals\Models\RentalVisit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class RentalStaffController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = $request->input('role', User::ROLE_FIELD_STAFF);

        $staff = User::query()
            ->when($roleFilter !== 'all', fn ($q) => $q->where('role', $roleFilter))
            ->withCount([
                'assignedRentalSites as sites_count',
                'assignedRentalVisits as today_count' => fn ($q) => $q->today(),
                'assignedRentalVisits as overdue_count' => fn ($q) => $q->overdue(),
                'assignedRentalVisits as done_month_count' => fn ($q) => $q
                    ->where('status', RentalVisit::STATUS_COMPLETED)
                    ->whereMonth('completed_at', now()->month)
                    ->whereYear('completed_at', now()->year),
            ])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = trim((string) $request->input('search'));
                $q->where(function ($inner) use ($term): void {
                    $inner->where('employee_id', 'like', '%'.$term.'%')
                        ->orWhere('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%')
                        ->orWhere('emergency_contact', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('status'), function ($q) use ($request): void {
                $status = $request->input('status');
                if ($status === 'active') {
                    $q->where('is_active', true);
                } elseif ($status === 'inactive') {
                    $q->where('is_active', false);
                }
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('rentals::staff.index', compact('staff', 'roleFilter'));
    }

    public function create(): View
    {
        $nextEmployeeId = User::generateEmployeeId();

        return view('rentals::staff.create', compact('nextEmployeeId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:field_staff,back_office,admin'],
            'address' => ['nullable', 'string', 'max:1000'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $employeeId = User::generateEmployeeId();

        User::query()->create([
            'employee_id' => $employeeId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'joining_date' => $validated['joining_date'] ?? null,
            'emergency_contact' => $validated['emergency_contact'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        $redirectParams = $validated['role'] === User::ROLE_FIELD_STAFF
            ? []
            : ['role' => $validated['role']];

        return redirect()
            ->route('rentals.staff.index', $redirectParams)
            ->with('status', "Staff member added ({$employeeId}).");
    }

    public function edit(User $staff): View
    {
        return view('rentals::staff.edit', compact('staff'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        if ($request->input('form_section') === 'password') {
            $request->validate([
                'password' => ['required', 'confirmed', Password::min(8)],
            ]);

            $staff->forceFill([
                'password' => Hash::make((string) $request->input('password')),
            ])->save();

            return redirect()
                ->route('rentals.staff.edit', $staff)
                ->with('status', 'Password updated.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$staff->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:field_staff,back_office,admin'],
            'address' => ['nullable', 'string', 'max:1000'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $staff->employee_id) {
            $validated['employee_id'] = User::generateEmployeeId();
        }

        $validated['is_active'] = (bool) $validated['is_active'];
        $staff->fill($validated)->save();

        $redirectParams = $validated['role'] === User::ROLE_FIELD_STAFF
            ? []
            : ['role' => $validated['role']];

        return redirect()
            ->route('rentals.staff.index', $redirectParams)
            ->with('status', 'Staff details updated.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        if ($staff->id === auth()->id()) {
            return back()->with('status', 'You cannot delete your own account.');
        }

        $staff->delete();

        return redirect()
            ->route('rentals.staff.index')
            ->with('status', 'Staff member deleted.');
    }
}
