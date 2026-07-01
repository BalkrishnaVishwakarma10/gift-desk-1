<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\User;

interface AuthServiceInterface
{
    public function register(array $data): User;

    public function authenticate(string $email, string $password): User;

    public function logout(User $user): void;

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void;
}

