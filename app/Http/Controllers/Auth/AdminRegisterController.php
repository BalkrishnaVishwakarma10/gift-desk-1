<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminRegisterRequest;
use App\Models\Warehouse;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Logging\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class AdminRegisterController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService,
        private readonly ActivityLogger $logger
    ) {
    }

    /**
     * Show the admin registration page only if a valid secret key is provided.
     */
    public function create(Request $request, ?string $secret = null): View
    {
        $providedSecret = $secret ?? $request->query('token') ?? $request->query('secret');
        $expectedSecret = (string) config('auth.admin_registration_secret');

        if (empty($expectedSecret) || empty($providedSecret) || ! hash_equals($expectedSecret, (string) $providedSecret)) {
            abort(404);
        }

        $warehouses = Warehouse::query()->orderBy('name')->get();

        return view('auth.admin-register', [
            'secret' => $providedSecret,
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Store a newly created administrator.
     */
    public function store(AdminRegisterRequest $request, ?string $secret = null): RedirectResponse
    {
        $validated = $request->validated();

        $user = $this->authService->register([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'admin',
            'phone' => $validated['phone'] ?? null,
            'warehouse' => $validated['warehouse'] ?? null,
        ]);

        $this->logger->record(
            module: 'auth',
            action: 'admin_registered',
            previousValue: [],
            newValue: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'admin',
            ],
            status: 'success',
            metadata: [
                'user_id' => $user->id,
                'registered_ip' => $request->ip(),
            ]
        );

        Auth::login($user);

        return redirect()->route('dashboard')->with('status', 'Administrator account created successfully! Welcome to GiftDesk.');
    }
}
