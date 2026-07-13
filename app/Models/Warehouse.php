<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Warehouse extends Model
{
    protected $fillable = [
        'warehouse_id',
        'name',
        'organization_name',
        'user_name',
        'street',
        'optional_field',
        'city',
        'pincode',
        'state',
        'user_id',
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
