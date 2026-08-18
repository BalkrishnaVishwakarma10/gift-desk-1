<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectProcurementLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'user_id',
        'category',
        'item_name',
        'quantity_added',
        'amount_per_unit',
        'other_expenses',
        'total_amount',
        'notes',
    ];

    protected $casts = [
        'quantity_added' => 'integer',
        'amount_per_unit' => 'float',
        'other_expenses' => 'float',
        'total_amount' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
