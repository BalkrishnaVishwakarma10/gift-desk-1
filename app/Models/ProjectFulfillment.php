<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectFulfillment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'target_plants_count',
        'purchased_plants_count',
        'plants_notes',
        'pot_type',
        'pot_size',
        'pot_color',
        'target_pots_count',
        'purchased_pots_count',
        'box_type',
        'sub_box_type',
        'target_boxes_count',
        'purchased_boxes_count',
        'packaging_notes',
        'branding_status',
        'requirements_progress',
        'fulfillment_status',
    ];

    protected $casts = [
        'target_plants_count'    => 'integer',
        'purchased_plants_count'   => 'integer',
        'target_pots_count'      => 'integer',
        'purchased_pots_count'     => 'integer',
        'target_boxes_count'     => 'integer',
        'purchased_boxes_count'    => 'integer',
        'branding_status'        => 'array',
        'requirements_progress'  => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function getRemainingPlantsAttribute(): int
    {
        return max(0, $this->target_plants_count - $this->purchased_plants_count);
    }

    public function getRemainingPotsAttribute(): int
    {
        return max(0, $this->target_pots_count - $this->purchased_pots_count);
    }

    public function getRemainingBoxesAttribute(): int
    {
        return max(0, $this->target_boxes_count - $this->purchased_boxes_count);
    }

    public function getPlantsProgressPercentAttribute(): int
    {
        if ($this->target_plants_count <= 0) {
            return 100;
        }
        return (int) min(100, round(($this->purchased_plants_count / $this->target_plants_count) * 100));
    }

    public function getPotsProgressPercentAttribute(): int
    {
        if ($this->target_pots_count <= 0) {
            return 100;
        }
        return (int) min(100, round(($this->purchased_pots_count / $this->target_pots_count) * 100));
    }

    public function getBoxesProgressPercentAttribute(): int
    {
        if ($this->target_boxes_count <= 0) {
            return 100;
        }
        return (int) min(100, round(($this->purchased_boxes_count / $this->target_boxes_count) * 100));
    }
}
