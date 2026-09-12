<?php

declare(strict_types=1);

namespace App\Services\ActivityLogs;

use App\Models\ActivityLog;
use App\Services\Contracts\ActivityLogServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ActivityLogService implements ActivityLogServiceInterface
{
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? $perPage);

        return ActivityLog::query()
            ->with('user')
            ->when($filters['module'] ?? null, fn ($query, $module) => $query->where('module', $module))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $term = trim($term);
                $query->where(function ($inner) use ($term): void {
                    $inner->where('module', 'like', '%' . $term . '%')
                        ->orWhere('action', 'like', '%' . $term . '%')
                        ->orWhere('status', 'like', '%' . $term . '%')
                        ->orWhere('ip_address', 'like', '%' . $term . '%')
                        ->orWhere('metadata->summary', 'like', '%' . $term . '%')
                        ->orWhere('metadata->record_name', 'like', '%' . $term . '%')
                        ->orWhere('metadata->file_name', 'like', '%' . $term . '%')
                        ->orWhere('metadata->project_name', 'like', '%' . $term . '%')
                        ->orWhere('new_value->order_number', 'like', '%' . $term . '%')
                        ->orWhere('previous_value->order_number', 'like', '%' . $term . '%')
                        ->orWhere('new_value->name', 'like', '%' . $term . '%')
                        ->orWhereHas('user', function ($u) use ($term) {
                            $u->where('name', 'like', '%' . $term . '%')
                              ->orWhere('email', 'like', '%' . $term . '%');
                        });
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}

