<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Manifest extends Model
{
    protected $fillable = [
        'project_id',
        'pickup_location',
        'courier_name',
        'manager_name',
        'pickup_person_name',
        'pickup_person_phone',
        'created_by',
        'manifested_at',
        'handover_at',
        'notes',
        'status',
        'signed_receipt_path',
        'signed_receipt_name',
        'signed_receipt_uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'manifested_at' => 'datetime',
            'handover_at' => 'datetime',
            'signed_receipt_uploaded_at' => 'datetime',
        ];
    }

    public function getFormattedIdAttribute(): string
    {
        return 'MFT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function getCourierNameAttribute($value): ?string
    {
        if (! empty($value) && $value !== '—') {
            return $value;
        }

        if ($this->relationLoaded('items')) {
            $couriers = $this->items
                ->map(function ($item) {
                    return $item->order?->courier_name ?: ($item->order?->latest_shipment_log?->courier_name ?: null);
                })
                ->filter()
                ->unique();

            if ($couriers->isNotEmpty()) {
                return $couriers->implode(', ');
            }
        }

        return $value;
    }

    public function getPickupLocationAttribute($value): string
    {
        if (! empty($value) && $value !== 'Main Warehouse') {
            return $value;
        }

        $wh = Warehouse::where('is_default', true)->first() ?? Warehouse::first();

        return $wh?->address_title ?: ($wh?->name ?: 'Plantsguru');
    }

    public function hasSignedReceipt(): bool
    {
        return ! empty($this->signed_receipt_path);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ManifestItem::class);
    }
}
