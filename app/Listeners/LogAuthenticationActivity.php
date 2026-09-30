<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\Logging\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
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
        $key = 'login_'.$event->user->id;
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
            $key = 'logout_'.$event->user->id;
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
     * Register listeners.
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
        ];
    }
}
