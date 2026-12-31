<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Rentals\Models\RentalSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
        'client_access_id',
        'client_token',
        'client_passcode',
        'client_token_created_at',
        'client_token_expires_at',
        'daily_access_limit',
        'today_views_count',
        'last_viewed_date',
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
            'last_viewed_date' => 'date',
            'client_token_created_at' => 'datetime',
            'client_token_expires_at' => 'datetime',
            'daily_access_limit' => 'integer',
            'today_views_count' => 'integer',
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

    public function rentalSites(): HasMany
    {
        return $this->hasMany(RentalSite::class, 'project_id');
    }

    public function getRequirementsListAttribute(): array
    {
        if (is_array($this->project_requirements) && count($this->project_requirements) > 0) {
            return $this->project_requirements;
        }

        $list = [];
        if (is_array($this->plant_items) && count($this->plant_items) > 0) {
            foreach ($this->plant_items as $item) {
                if (! empty($item['name'])) {
                    $list[] = [
                        'category' => 'plants_name',
                        'name' => $item['name'],
                        'quantity' => (int) ($item['quantity'] ?? 0),
                    ];
                }
            }
        } elseif (! empty($this->product_name)) {
            $names = array_map('trim', explode(',', $this->product_name));
            foreach ($names as $n) {
                if ($n !== '') {
                    $list[] = ['category' => 'plants_name', 'name' => $n, 'quantity' => 0];
                }
            }
        }

        if (! empty($this->box_pack_size)) {
            $list[] = ['category' => 'box_pack_size', 'name' => 'Box Pack Size', 'quantity' => (int) $this->box_pack_size];
        }
        if (! empty($this->pot_type)) {
            $list[] = ['category' => 'pot_type', 'name' => $this->pot_type, 'quantity' => 1];
        }
        if (! empty($this->pot_size)) {
            $list[] = ['category' => 'pot_size', 'name' => $this->pot_size, 'quantity' => 1];
        }
        if (! empty($this->box_type)) {
            $list[] = ['category' => 'master_box_type', 'name' => $this->box_type, 'quantity' => 1];
        }
        if (! empty($this->sub_box_type)) {
            $list[] = ['category' => 'sub_box_type', 'name' => $this->sub_box_type, 'quantity' => 1];
        }
        if (is_array($this->branding)) {
            foreach ($this->branding as $b) {
                $list[] = ['category' => 'brandings', 'name' => $b, 'quantity' => 1];
            }
        }

        return $list;
    }

    public function fulfillment(): HasOne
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
            'target_plants_count' => $targetPlants,
            'purchased_plants_count' => 0,
            'pot_type' => $this->pot_type,
            'pot_size' => $this->pot_size,
            'pot_color' => 'Standard',
            'target_pots_count' => $targetPots,
            'purchased_pots_count' => 0,
            'box_type' => $this->box_type,
            'sub_box_type' => $this->sub_box_type,
            'target_boxes_count' => $targetBoxes,
            'purchased_boxes_count' => 0,
            'branding_status' => $brandingStatus,
            'fulfillment_status' => 'planning',
        ]);

        $this->setRelation('fulfillment', $fulfillment);

        return $fulfillment;
    }

    public function generateClientCredentials(int $dailyLimit = 10, ?\Carbon\Carbon $expiresAt = null): array
    {
        do {
            $randomDigits = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $clientId = 'PG-PRJ' . $randomDigits;
        } while (self::query()->where('client_access_id', $clientId)->where('id', '!=', $this->id)->exists());

        $token = bin2hex(random_bytes(24));

        $this->forceFill([
            'client_access_id' => $clientId,
            'client_token' => $token,
            'client_passcode' => null,
            'client_token_created_at' => now(),
            'client_token_expires_at' => $expiresAt,
            'daily_access_limit' => max(1, $dailyLimit),
            'today_views_count' => 0,
            'last_viewed_date' => now()->toDateString(),
        ])->save();

        return [
            'client_id' => $clientId,
            'token' => $token,
        ];
    }

    public function revokeClientCredentials(): void
    {
        $this->forceFill([
            'client_access_id' => null,
            'client_token' => null,
            'client_passcode' => null,
            'client_token_created_at' => null,
            'client_token_expires_at' => null,
            'today_views_count' => 0,
        ])->save();
    }

    public function isClientAccessValid(?string $tokenOrId): bool
    {
        if (empty($tokenOrId)) {
            return false;
        }

        // Token destroyed / expired after project completion
        if (in_array(strtolower((string) $this->status), ['completed', 'archived', 'cancelled'], true)) {
            return false;
        }

        if ($this->client_token_expires_at && now()->greaterThan($this->client_token_expires_at)) {
            return false;
        }

        if ($this->client_token === $tokenOrId || $this->client_access_id === $tokenOrId) {
            return true;
        }

        return false;
    }

    public function recordClientPortalVisit(): bool
    {
        $today = now()->toDateString();
        $currentDate = $this->last_viewed_date ? \Carbon\Carbon::parse($this->last_viewed_date)->toDateString() : null;

        if ($currentDate !== $today) {
            $this->today_views_count = 1;
            $this->last_viewed_date = $today;
            $this->save();

            return true;
        }

        $this->today_views_count++;
        $this->save();

        return $this->today_views_count <= $this->daily_access_limit;
    }

    public function getShipmentMetrics(): array
    {
        $total = $this->orders()->count();

        // 1 single efficient grouped SQL query (strict ONLY_FULL_GROUP_BY compatible)
        $rawCounts = $this->orders()
            ->selectRaw('shipment_status, count(*) as count')
            ->groupBy('shipment_status')
            ->pluck('count', 'shipment_status')
            ->all();

        $statusCounts = [];
        foreach ($rawCounts as $status => $count) {
            $key = ($status === null || $status === '') ? 'not_booked' : (string) $status;
            $statusCounts[$key] = ($statusCounts[$key] ?? 0) + (int) $count;
        }

        $booked = (int) ($statusCounts['booked'] ?? 0);
        $manifestPending = (int) ($statusCounts['manifest_pending'] ?? 0);
        $manifested = (int) ($statusCounts['manifested'] ?? 0);
        $dispatched = $manifestPending + $manifested;
        $inTransit = (int) ($statusCounts['in_transit'] ?? 0);
        $ofd = (int) ($statusCounts['ofd'] ?? 0);
        $delivered = (int) ($statusCounts['delivered'] ?? 0);
        $ndr = (int) ($statusCounts['ndr'] ?? 0);
        $rto = (int) ($statusCounts['rto'] ?? 0);
        $pending = (int) ($statusCounts['not_booked'] ?? 0);

        return [
            'total' => $total,
            'pending' => $pending,
            'booked' => $booked,
            'dispatched' => $dispatched,
            'in_transit' => $inTransit,
            'ofd' => $ofd,
            'delivered' => $delivered,
            'ndr' => $ndr,
            'rto' => $rto,
            'exceptions' => $ndr + $rto,
            'percentages' => [
                'delivered' => $total > 0 ? round(($delivered / $total) * 100, 1) : 0,
                'in_transit' => $total > 0 ? round((($inTransit + $ofd) / $total) * 100, 1) : 0,
                'dispatched' => $total > 0 ? round(($dispatched / $total) * 100, 1) : 0,
                'booked' => $total > 0 ? round(($booked / $total) * 100, 1) : 0,
            ],
        ];
    }

    /**
     * Resolve the currently active project from session, clearing stale IDs.
     */
    public static function activeFromSession(): ?self
    {
        $activeProjectId = session('active_project_id');

        if (! $activeProjectId) {
            return null;
        }

        $project = self::query()->find($activeProjectId);

        if (! $project) {
            session()->forget('active_project_id');

            return null;
        }

        return $project;
    }
}
