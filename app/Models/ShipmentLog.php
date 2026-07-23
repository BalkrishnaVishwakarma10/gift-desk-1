<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ShipmentLog extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id',
        'shipment_status',
        'remarks',
        'tracking_number',
        'courier_name',
        'metadata',
        'awb_response',
        'cancel_reason',
        'pickup_date',
    ];

    protected function casts(): array
    {
        return [
            'metadata'     => 'array',
            'awb_response' => 'array',
            'pickup_date'  => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

