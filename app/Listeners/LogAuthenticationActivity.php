<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\Logging\ActivityLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

final class LogAuthenticationActivity
{
    private static array $logged = [];

    public function __construct(
        private readonly ActivityLogger $logger
    ) {}

    /**
     * Handle user login.
     */
    public function handleLogin(Login $event): void
    {
        $key = 'login_' . $event->user->id;
        if (isset(self::$logged[$key])) {
            return;
        }
        self::$logged[$key] = true;

        $this->logger->record(
            module: 'auth',
            action: 'login',
            previousValue: [],
            newValue: [],
            status: 'success',
            metadata: [
                'email' => $event->user->email,
                'user_id' => $event->user->id,
            ]
        );
    }

    /**
     * Handle user logout.
     */
    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $key = 'logout_' . $event->user->id;
            if (isset(self::$logged[$key])) {
                return;
            }
            self::$logged[$key] = true;

            $this->logger->record(
                module: 'auth',
                action: 'logout',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'email' => $event->user->email,
                    'user_id' => $event->user->id,
                ]
            );
        }
    }

    /**
     * Handle failed login.
     */
    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? 'unknown';
        $key = 'failed_' . $email;
        if (isset(self::$logged[$key])) {
            return;
        }
        self::$logged[$key] = true;

        $user = User::where('email', $email)->first();

        $this->logger->record(
            module: 'auth',
            action: 'login_failed',
            previousValue: [],
            newValue: [],
            status: 'failed',
            metadata: [
                'email' => $email,
                'user_id' => $user?->id,
                'reason' => 'Invalid credentials',
            ]
        );
    }

    /**
     * Register listeners.
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
        ];
    }
}
