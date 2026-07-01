<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

final class NewPasswordController extends Controller
{
    public function create(string $token)
    {
        return view('auth.reset-password', compact('token'));
    }

    public function store()
    {
        return redirect()->route('login')->with('status', 'password-reset-complete');
    }
}

