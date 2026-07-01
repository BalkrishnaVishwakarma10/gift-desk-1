<?php

declare(strict_types=1);

namespace App\Services\Packaging;

use App\Models\Order;
use App\Models\PackagingStatus;
use App\Services\Contracts\PackagingServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Services\Orders\OrderService;
use App\Support\Module;
use Illuminate\Validation\ValidationException;

final class PackagingService implements PackagingServiceInterface
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function updateStatus(Order $order, string $status, ?string $notes = null): Order
    {
        $sequence = OrderService::PACKAGING_SEQUENCE;
        $currentIndex = array_search($order->packaging_status, $sequence, true);
        $nextIndex = array_search($status, $sequence, true);

        if ($nextIndex === false) {
            throw ValidationException::withMessages([
                'status' => 'Invalid packaging status.',
            ]);
        }

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        if ($nextIndex !== $currentIndex + 1 && ! ($currentIndex === 0 && $nextIndex === 0)) {
            throw ValidationException::withMessages([
                'status' => 'Packaging status must move sequentially.',
            ]);
        }

        $before = $order->toArray();
        $order->forceFill(['packaging_status' => $status])->save();

        PackagingStatus::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'status' => $status,
                'updated_by' => auth()->id(),
                'notes' => $notes,
            ]
        );

        $this->activityLogger->record(
            module: Module::PACKAGING,
            action: 'update_status',
            previousValue: $before,
            newValue: $order->fresh()->toArray(),
            status: 'success'
        );

        return $order->fresh();
    }
}

