<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\RedirectResponse;

final class PasswordController extends Controller
{
    public function __construct(private readonly AuthServiceInterface $authService)
    {
    }

    public function edit()
    {
        return view('profile.edit');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->authService->updatePassword(
            $request->user(),
            $request->string('current_password')->toString(),
            $request->string('password')->toString()
        );

        return back()->with('status', 'password-updated');
    }
}

