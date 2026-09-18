<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\Level;
use Monolog\Logger;

class BoundedLogChannel
{
    /**
     * Create a custom Monolog instance.
     */
    public function __invoke(array $config): Logger
    {
        $levelStr = (string) ($config['level'] ?? 'debug');
        $monologLevel = Level::fromName(ucfirst($levelStr));
        $maxLines = (int) ($config['max_lines'] ?? 2000);
        $path = (string) ($config['path'] ?? storage_path('logs/laravel.log'));

        $handler = new BoundedLinesStreamHandler(
            stream: $path,
            level: $monologLevel,
            bubble: true,
            maxLines: $maxLines
        );

        return new Logger('laravel', [$handler]);
    }
}
