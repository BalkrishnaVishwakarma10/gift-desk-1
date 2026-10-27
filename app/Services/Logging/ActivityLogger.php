<?php

declare(strict_types=1);

namespace App\Services\Logging;

use App\Models\ActivityLog;

final class ActivityLogger
{
    private static array $recorded = [];

    public static bool $auditingEnabled = true;

    public static function isAuditingEnabled(): bool
    {
        return self::$auditingEnabled;
    }

    public static function reset(): void
    {
        self::$recorded = [];
        self::$auditingEnabled = true;
    }

    public static function withoutAuditing(callable $callback): mixed
    {
        $previous = self::$auditingEnabled;
        self::$auditingEnabled = false;

        try {
            return $callback();
        } finally {
            self::$auditingEnabled = $previous;
        }
    }

    public function record(
        string $module,
        string $action,
        array $previousValue = [],
        array $newValue = [],
        string $status = 'success',
        array $metadata = []
    ): ?ActivityLog {
        // Censor passwords/remember_tokens/sensitive keys if passed manually
        $sensitiveKeys = ['password', 'remember_token', 'secret_key_prod', 'secret_key_beta', 'private_key'];
        foreach ($sensitiveKeys as $hide) {
            if (array_key_exists($hide, $previousValue)) {
                $previousValue[$hide] = ! empty($previousValue[$hide]) ? '[HIDDEN]' : '';
            }
            if (array_key_exists($hide, $newValue)) {
                $newValue[$hide] = ! empty($newValue[$hide]) ? '[HIDDEN]' : '';
            }
        }

        // For updates, prune unchanged attributes and noisy timestamps
        if ($action === 'update' || str_contains($action, 'update')) {
            $changedKeys = [];
            $allKeys = array_unique(array_merge(array_keys($previousValue), array_keys($newValue)));
            foreach ($allKeys as $k) {
                if (in_array($k, ['updated_at', 'created_at', 'deleted_at', 'remember_token'], true)) {
                    continue;
                }
                $prev = $previousValue[$k] ?? null;
                $next = $newValue[$k] ?? null;

                if ($prev === '[HIDDEN]' && $next === '[HIDDEN]') {
                    $changedKeys[] = $k;
                } elseif (json_encode($prev) !== json_encode($next)) {
                    $changedKeys[] = $k;
                }
            }

            if (! empty($changedKeys)) {
                $previousValue = array_intersect_key($previousValue, array_flip($changedKeys));
                $newValue = array_intersect_key($newValue, array_flip($changedKeys));
            }
        }

        $targetId = $metadata['id'] ?? $newValue['id'] ?? $previousValue['id'] ?? null;
        if ($targetId !== null) {
            $metadata['record_id'] = $targetId;

            $key = $module.'_'.$action.'_'.$targetId;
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

        if (empty($metadata['summary'])) {
            $metadata['summary'] = self::generateSummary($module, $action, $previousValue, $newValue, $metadata);
        }

        $ipAddress = null;
        try {
            $ipAddress = request()?->ip();
        } catch (\Throwable) {
            $ipAddress = null;
        }

        // Periodic automatic cleanup of records older than 60 days (2 months) (1 in 20 chance)
        if (random_int(1, 20) === 1) {
            self::cleanOldLogs(60);
        }

        return ActivityLog::query()->create([
            'user_id' => $userId,
            'module' => $module,
            'action' => $action,
            'previous_value' => $previousValue ?: null,
            'new_value' => $newValue ?: null,
            'ip_address' => $ipAddress,
            'status' => $status,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Purge activity logs older than N days (default: 60 days / 2 months).
     */
    public static function cleanOldLogs(int $days = 60): int
    {
        try {
            return (int) ActivityLog::withTrashed()
                ->where('created_at', '<=', now()->subDays($days))
                ->forceDelete();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function generateSummary(
        string $module,
        string $action,
        array $previousValue,
        array $newValue,
        array $metadata
    ): string {
        $recordName = $metadata['record_name'] ?? null;
        if (! $recordName) {
            $recordName = match ($module) {
                'orders' => $newValue['order_number'] ?? $previousValue['order_number'] ?? ($metadata['record_id'] ? 'Order #'.$metadata['record_id'] : null),
                'projects' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'users' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'manifests' => $metadata['record_id'] ? 'Manifest #'.$metadata['record_id'] : null,
                'warehouses' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'settings' => $newValue['key'] ?? $previousValue['key'] ?? null,
                default => null,
            };
        }

        $singularModule = rtrim(ucfirst($module), 's');
        if ($module === 'manifests') {
            $singularModule = 'Manifest';
        }

        return match ($action) {
            'import' => isset($metadata['imported_count'])
                ? "Imported {$metadata['imported_count']} orders".(isset($metadata['project_name']) ? " for project '{$metadata['project_name']}'" : '')
                : "Imported records for {$singularModule}",
            'login' => 'User signed in successfully',
            'logout' => 'User signed out',
            'login_failed' => 'Failed sign-in attempt'.(isset($metadata['email']) ? " for {$metadata['email']}" : ''),
            'create' => "Created new {$singularModule}".($recordName ? " '{$recordName}'" : ''),
            'delete' => isset($metadata['deleted_count']) && (int) $metadata['deleted_count'] > 1
                ? "Deleted {$metadata['deleted_count']} {$module}".(! empty($metadata['order_numbers']) ? ' ('.implode(', ', array_slice($metadata['order_numbers'], 0, 3)).(count($metadata['order_numbers']) > 3 ? '...' : '').')' : '')
                : "Deleted {$singularModule}".($recordName ? " '{$recordName}'" : ''),
            'update' => self::buildUpdateSummary($singularModule, $recordName, $previousValue, $newValue),
            'booking' => 'Booked shipment'.($recordName ? " for {$recordName}" : ''),
            'cancel' => 'Cancelled '.($recordName ? "{$singularModule} '{$recordName}'" : $singularModule),
            'mark_shipment_lost' => 'Shipment marked as lost'.($recordName ? " for {$recordName}" : ''),
            'manifest' => 'Manifested '.($recordName ?: 'orders'),
            'generate_label' => 'Generated shipping label'.($recordName ? " for {$recordName}" : ''),
            'generate_invoice' => 'Generated invoice'.($recordName ? " for {$recordName}" : ''),
            'print_manifest' => 'Printed manifest'.($recordName ? " {$recordName}" : ''),
            default => ucfirst(str_replace('_', ' ', $action))." in {$singularModule}".($recordName ? " ({$recordName})" : ''),
        };
    }

    public static function sanitizeSummaryForDisplay(?string $summary): string
    {
        if (empty($summary)) {
            return 'No summary available.';
        }

        // If summary contains raw JSON payload or massive courier dumps
        if (str_contains($summary, '{"') || str_contains($summary, '{\\"')) {
            if (stripos($summary, 'awb response') !== false || stripos($summary, 'raw_response') !== false || stripos($summary, 'request_payload') !== false) {
                return preg_replace('/:\s*changed\s*(?:Awb|Raw|Request)\s*(?:Response|Payload).*/i', ' • Updated courier tracking response', $summary);
            }

            $cleaned = preg_replace("/\s*from\s*'[^']*'\s*to\s*'\{.*\}'/s", '', $summary);
            $cleaned = preg_replace("/\s*to\s*'\{.*\}'/s", '', $cleaned);
            if (! empty($cleaned) && $cleaned !== $summary) {
                return trim($cleaned);
            }

            if (strlen($summary) > 100) {
                $pos = strpos($summary, '{');
                if ($pos !== false && $pos > 10) {
                    return rtrim(substr($summary, 0, $pos), " :'\t\n\r\0\x0B").' (Data updated)';
                }
            }
        }

        return $summary;
    }

    private static function buildUpdateSummary(string $singularModule, ?string $recordName, array $prev, array $next): string
    {
        $prefix = "Updated {$singularModule}".($recordName ? " '{$recordName}'" : '');
        $keys = array_keys($next);

        if (count($keys) === 1) {
            $k = $keys[0];
            $friendlyKey = ucwords(str_replace('_', ' ', $k));

            if (in_array(strtolower($k), ['awb_response', 'raw_response', 'request_payload', 'metadata'])) {
                return "{$prefix}: updated courier tracking response";
            }

            $oldRaw = $prev[$k] ?? null;
            $newRaw = $next[$k] ?? null;

            $isOldComplex = is_array($oldRaw) || (is_string($oldRaw) && (str_starts_with(trim($oldRaw), '{') || str_starts_with(trim($oldRaw), '[')));
            $isNewComplex = is_array($newRaw) || (is_string($newRaw) && (str_starts_with(trim($newRaw), '{') || str_starts_with(trim($newRaw), '[')));

            if ($isOldComplex || $isNewComplex || (is_string($newRaw) && strlen($newRaw) > 60)) {
                return "{$prefix}: changed {$friendlyKey}";
            }

            $oldVal = is_scalar($oldRaw) ? (string) ($oldRaw ?? 'empty') : 'previous value';
            $newVal = is_scalar($newRaw) ? (string) ($newRaw ?? '') : 'new value';

            return "{$prefix}: changed {$friendlyKey} from '{$oldVal}' to '{$newVal}'";
        }

        if (count($keys) > 1) {
            $fieldNames = array_map(fn ($k) => ucwords(str_replace('_', ' ', $k)), array_slice($keys, 0, 3));
            $more = count($keys) > 3 ? '...' : '';

            return "{$prefix} (".implode(', ', $fieldNames)."{$more})";
        }

        return $prefix;
    }
}
