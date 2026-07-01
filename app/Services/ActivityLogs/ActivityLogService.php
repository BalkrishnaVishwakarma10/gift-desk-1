<?php

declare(strict_types=1);

namespace App\Services\ActivityLogs;

use App\Models\ActivityLog;
use App\Services\Contracts\ActivityLogServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ActivityLogService implements ActivityLogServiceInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->with('user')
            ->when($filters['module'] ?? null, fn ($query, $module) => $query->where('module', $module))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('module', 'like', '%' . $term . '%')
                        ->orWhere('action', 'like', '%' . $term . '%')
                        ->orWhere('status', 'like', '%' . $term . '%');
                });
            })
            ->latest()
            ->paginate($perPage);
    }
}

