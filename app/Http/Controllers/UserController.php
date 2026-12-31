<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class UserController extends Controller
{
    /**
     * List all users.
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->where('role', '!=', User::ROLE_FIELD_STAFF)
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
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('status'), function ($q) use ($request): void {
                if ($request->input('status') === 'active') {
                    $q->where('is_active', true);
                } elseif ($request->input('status') === 'inactive') {
                    $q->where('is_active', false);
                }
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Show create user form.
     */
    public function create(): View
    {
        $nextEmployeeId = User::generateEmployeeId();

        return view('users.create', compact('nextEmployeeId'));
    }

    /**
     * Store a new user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,back_office'],
            'address' => ['nullable', 'string', 'max:1000'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::query()->create([
            'employee_id' => User::generateEmployeeId(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'address' => $validated['address'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'joining_date' => $validated['joining_date'] ?? null,
            'emergency_contact' => $validated['emergency_contact'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('status', 'user-created');
    }

    /**
     * Show edit user form.
     */
    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update an existing user.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($request->input('form_section') === 'password') {
            $request->validate([
                'password' => ['required', 'confirmed', Password::min(8)],
            ]);

            $user->forceFill([
                'password' => Hash::make((string) $request->input('password')),
            ])->save();

            return redirect()->route('users.edit', $user)->with('status', 'password-updated');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,back_office'],
            'address' => ['nullable', 'string', 'max:1000'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'joining_date' => ['nullable', 'date'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! $user->employee_id) {
            $validated['employee_id'] = User::generateEmployeeId();
        }

        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = (bool) $validated['is_active'];
        } else {
            unset($validated['is_active']);
        }

        // Optionally update password if submitted on same form
        if ($request->filled('password')) {
            $request->validate([
                'password' => ['confirmed', Password::min(8)],
            ]);
            $validated['password'] = Hash::make($request->password);
        }

        $user->fill($validated)->save();

        return redirect()->route('users.index')->with('status', 'user-updated');
    }

    /**
     * Delete a user (soft delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('status', 'cannot-delete-self');
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', 'user-deleted');
    }
}
