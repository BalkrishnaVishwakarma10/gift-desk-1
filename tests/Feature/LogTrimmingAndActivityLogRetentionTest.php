<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Logging\BoundedLinesStreamHandler;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Logging\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class LogTrimmingAndActivityLogRetentionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);

        ActivityLog::query()->truncate();
    }

    public function test_log_trimmer_deletes_extra_lines_from_beginning_keeping_max_lines(): void
    {
        $tempLog = tempnam(sys_get_temp_dir(), 'laravel_log_test_');

        // Write 2500 numbered lines
        $lines = [];
        for ($i = 1; $i <= 2500; $i++) {
            $lines[] = "Line {$i}: This is a sample log entry";
        }
        file_put_contents($tempLog, implode("\n", $lines)."\n");

        $this->assertSame(2500, count(file($tempLog, FILE_IGNORE_NEW_LINES)));

        // Trim to 2000 lines
        $result = BoundedLinesStreamHandler::trimFileToMaxLines($tempLog, 2000);
        $this->assertTrue($result);

        $trimmedLines = file($tempLog, FILE_IGNORE_NEW_LINES);
        $this->assertCount(2000, $trimmedLines);

        // First line should be Line 501 (oldest 500 lines deleted from beginning)
        $this->assertSame('Line 501: This is a sample log entry', $trimmedLines[0]);
        // Last line should be Line 2500
        $this->assertSame('Line 2500: This is a sample log entry', $trimmedLines[1999]);

        @unlink($tempLog);
    }

    public function test_logs_trim_artisan_command_executes_successfully(): void
    {
        $this->artisan('logs:trim', ['--lines' => 2000])
            ->assertExitCode(0);
    }

    public function test_activity_logs_older_than_10_days_are_cleaned(): void
    {
        // 1. Create old log (15 days ago)
        $oldLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'create',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $oldLog->id)->update(['created_at' => now()->subDays(15)]);

        // 2. Create recent log (3 days ago)
        $recentLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'update',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $recentLog->id)->update(['created_at' => now()->subDays(3)]);

        // 3. Create today's log
        $todayLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'booking',
            'status' => 'success',
        ]);

        $this->assertSame(3, ActivityLog::query()->count());

        // Run cleanup
        $deleted = ActivityLogger::cleanOldLogs(10);
        $this->assertSame(1, $deleted);

        // Verify only recent and today's logs remain
        $this->assertDatabaseMissing('activity_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $recentLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $todayLog->id]);
    }

    public function test_activity_logs_clean_artisan_command_works(): void
    {
        $oldLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'users',
            'action' => 'login',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $oldLog->id)->update(['created_at' => now()->subDays(12)]);

        $this->artisan('activity-logs:clean', ['--days' => 10])
            ->expectsOutput('Cleaned 1 activity log record(s) older than 10 days.')
            ->assertExitCode(0);
    }
}
