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

        // Periodic automatic cleanup of records older than 10 days (1 in 20 chance)
        if (random_int(1, 20) === 1) {
            self::cleanOldLogs(10);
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
     * Purge activity logs older than N days (default: 10 days).
     */
    public static function cleanOldLogs(int $days = 10): int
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
                'orders' => $newValue['order_number'] ?? $previousValue['order_number'] ?? (! empty($metadata['record_id']) ? 'Order #'.$metadata['record_id'] : null),
                'projects' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'users' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'manifests' => ! empty($metadata['record_id']) ? 'Manifest #'.$metadata['record_id'] : null,
                'warehouses' => $newValue['name'] ?? $previousValue['name'] ?? null,
                'settings' => $newValue['key'] ?? $previousValue['key'] ?? null,
                'shipments' => ! empty($metadata['awb_number'])
                    ? 'Shipment (AWB: '.$metadata['awb_number'].')'
                    : (! empty($metadata['record_id']) ? 'Shipment #'.$metadata['record_id'] : null),
                default => null,
            };
        }

        $singularModule = rtrim(ucfirst($module), 's');
        if ($module === 'manifests') {
            $singularModule = 'Manifest';
        } elseif ($module === 'shipments') {
            $singularModule = 'Shipment';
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
            'update', 'update_status' => self::buildUpdateSummary($singularModule, $recordName, $previousValue, $newValue),
            'booking' => 'Booked shipment'.($recordName ? " for {$recordName}" : ''),
            'cancel' => 'Cancelled '.($recordName ? "{$singularModule} '{$recordName}'" : $singularModule),
            'manifest' => 'Manifested '.($recordName ?: 'orders'),
            'generate_label' => 'Generated shipping label'.($recordName ? " for {$recordName}" : ''),
            'generate_invoice' => 'Generated invoice'.($recordName ? " for {$recordName}" : ''),
            'print_manifest' => 'Printed manifest'.($recordName ? " {$recordName}" : ''),
            'tracking_sync' => 'Refreshed tracking status'.($recordName ? " for {$recordName}" : ''),
            default => ucfirst(str_replace('_', ' ', $action))." in {$singularModule}".($recordName ? " ({$recordName})" : ''),
        };
    }

    private static function buildUpdateSummary(string $singularModule, ?string $recordName, array $prev, array $next): string
    {
        $prefix = "Updated {$singularModule}".($recordName ? " '{$recordName}'" : '');

        // If shipment_status was changed, prioritize clean status change
        if (array_key_exists('shipment_status', $next)) {
            $oldStatus = ucwords(str_replace('_', ' ', (string) ($prev['shipment_status'] ?? 'None')));
            $newStatus = ucwords(str_replace('_', ' ', (string) ($next['shipment_status'] ?? '')));

            return "{$prefix}: changed Shipment Status from '{$oldStatus}' to '{$newStatus}'";
        }

        // If normalized_shipment_status was changed
        if (array_key_exists('normalized_shipment_status', $next)) {
            $oldStatus = ucwords(str_replace('_', ' ', (string) ($prev['normalized_shipment_status'] ?? 'None')));
            $newStatus = ucwords(str_replace('_', ' ', (string) ($next['normalized_shipment_status'] ?? '')));

            return "{$prefix}: changed Shipment Status from '{$oldStatus}' to '{$newStatus}'";
        }

        // If generic status was changed
        if (array_key_exists('status', $next)) {
            $oldStatus = ucwords(str_replace('_', ' ', (string) ($prev['status'] ?? 'None')));
            $newStatus = ucwords(str_replace('_', ' ', (string) ($next['status'] ?? '')));

            return "{$prefix}: changed Status from '{$oldStatus}' to '{$newStatus}'";
        }

        // Filter out noisy raw tracking payload keys from human-readable single-field description
        $rawPayloadKeys = ['awb_response', 'raw_response', 'response_payload', 'payload', 'movement_summary', 'status_history', 'metadata', 'data'];
        $cleanKeys = array_values(array_diff(array_keys($next), $rawPayloadKeys));

        if (empty($cleanKeys)) {
            // Only raw tracking payload or metadata was updated
            if (array_key_exists('awb_response', $next) || $singularModule === 'Shipment') {
                return "Refreshed tracking data for {$singularModule}".($recordName ? " '{$recordName}'" : '');
            }

            return "{$prefix}: updated details";
        }

        if (count($cleanKeys) === 1) {
            $k = $cleanKeys[0];
            $friendlyKey = ucwords(str_replace('_', ' ', $k));
            $oldVal = self::formatScalarValue($prev[$k] ?? null);
            $newVal = self::formatScalarValue($next[$k] ?? null);

            return "{$prefix}: changed {$friendlyKey} from '{$oldVal}' to '{$newVal}'";
        }

        if (count($cleanKeys) > 1) {
            $fieldNames = array_map(fn ($k) => ucwords(str_replace('_', ' ', $k)), array_slice($cleanKeys, 0, 3));
            $more = count($cleanKeys) > 3 ? '...' : '';

            return "{$prefix} (".implode(', ', $fieldNames)."{$more})";
        }

        return $prefix;
    }

    private static function formatScalarValue(mixed $val): string
    {
        if ($val === null || $val === '') {
            return 'empty';
        }

        if (is_bool($val)) {
            return $val ? 'true' : 'false';
        }

        if (is_array($val)) {
            return 'updated data';
        }

        $str = (string) $val;
        $trimmed = trim($str);

        // If value is a JSON string
        if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
            return 'updated data';
        }

        if (strlen($str) > 50) {
            return substr($str, 0, 47).'...';
        }

        return $str;
    }
}
