<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Warehouse extends Model
{
    protected $fillable = [
        'warehouse_id',
        'address_title',
        'name',
        'phone',
        'alternate_phone',
        'email',
        'address_line_one',
        'address_line_two',
        'pin_code',
        'user_id',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'warehouse_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
