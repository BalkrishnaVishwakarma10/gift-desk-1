<?php

declare(strict_types=1);

namespace App\Services\Logging;

use App\Models\ActivityLog;

final class ActivityLogger
{
    private static array $recorded = [];

    public function record(
        string $module,
        string $action,
        array $previousValue = [],
        array $newValue = [],
        string $status = 'success',
        array $metadata = []
    ): ?ActivityLog {
        // Censor passwords/remember_tokens if passed manually
        foreach (['password', 'remember_token'] as $hide) {
            if (array_key_exists($hide, $previousValue)) {
                $previousValue[$hide] = '[HIDDEN]';
            }
            if (array_key_exists($hide, $newValue)) {
                $newValue[$hide] = '[HIDDEN]';
            }
        }

        $targetId = $metadata['id'] ?? $newValue['id'] ?? $previousValue['id'] ?? null;
        if ($targetId !== null) {
            $metadata['record_id'] = $targetId;
            
            $key = $module . '_' . $action . '_' . $targetId;
            if (isset(self::$recorded[$key])) {
                return null;
            }
            self::$recorded[$key] = true;
        }

        $userId = auth()->id() ?: ($metadata['user_id'] ?? null);
        if (array_key_exists('user_id', $metadata)) {
            unset($metadata['user_id']);
        }
        if (array_key_exists('id', $metadata)) {
            unset($metadata['id']);
        }

        return ActivityLog::query()->create([
            'user_id' => $userId,
            'module' => $module,
            'action' => $action,
            'previous_value' => $previousValue ?: null,
            'new_value' => $newValue ?: null,
            'status' => $status,
            'metadata' => $metadata ?: null,
        ]);
    }
}

