<?php

declare(strict_types=1);

namespace App\Services\Logging;

use App\Models\ActivityLog;

final class ActivityLogger
{
    public function record(
        string $module,
        string $action,
        array $previousValue = [],
        array $newValue = [],
        string $status = 'success',
        array $metadata = []
    ): ActivityLog {
        return ActivityLog::query()->create([
            'user_id' => auth()->id(),
            'module' => $module,
            'action' => $action,
            'previous_value' => $previousValue ?: null,
            'new_value' => $newValue ?: null,
            'ip_address' => request()->ip(),
            'status' => $status,
            'metadata' => $metadata ?: null,
        ]);
    }
}

