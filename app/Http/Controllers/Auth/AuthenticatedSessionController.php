<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\RedirectResponse;

final class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuthServiceInterface $authService)
    {
    }

    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->authService->authenticate(
            $request->string('email')->toString(),
            $request->string('password')->toString()
        );

        return redirect()->route('dashboard');
    }

    public function destroy(): RedirectResponse
    {
        $this->authService->logout(auth()->user());

        return redirect()->route('login');
    }
}

