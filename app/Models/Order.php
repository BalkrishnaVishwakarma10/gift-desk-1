<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Order extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'order_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'order_date',
        'status',
        'packaging_status',
        'courier_name',
        'shipping_address',
        'billing_address',
        'notes',
        'subtotal',
        'shipping_cost',
        'tax_amount',
        'grand_total',
        'imported_from',
        'length',
        'width',
        'height',
        'weight',
        'city',
        'pincode',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipmentLogs(): HasMany
    {
        return $this->hasMany(ShipmentLog::class);
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function manifestItems(): HasMany
    {
        return $this->hasMany(ManifestItem::class);
    }
}

