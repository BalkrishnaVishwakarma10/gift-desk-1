<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Logging\BoundedLinesStreamHandler;
use Illuminate\Console\Command;

final class TrimLogsCommand extends Command
{
    protected $signature = 'logs:trim {--lines=2000 : Maximum lines to keep in the log file}';

    protected $description = 'Trim the Laravel log file to maintain only the most recent N lines (FIFO deletion)';

    public function handle(): int
    {
        $maxLines = (int) $this->option('lines');
        $filePath = storage_path('logs/laravel.log');

        if (! file_exists($filePath)) {
            $this->info("Log file does not exist at [{$filePath}].");

            return self::SUCCESS;
        }

        $lineCountBefore = count(file($filePath, FILE_IGNORE_NEW_LINES) ?: []);

        if ($lineCountBefore <= $maxLines) {
            $this->info("Log file has {$lineCountBefore} lines (<= {$maxLines}). No trimming required.");

            return self::SUCCESS;
        }

        $trimmed = BoundedLinesStreamHandler::trimFileToMaxLines($filePath, $maxLines);

        if ($trimmed) {
            $removed = $lineCountBefore - $maxLines;
            $this->info("Successfully trimmed {$removed} oldest line(s). Log file now contains {$maxLines} lines.");
        } else {
            $this->warn("Could not trim log file at [{$filePath}]. Check file permissions.");
        }

        return self::SUCCESS;
    }
}
