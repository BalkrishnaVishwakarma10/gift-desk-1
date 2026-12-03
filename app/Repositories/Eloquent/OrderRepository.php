<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

final class OrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): ?Order
    {
        return Order::query()->with(['project', 'items'])->find($id);
    }

    public function buildFilteredQuery(array $filters = []): Builder
    {
        return Order::query()
            ->when($filters['project_ids'] ?? $filters['project_id'] ?? null, function ($query, $projects): void {
                $projectList = is_array($projects) ? $projects : [$projects];
                $ids = array_values(array_filter(array_map(
                    static fn ($v) => is_numeric($v) ? (int) $v : 0,
                    array_filter($projectList, static fn ($v) => $v !== null && $v !== '' && $v !== 'all')
                )));
                if (! empty($ids)) {
                    $query->whereIn('project_id', $ids);
                }
            })
            ->when($filters['order_statuses'] ?? $filters['status'] ?? null, function ($query, $statuses): void {
                $statusList = is_array($statuses) ? $statuses : [$statuses];
                $cleaned = array_values(array_filter(array_map('trim', $statusList), static fn ($s) => $s !== '' && $s !== 'all'));
                if (! empty($cleaned)) {
                    $query->whereIn('status', $cleaned);
                }
            })
            ->when($filters['project_name'] ?? null, fn ($query, $name) => $query->whereHas(
                'project', fn ($q) => $q->where('name', 'like', '%'.$name.'%')
            ))
            ->when($filters['printing_statuses'] ?? $filters['printing_status'] ?? null, function ($query, $status) {
                $statusList = is_array($status) ? $status : [$status];
                $cleaned = array_values(array_filter(array_map('trim', $statusList), static fn ($s) => $s !== '' && $s !== 'all'));
                if (! empty($cleaned)) {
                    $query->whereIn('printing_status', $cleaned);
                }
            })
            ->when($filters['shipment_statuses'] ?? $filters['shipment_status'] ?? null, function ($query, $status) {
                $statusList = is_array($status) ? $status : [$status];
                $cleaned = array_values(array_filter(array_map('trim', $statusList), static fn ($s) => $s !== '' && $s !== 'all'));
                if (empty($cleaned)) {
                    return;
                }

                $query->where(function ($q) use ($cleaned) {
                    $hasNoMovement = in_array('no_movement', $cleaned, true) || in_array('stuck', $cleaned, true);
                    $regularStatuses = array_diff($cleaned, ['no_movement', 'stuck']);

                    $cases = [];
                    foreach ($regularStatuses as $st) {
                        $lower = strtolower($st);
                        if (in_array($lower, ['ofd', 'ndr', 'rto', 'rto_delivered'], true)) {
                            $cases[] = strtolower($st);
                            $cases[] = strtoupper($st);
                            if (in_array($lower, ['rto', 'rto_delivered'], true)) {
                                $cases[] = 'rto';
                                $cases[] = 'RTO';
                                $cases[] = 'rto_delivered';
                                $cases[] = 'RTO_DELIVERED';
                            }
                        } else {
                            $cases[] = $st;
                        }
                    }

                    if (! empty($cases)) {
                        $q->whereIn('shipment_status', array_unique($cases));
                    }

                    if ($hasNoMovement) {
                        $transitStatuses = ['in_transit', 'ofd', 'ndr', 'shipped', 'IN_TRANSIT', 'OFD', 'NDR', 'SHIPPED'];
                        if (! empty($cases)) {
                            $q->orWhere(function ($stuckQ) use ($transitStatuses) {
                                $stuckQ->where('is_stuck', true)
                                    ->whereIn('shipment_status', $transitStatuses);
                            });
                        } else {
                            $q->where('is_stuck', true)
                                ->whereIn('shipment_status', $transitStatuses);
                        }
                    }
                });
            })
            ->when($filters['courier_partner'] ?? $filters['courier_name'] ?? null, function ($query, $courier) {
                $courierList = is_array($courier) ? $courier : [$courier];
                $cleaned = array_values(array_filter(array_map('trim', $courierList), fn ($c) => $c !== ''));
                if (empty($cleaned)) {
                    return;
                }

                $query->where(function ($q) use ($cleaned) {
                    foreach ($cleaned as $c) {
                        $normalized = strtolower($c);
                        if (str_contains($normalized, 'blue') || str_contains($normalized, 'dart')) {
                            $q->orWhere(function ($sub) {
                                $sub->where(function ($inner) {
                                    $inner->where('courier_name', 'like', '%blue%')
                                          ->orWhere('courier_name', 'like', '%dart%');
                                })->orWhereHas('latestShipmentLog', function ($sl) {
                                    $sl->where('courier_name', 'like', '%blue%')
                                       ->orWhere('courier_name', 'like', '%dart%');
                                });
                            });
                        } elseif (str_contains($normalized, 'maruti') || str_contains($normalized, 'shree')) {
                            $q->orWhere(function ($sub) {
                                $sub->where(function ($inner) {
                                    $inner->where('courier_name', 'like', '%maruti%')
                                          ->orWhere('courier_name', 'like', '%shree%');
                                })->orWhereHas('latestShipmentLog', function ($sl) {
                                    $sl->where('courier_name', 'like', '%maruti%')
                                       ->orWhere('courier_name', 'like', '%shree%');
                                });
                            });
                        } elseif (str_contains($normalized, 'mozo') || str_contains($normalized, 'shipmozo') || str_contains($normalized, 'other')) {
                            $q->orWhere(function ($sub) {
                                $sub->where('courier_name', 'like', '%shipmozo%')
                                    ->orWhere('courier_name', 'like', '%mozo%')
                                    ->orWhereHas('latestShipmentLog', function ($sl) {
                                        $sl->where('courier_name', 'like', '%shipmozo%')
                                           ->orWhere('courier_name', 'like', '%mozo%')
                                           ->orWhere('metadata', 'like', '%shipmozo%');
                                    })
                                    ->orWhere(function ($other) {
                                        $other->where(function ($has) {
                                            $has->where(function ($cQ) {
                                                $cQ->whereNotNull('courier_name')->where('courier_name', '!=', '');
                                            })->orWhere(function ($aQ) {
                                                $aQ->whereNotNull('awb_number')->where('awb_number', '!=', '');
                                            })->orWhereHas('latestShipmentLog', function ($sl) {
                                                $sl->whereNotNull('courier_name')->where('courier_name', '!=', '');
                                            });
                                        })
                                        ->where(function ($notBm) {
                                            $notBm->whereNull('courier_name')
                                                  ->orWhere(function ($cQ) {
                                                      $cQ->where('courier_name', 'not like', '%blue%')
                                                         ->where('courier_name', 'not like', '%dart%')
                                                         ->where('courier_name', 'not like', '%maruti%')
                                                         ->where('courier_name', 'not like', '%shree%');
                                                  });
                                        })
                                        ->whereDoesntHave('latestShipmentLog', function ($sl) {
                                            $sl->where('courier_name', 'like', '%blue%')
                                               ->orWhere('courier_name', 'like', '%dart%')
                                               ->orWhere('courier_name', 'like', '%maruti%')
                                               ->orWhere('courier_name', 'like', '%shree%');
                                        });
                                    });
                            });
                        } else {
                            $q->orWhere(function ($sub) use ($c) {
                                $sub->where('courier_name', 'like', '%'.$c.'%')
                                    ->orWhereHas('latestShipmentLog', fn ($sl) => $sl->where('courier_name', 'like', '%'.$c.'%'));
                            });
                        }
                    }
                });
            })
            ->when(! empty($filters['from_date']), function ($query) use ($filters) {
                $fromDate = $filters['from_date'];
                $query->where(function ($q) use ($fromDate) {
                    $q->whereDate('order_date', '>=', $fromDate)
                        ->orWhere(function ($sq) use ($fromDate) {
                            $sq->whereNull('order_date')->whereDate('created_at', '>=', $fromDate);
                        });
                });
            })
            ->when(! empty($filters['to_date']), function ($query) use ($filters) {
                $toDate = $filters['to_date'];
                $query->where(function ($q) use ($toDate) {
                    $q->whereDate('order_date', '<=', $toDate)
                        ->orWhere(function ($sq) use ($toDate) {
                            $sq->whereNull('order_date')->whereDate('created_at', '<=', $toDate);
                        });
                });
            })
            ->when(empty($filters['from_date']) && empty($filters['to_date']) && ! empty($filters['date'] ?? $filters['order_date'] ?? null), function ($query) use ($filters) {
                $date = $filters['date'] ?? $filters['order_date'];
                $query->where(function ($q) use ($date) {
                    $q->whereDate('order_date', $date)
                        ->orWhere(function ($sq) use ($date) {
                            $sq->whereNull('order_date')->whereDate('created_at', $date);
                        });
                });
            })
            ->when($filters['movement_filter'] ?? null, function ($query, $movementFilter) {
                if ($movementFilter === 'no_movement' || $movementFilter === 'stuck') {
                    $query->where('is_stuck', true)
                        ->whereIn('shipment_status', ['in_transit', 'ofd', 'ndr', 'shipped', 'IN_TRANSIT', 'OFD', 'NDR', 'SHIPPED']);
                } elseif ($movementFilter === 'normal') {
                    $query->where('is_stuck', false);
                }
            })
            ->when($filters['target_date_filter'] ?? $filters['dob_filter'] ?? null, function ($query, $filter) {
                if ($filter === 'due_soon') {
                    $query->dueForTargetDateShipping(6);
                } elseif ($filter === 'overdue') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhere('shipment_status', '')
                                ->orWhereIn('shipment_status', ['not_booked', 'ready_for_packing', 'pending']);
                        })
                        ->whereDate('target_date', '<', now()->addDays(6)->toDateString());
                } elseif ($filter === 'due_today') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhere('shipment_status', '')
                                ->orWhereIn('shipment_status', ['not_booked', 'ready_for_packing', 'pending']);
                        })
                        ->whereDate('target_date', '=', now()->addDays(6)->toDateString());
                } elseif ($filter === 'upcoming') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhere('shipment_status', '')
                                ->orWhereIn('shipment_status', ['not_booked', 'ready_for_packing', 'pending']);
                        })
                        ->whereDate('target_date', '>', now()->addDays(6)->toDateString())
                        ->whereDate('target_date', '<=', now()->addDays(12)->toDateString());
                } elseif (in_array($filter, ['all_target_dates', 'all_dob'], true)) {
                    $query->whereNotNull('target_date');
                }
            })
            ->when($filters['occasion'] ?? null, function ($query, $occasion) {
                $query->whereHas('project', function ($q) use ($occasion) {
                    $q->where('occasion', 'like', '%'.$occasion.'%');
                });
            })
            ->when($filters['zones'] ?? $filters['zone'] ?? null, function ($query, $zones) {
                $zoneList = is_array($zones) ? $zones : [$zones];
                $cleaned = array_values(array_filter(array_map('trim', $zoneList), fn ($z) => $z !== ''));
                if (empty($cleaned)) {
                    return;
                }

                $query->where(function ($q) use ($cleaned) {
                    $q->whereIn('zone', $cleaned);

                    foreach ($cleaned as $z) {
                        $pincodePrefixes = Order::getPincodePrefixesForZone($z);
                        if (! empty($pincodePrefixes)) {
                            $q->orWhere(function ($sub) use ($pincodePrefixes) {
                                $sub->where(function ($nullCheck) {
                                    $nullCheck->whereNull('zone')->orWhere('zone', '');
                                });
                                $sub->where(function ($pinCheck) use ($pincodePrefixes) {
                                    foreach ($pincodePrefixes as $prefix) {
                                        $pinCheck->orWhere('pincode', 'like', $prefix.'%');
                                    }
                                });
                            });
                        }
                    }
                });
            })
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $term = trim($term);
                if ($term === '') {
                    return;
                }
                $cleanTerm = str_replace([' ', '-', '_'], '', $term);
                $query->where(function ($inner) use ($term, $cleanTerm): void {
                    $inner->where('order_number', 'like', '%'.$term.'%')
                        ->orWhere('customer_name', 'like', '%'.$term.'%')
                        ->orWhere('customer_email', 'like', '%'.$term.'%')
                        ->orWhere('awb_number', 'like', '%'.$term.'%')
                        ->orWhere('customer_phone', 'like', '%'.$term.'%')
                        ->orWhere('alternate_phone', 'like', '%'.$term.'%')
                        ->orWhere('city', 'like', '%'.$term.'%')
                        ->orWhereHas('shipmentLogs', function ($sl) use ($term, $cleanTerm): void {
                            $sl->where('tracking_number', 'like', '%'.$term.'%');
                            if ($cleanTerm !== '' && $cleanTerm !== $term) {
                                $sl->orWhere('tracking_number', 'like', '%'.$cleanTerm.'%');
                            }
                        });

                    if ($cleanTerm !== '' && $cleanTerm !== $term) {
                        $inner->orWhere('awb_number', 'like', '%'.$cleanTerm.'%')
                            ->orWhere('order_number', 'like', '%'.$cleanTerm.'%');
                    }
                });
            });
    }

    public function search(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        $query = $this->buildFilteredQuery($filters)
            ->with(['project', 'labels', 'latestShipmentLog', 'manifest'])
            ->withCount('orderNotes');
        $sort = $filters['sort'] ?? null;

            if (in_array($sort, ['age_asc', 'age_desc'], true)) {
                $allOrders = $query->with('shipmentLogs')->get();

                $sorted = $allOrders->sort(function ($a, $b) use ($sort) {
                    $ageA = $a->shipment_age_days;
                    $ageB = $b->shipment_age_days;

                    if ($ageA === null && $ageB === null) {
                        return $b->id <=> $a->id;
                    }
                    if ($ageA === null) {
                        return 1;
                    }
                    if ($ageB === null) {
                        return -1;
                    }
                    if ($ageA === $ageB) {
                        return $b->id <=> $a->id;
                    }

                    return $sort === 'age_asc' ? ($ageA <=> $ageB) : ($ageB <=> $ageA);
                })->values();

                $page = Paginator::resolveCurrentPage();
                $items = $sorted->forPage($page, $perPage)->values();

                return (new ConcreteLengthAwarePaginator(
                    $items,
                    $sorted->count(),
                    $perPage,
                    $page,
                    [
                        'path' => Paginator::resolveCurrentPath(),
                    ]
                ))->withQueryString();
            }

            return $query
                ->when($sort, function ($query, string $sort): void {
                    match ($sort) {
                        'order_asc' => $query->orderBy('order_number', 'asc'),
                        'order_desc' => $query->orderBy('order_number', 'desc'),
                        'date_asc' => $query->orderByRaw('COALESCE(order_date, created_at) ASC')->orderBy('id', 'asc'),
                        default => $query->latest('order_date')->latest('id'),
                    };
                }, function ($query): void {
                    $query->latest('order_date')->latest('id');
                })
                ->paginate($perPage)
                ->withQueryString();
    }

    public function create(array $data): Order
    {
        return Order::query()->create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->fill($data);
        $order->save();

        return $order->refresh();
    }

    public function delete(Order $order): bool
    {
        return (bool) $order->forceDelete();
    }

    public function bulkDelete(array $ids): int
    {
        return Order::withTrashed()->whereIn('id', $ids)->forceDelete();
    }

    public function all(): Collection
    {
        return Order::query()->with(['project', 'labels', 'latestShipmentLog'])->latest()->get();
    }
}
