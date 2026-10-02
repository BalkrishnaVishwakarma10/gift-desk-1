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

        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $handler = new BoundedLinesStreamHandler(
            stream: $path,
            level: $monologLevel,
            bubble: true,
            filePermission: 0666,
            useLocking: true,
            maxLines: $maxLines
        );

        return new Logger('laravel', [$handler]);
    }
}
