<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Logging\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ActivityLog extends Model
{
    use Prunable, SoftDeletes;

    /**
     * Get the prunable model query (retain only last 10 days).
     */
    public function prunable(): Builder
    {
        return self::where('created_at', '<=', now()->subDays(10));
    }

    protected $fillable = [
        'user_id',
        'module',
        'action',
        'previous_value',
        'new_value',
        'ip_address',
        'status',
        'metadata',
    ];

    protected $appends = [
        'summary',
        'record_identifier',
    ];

    protected function casts(): array
    {
        return [
            'previous_value' => 'array',
            'new_value' => 'array',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSummaryAttribute(): string
    {
        $rawSummary = ! empty($this->metadata['summary']) ? (string) $this->metadata['summary'] : '';

        // If the stored summary has a clean human-readable text without raw JSON blobs, use it
        if (! empty($rawSummary) && ! str_contains($rawSummary, 'changed Awb Response') && ! str_contains($rawSummary, '{"') && ! str_contains($rawSummary, '{\\"') && strlen($rawSummary) < 200) {
            return $rawSummary;
        }

        return ActivityLogger::generateSummary(
            module: (string) $this->module,
            action: (string) $this->action,
            previousValue: is_array($this->previous_value) ? $this->previous_value : [],
            newValue: is_array($this->new_value) ? $this->new_value : [],
            metadata: is_array($this->metadata) ? $this->metadata : []
        );
    }

    public function getRecordIdentifierAttribute(): string
    {
        if (! empty($this->metadata['record_name'])) {
            return (string) $this->metadata['record_name'];
        }

        if (! empty($this->metadata['deleted_count'])) {
            return $this->metadata['deleted_count'].' Orders';
        }

        if (! empty($this->metadata['imported_count'])) {
            return $this->metadata['imported_count'].' Orders';
        }

        $prev = is_array($this->previous_value) ? $this->previous_value : [];
        $next = is_array($this->new_value) ? $this->new_value : [];
        $meta = is_array($this->metadata) ? $this->metadata : [];

        $identifier = match ($this->module) {
            'orders' => $next['order_number'] ?? $prev['order_number'] ?? ($meta['order_id'] ?? $meta['record_id'] ?? null ? 'Order #'.($meta['order_id'] ?? $meta['record_id']) : null),
            'projects' => $next['name'] ?? $prev['name'] ?? ($meta['project_name'] ?? null),
            'users' => $next['name'] ?? $prev['name'] ?? ($meta['user_name'] ?? $meta['email'] ?? null),
            'manifests' => $meta['manifest_id'] ?? $meta['record_id'] ?? $next['id'] ?? $prev['id'] ?? null ? 'Manifest #'.($meta['manifest_id'] ?? $meta['record_id'] ?? $next['id'] ?? $prev['id']) : null,
            'warehouses' => $next['name'] ?? $prev['name'] ?? ($meta['warehouse_name'] ?? null),
            'settings' => $next['key'] ?? $prev['key'] ?? null,
            default => null,
        };

        if ($identifier) {
            return (string) $identifier;
        }

        $rId = $meta['record_id'] ?? $next['id'] ?? $prev['id'] ?? null;

        return $rId !== null ? '#'.$rId : '—';
    }

    /**
     * Get clean structured changed fields.
     */
    public function getFormattedChangesAttribute(): array
    {
        if ($this->action === 'create') {
            return [];
        }

        $prev = is_array($this->previous_value) ? $this->previous_value : [];
        $next = is_array($this->new_value) ? $this->new_value : [];

        $allKeys = array_unique(array_merge(array_keys($prev), array_keys($next)));
        $changes = [];

        foreach ($allKeys as $key) {
            if (in_array($key, ['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password'], true)) {
                continue;
            }

            $p = $prev[$key] ?? null;
            $n = $next[$key] ?? null;

            if (json_encode($p) === json_encode($n)) {
                continue;
            }

            $changes[] = [
                'field' => $key,
                'label' => ucwords(str_replace('_', ' ', $key)),
                'previous' => $p,
                'new' => $n,
            ];
        }

        return $changes;
    }
}
