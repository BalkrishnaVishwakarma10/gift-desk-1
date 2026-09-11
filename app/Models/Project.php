<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Project extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'project_mode',
        'client_name',
        'client_email',
        'client_phone',
        'client_alternate_phone',
        'client_gst',
        'po_number',
        'po_date',
        'project_value',
        'order_quantity',
        'amount',
        'product_name',
        'plant_items',
        'project_requirements',
        'box_pack_size',
        'pot_type',
        'pot_size',
        'box_type',
        'sub_box_type',
        'branding',
        'delivery_location',
        'delivery_mode',
        'occasion',
        'description',
        'status',
        'start_date',
        'end_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'po_date' => 'date',
            'box_pack_size' => 'integer',
            'order_quantity' => 'integer',
            'amount' => 'decimal:2',
            'project_value' => 'decimal:2',
            'branding' => 'array',
            'plant_items' => 'array',
            'project_requirements' => 'array',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getRequirementsListAttribute(): array
    {
        if (is_array($this->project_requirements) && count($this->project_requirements) > 0) {
            return $this->project_requirements;
        }

        $list = [];
        if (is_array($this->plant_items) && count($this->plant_items) > 0) {
            foreach ($this->plant_items as $item) {
                if (!empty($item['name'])) {
                    $list[] = [
                        'category' => 'plants_name',
                        'name' => $item['name'],
                        'quantity' => (int) ($item['quantity'] ?? 0),
                    ];
                }
            }
        } elseif (!empty($this->product_name)) {
            $names = array_map('trim', explode(',', $this->product_name));
            foreach ($names as $n) {
                if ($n !== '') {
                    $list[] = ['category' => 'plants_name', 'name' => $n, 'quantity' => 0];
                }
            }
        }

        if (!empty($this->box_pack_size)) {
            $list[] = ['category' => 'box_pack_size', 'name' => 'Box Pack Size', 'quantity' => (int)$this->box_pack_size];
        }
        if (!empty($this->pot_type)) {
            $list[] = ['category' => 'pot_type', 'name' => $this->pot_type, 'quantity' => 1];
        }
        if (!empty($this->pot_size)) {
            $list[] = ['category' => 'pot_size', 'name' => $this->pot_size, 'quantity' => 1];
        }
        if (!empty($this->box_type)) {
            $list[] = ['category' => 'master_box_type', 'name' => $this->box_type, 'quantity' => 1];
        }
        if (!empty($this->sub_box_type)) {
            $list[] = ['category' => 'sub_box_type', 'name' => $this->sub_box_type, 'quantity' => 1];
        }
        if (is_array($this->branding)) {
            foreach ($this->branding as $b) {
                $list[] = ['category' => 'brandings', 'name' => $b, 'quantity' => 1];
            }
        }

        return $list;
    }

    public function fulfillment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProjectFulfillment::class);
    }

    public function procurementLogs(): HasMany
    {
        return $this->hasMany(ProjectProcurementLog::class);
    }

    public function getOrCreateFulfillment(): ProjectFulfillment
    {
        if ($this->relationLoaded('fulfillment') && $this->fulfillment !== null) {
            return $this->fulfillment;
        }

        $fulfillment = $this->fulfillment()->first();
        if ($fulfillment !== null) {
            $this->setRelation('fulfillment', $fulfillment);
            return $fulfillment;
        }

        $orderCount = $this->orders()->count();
        $effectiveCount = $orderCount > 0 ? $orderCount : max(0, (int) ($this->order_quantity ?? 0));
        $packSize = max(1, (int) ($this->box_pack_size ?? 1));
        
        $targetPlants = 0;
        if (is_array($this->plant_items) && count($this->plant_items) > 0) {
            foreach ($this->plant_items as $pItem) {
                $targetPlants += (int) ($pItem['quantity'] ?? 0);
            }
        }
        if ($targetPlants === 0) {
            $targetPlants = $effectiveCount > 0 ? ($effectiveCount * $packSize) : 0;
        }

        $targetPots = $effectiveCount;
        $targetBoxes = $effectiveCount;

        $brandingList = is_array($this->branding) ? $this->branding : [];
        $brandingStatus = [];
        foreach ($brandingList as $item) {
            $brandingStatus[$item] = 'pending';
        }

        $fulfillment = $this->fulfillment()->create([
            'target_plants_count'   => $targetPlants,
            'purchased_plants_count' => 0,
            'pot_type'              => $this->pot_type,
            'pot_size'              => $this->pot_size,
            'pot_color'             => 'Standard',
            'target_pots_count'     => $targetPots,
            'purchased_pots_count'  => 0,
            'box_type'              => $this->box_type,
            'sub_box_type'          => $this->sub_box_type,
            'target_boxes_count'    => $targetBoxes,
            'purchased_boxes_count' => 0,
            'branding_status'       => $brandingStatus,
            'fulfillment_status'    => 'planning',
        ]);

        $this->setRelation('fulfillment', $fulfillment);

        return $fulfillment;
    }
}

