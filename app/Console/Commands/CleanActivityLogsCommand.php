<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Logging\ActivityLogger;
use Illuminate\Console\Command;

final class CleanActivityLogsCommand extends Command
{
    protected $signature = 'activity-logs:clean {--days=10 : Number of days of activity logs to retain}';

    protected $description = 'Clean activity log records older than N days (default: 10 days)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $deleted = ActivityLogger::cleanOldLogs($days);

        $this->info("Cleaned {$deleted} activity log record(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
