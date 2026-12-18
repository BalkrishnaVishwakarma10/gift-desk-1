<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\BlueDartService;
use App\Services\Orders\OrderService;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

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
        'alternate_phone',
        'order_date',
        'target_date',
        'dob',
        'status',
        'printing_status',
        'shipment_status',
        'is_stuck',
        'stuck_reason',
        'stuck_detected_at',
        'current_location',
        'last_movement_at',
        'last_tracking_at',
        'expected_delivery_at',
        'normalized_shipment_status',
        'movement_summary',
        'courier_name',
        'ship_id',
        'reference_id',
        'shipment_id',
        'manifest_id',
        'shipping_address',
        'address_line1',
        'address_line2',
        'landmark',
        'billing_address',
        'notes',
        'shipping_cost',
        'imported_from',
        'length',
        'width',
        'height',
        'weight',
        'city',
        'state',
        'pincode',
        'zone',
        'amount',
        'box_pack_size',
        'awb_number',
        'tracking_url',
        'shipped_at',
        'rto_decision',
        'rto_disposition',
        'rto_decision_notes',
        'rto_decided_at',
        'rto_decided_by',
        'reship_count',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'target_date' => 'date',
            'dob' => 'date',
            'is_stuck' => 'boolean',
            'stuck_detected_at' => 'datetime',
            'last_movement_at' => 'datetime',
            'last_tracking_at' => 'datetime',
            'expected_delivery_at' => 'datetime',
            'shipped_at' => 'datetime',
            'rto_decided_at' => 'datetime',
            'reship_count' => 'integer',
            'movement_summary' => 'array',
            'shipping_cost' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'weight' => 'decimal:2',
            'amount' => 'decimal:2',
            'box_pack_size' => 'integer',
        ];
    }

    public function getEffectiveBoxPackSizeAttribute(): int
    {
        if (! empty($this->attributes['box_pack_size']) && (int) $this->attributes['box_pack_size'] >= 1) {
            return (int) $this->attributes['box_pack_size'];
        }

        $project = $this->project ?? ($this->project_id ? Project::find($this->project_id) : null);

        return max(1, (int) ($project?->box_pack_size ?? 1));
    }

    public function getAmountAttribute($value): float
    {
        $val = (float) $value;
        if ($val > 0) {
            return $val;
        }

        $project = $this->project ?? ($this->project_id ? Project::find($this->project_id) : null);
        $projectAmount = (float) ($project?->amount ?? 0);
        if ($projectAmount > 0) {
            $packSize = $this->effective_box_pack_size;
            return $projectAmount * $packSize;
        }

        return $val;
    }

    public function getDobAttribute(): ?Carbon
    {
        $val = $this->attributes['target_date'] ?? $this->attributes['dob'] ?? null;
        if (! $val) {
            return null;
        }

        return $val instanceof Carbon ? $val : Carbon::parse($val);
    }

    public function setDobAttribute($value): void
    {
        if ($value instanceof \DateTimeInterface) {
            $this->attributes['target_date'] = $value->format('Y-m-d');
        } elseif (is_string($value) && trim($value) !== '') {
            $this->attributes['target_date'] = OrderService::normalizeTargetDate($value) ?: $value;
        } else {
            $this->attributes['target_date'] = $value;
        }
    }

    public function getEffectiveTargetDateAttribute(): ?Carbon
    {
        return $this->target_date ?? $this->dob;
    }

    public function getShipByDateAttribute(): ?Carbon
    {
        $target = $this->effective_target_date;

        return $target ? $target->copy()->subDays(6) : null;
    }

    public function getDaysUntilTargetDateAttribute(): ?int
    {
        $target = $this->effective_target_date;
        if (! $target) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($target->copy()->startOfDay(), false);
    }

    public function getDaysUntilDobAttribute(): ?int
    {
        return $this->days_until_target_date;
    }

    public function getTargetDispatchStatusAttribute(): ?string
    {
        $target = $this->effective_target_date;
        if (! $target) {
            return null;
        }
        $today = now()->startOfDay();
        $targetDay = $target->copy()->startOfDay();
        $shipByDate = $this->ship_by_date?->copy()->startOfDay();

        if ($targetDay->isPast() && ! $targetDay->isToday()) {
            return 'overdue';
        }
        if ($shipByDate && $shipByDate->isPast() && ! $shipByDate->isToday()) {
            return 'overdue';
        }
        if ($shipByDate && $shipByDate->isToday()) {
            return 'due_today';
        }
        if ($targetDay->diffInDays($today, false) >= 0 && $targetDay->diffInDays($today, false) <= 6) {
            return 'due_today';
        }
        if ($targetDay->isFuture() && $targetDay->diffInDays($today, false) <= 12) {
            return 'upcoming';
        }

        return 'normal';
    }

    public function getDobDispatchStatusAttribute(): ?string
    {
        return $this->target_dispatch_status;
    }

    public function getOccasionContextAttribute(): array
    {
        $occasion = trim((string) ($this->project?->occasion ?? ''));
        $lower = strtolower($occasion);

        if (str_contains($lower, 'birth') || str_contains($lower, 'bday')) {
            return [
                'type' => 'birthday',
                'label' => $occasion ?: 'Birthday',
                'short_label' => 'Birthday',
                'icon' => '🎂',
                'badge_class' => 'badge-birthday',
                'color' => '#b3261e',
                'bg' => 'var(--color-danger-soft)',
            ];
        }

        if (str_contains($lower, 'anniversary') || str_contains($lower, 'work') || str_contains($lower, 'joining') || str_contains($lower, 'doj')) {
            return [
                'type' => 'anniversary',
                'label' => $occasion ?: 'Work Anniversary',
                'short_label' => 'Anniversary',
                'icon' => '🎉',
                'badge_class' => 'badge-anniversary',
                'color' => '#1d4ed8',
                'bg' => 'var(--color-info-soft)',
            ];
        }

        if (str_contains($lower, 'diwali') || str_contains($lower, 'festival') || str_contains($lower, 'new year') || str_contains($lower, 'christmas') || str_contains($lower, 'eid') || str_contains($lower, 'holi')) {
            return [
                'type' => 'festival',
                'label' => $occasion ?: 'Festival',
                'short_label' => 'Festival',
                'icon' => '🪔',
                'badge_class' => 'badge-festival',
                'color' => '#8a5b00',
                'bg' => 'var(--color-warning-soft)',
            ];
        }

        if (! empty($occasion)) {
            return [
                'type' => 'custom',
                'label' => $occasion,
                'short_label' => $occasion,
                'icon' => '🎁',
                'badge_class' => 'badge-custom-occasion',
                'color' => '#2f6d4f',
                'bg' => 'var(--color-brand-soft)',
            ];
        }

        return [
            'type' => 'target',
            'label' => 'Target Delivery',
            'short_label' => 'Target',
            'icon' => '🎯',
            'badge_class' => 'badge-target-date',
            'color' => '#2f6d4f',
            'bg' => 'var(--color-brand-soft)',
        ];
    }

    public function getManifestedAtDateAttribute(): ?Carbon
    {
        $status = strtolower((string) ($this->shipment_status ?? ''));
        if (! in_array($status, ['manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'shipped', 'rto', 'rto_delivered'], true)) {
            return null;
        }

        if ($this->manifest && ($this->manifest->manifested_at || $this->manifest->created_at)) {
            $date = $this->manifest->manifested_at ?? $this->manifest->created_at;

            return $date instanceof Carbon ? $date : Carbon::parse($date);
        }

        if ($this->manifestItem) {
            if ($this->manifestItem->manifest && ($this->manifestItem->manifest->manifested_at || $this->manifestItem->manifest->created_at)) {
                $date = $this->manifestItem->manifest->manifested_at ?? $this->manifestItem->manifest->created_at;

                return $date instanceof Carbon ? $date : Carbon::parse($date);
            }
            if ($this->manifestItem->scanned_at || $this->manifestItem->created_at) {
                $date = $this->manifestItem->scanned_at ?? $this->manifestItem->created_at;

                return $date instanceof Carbon ? $date : Carbon::parse($date);
            }
        }

        if ($this->shipped_at) {
            return $this->shipped_at instanceof Carbon
                ? $this->shipped_at
                : Carbon::parse($this->shipped_at);
        }

        $manifestLog = $this->shipmentLogs()
            ->whereIn('shipment_status', ['manifested', 'in_transit'])
            ->oldest()
            ->first();
        if ($manifestLog?->created_at) {
            $date = $manifestLog->created_at;

            return $date instanceof Carbon ? $date : Carbon::parse($date);
        }

        if ($this->latest_shipment_log?->created_at) {
            $date = $this->latest_shipment_log->created_at;

            return $date instanceof Carbon ? $date : Carbon::parse($date);
        }

        return $this->updated_at
            ? ($this->updated_at instanceof Carbon ? $this->updated_at : Carbon::parse($this->updated_at))
            : null;
    }

    public function getDeliveredAtDateAttribute(): ?Carbon
    {
        $status = strtolower((string) ($this->shipment_status ?? ''));
        if ($status !== 'delivered') {
            return null;
        }

        // 1. Check shipment logs for delivered event
        $deliveredLog = $this->shipmentLogs()
            ->where(function ($q) {
                $q->where('shipment_status', 'delivered')
                    ->orWhere('remarks', 'like', '%Delivered%')
                    ->orWhere('remarks', 'like', '%delivered%');
            })
            ->latest()
            ->first();

        if ($deliveredLog) {
            $raw = $deliveredLog->awb_response;
            if (is_array($raw)) {
                $latestDate = $raw['data']['latest']['updatedAt'] ?? ($raw['latest']['updatedAt'] ?? null);
                if ($latestDate) {
                    try {
                        return Carbon::parse($latestDate);
                    } catch (\Throwable) {
                    }
                }

                $statuses = $raw['data']['statuses'] ?? ($raw['statuses'] ?? ($raw['events'] ?? []));
                if (is_array($statuses)) {
                    foreach ($statuses as $st) {
                        $code = strtoupper((string) ($st['statusCode'] ?? ($st['label'] ?? ($st['status'] ?? ''))));
                        if (str_contains($code, 'DELIVERED')) {
                            $ts = $st['timestamp'] ?? ($st['status_date'] ?? null);
                            if ($ts) {
                                try {
                                    return Carbon::parse($ts);
                                } catch (\Throwable) {
                                }
                            }
                        }
                    }
                }

                $scans = $raw['scans']
                    ?? ($raw['data']['tracking']
                    ?? ($raw['data']['scans']
                    ?? ($raw['data']['scan_detail']
                    ?? ($raw['data']['scan_details'] ?? []))));
                if (is_array($scans)) {
                    foreach ($scans as $scan) {
                        $scanStatus = strtoupper((string) ($scan['status'] ?? ($scan['scandetail'] ?? ($scan['scantype'] ?? ''))));
                        if (str_contains($scanStatus, 'DELIVERED')) {
                            $ts = $scan['scan_date_time'] ?? ($scan['date'] ?? ($scan['timestamp'] ?? null));
                            if ($ts) {
                                try {
                                    return Carbon::parse($ts);
                                } catch (\Throwable) {
                                }
                            }
                        }
                    }
                }
            }

            if ($deliveredLog->created_at) {
                return $deliveredLog->created_at instanceof Carbon
                    ? $deliveredLog->created_at
                    : Carbon::parse($deliveredLog->created_at);
            }
        }

        // 2. Check latest shipment log awb_response
        if ($this->latest_shipment_log?->awb_response) {
            $raw = $this->latest_shipment_log->awb_response;
            if (is_array($raw)) {
                $statuses = $raw['data']['statuses'] ?? ($raw['statuses'] ?? ($raw['events'] ?? []));
                if (is_array($statuses)) {
                    foreach ($statuses as $st) {
                        $code = strtoupper((string) ($st['statusCode'] ?? ($st['label'] ?? ($st['status'] ?? ''))));
                        if (str_contains($code, 'DELIVERED')) {
                            $ts = $st['timestamp'] ?? ($st['status_date'] ?? null);
                            if ($ts) {
                                try {
                                    return Carbon::parse($ts);
                                } catch (\Throwable) {
                                }
                            }
                        }
                    }
                }
            }
        }

        // 3. Check last_movement_at if set
        if ($this->last_movement_at) {
            return $this->last_movement_at instanceof Carbon
                ? $this->last_movement_at
                : Carbon::parse($this->last_movement_at);
        }

        // 4. Fallback to order updated_at
        return $this->updated_at
            ? ($this->updated_at instanceof Carbon ? $this->updated_at : Carbon::parse($this->updated_at))
            : null;
    }

    public function isRtoDelivered(): bool
    {
        $status = strtolower((string) ($this->shipment_status ?? ''));
        if ($status === 'rto_delivered') {
            return true;
        }

        if ($status === 'rto') {
            $log = $this->latest_shipment_log;
            if ($log) {
                $rem = strtoupper((string) ($log->remarks ?? ''));
                $isRemUndelivered = str_contains($rem, 'UNDELIVERED') || str_contains($rem, 'OUT FOR DELIVERY') || str_contains($rem, 'OFD');
                if (! $isRemUndelivered && (str_contains($rem, 'RTO DELIVERED') || str_contains($rem, 'RETURN DELIVERED') || str_contains($rem, 'RETURN_DELIVERED') || str_contains($rem, 'DELIVERED TO ORIGIN') || str_contains($rem, 'DELIVERED TO SHIPPER'))) {
                    return true;
                }
                $awbData = $log->awb_response ?? [];
                if (is_array($awbData)) {
                    $latest = $awbData['data']['latest'] ?? ($awbData['latest'] ?? []);
                    $latestText = strtoupper((string) ($latest['status'] ?? ($latest['label'] ?? '')));
                    $isScanNotDelivered = str_contains($latestText, 'UNDELIVERED') || str_contains($latestText, 'OUT FOR DELIVERY') || str_contains($latestText, 'OFD');
                    if (! $isScanNotDelivered && str_contains($latestText, 'DELIVERED') && (str_contains($latestText, 'RTO') || str_contains($latestText, 'RETURN'))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function isRtoActionRequired(): bool
    {
        return $this->isRtoDelivered() && empty($this->rto_decision);
    }

    public function getShipmentAgeDaysAttribute(): ?int
    {
        $manifestDate = $this->manifested_at_date;

        if (! $manifestDate) {
            return null;
        }

        $status = strtolower((string) ($this->shipment_status ?? ''));

        // When delivered: calculate age from manifest date to delivered date (stop calculating further)
        if ($status === 'delivered') {
            $deliveredDate = $this->delivered_at_date ?: ($this->updated_at ?: now());
            $endDate = $deliveredDate instanceof Carbon ? $deliveredDate : Carbon::parse($deliveredDate);

            return max(0, (int) $manifestDate->startOfDay()->diffInDays($endDate->startOfDay(), false));
        }

        // Before delivered (manifested, in_transit, ofd, ndr, etc.): calculate from manifest date to today
        return max(0, (int) $manifestDate->startOfDay()->diffInDays(now()->startOfDay(), false));
    }

    public function scopeDueForTargetDateShipping(Builder $query, int $leadDays = 6): Builder
    {
        return $query->whereNotNull('target_date')
            ->where(function ($q) {
                $q->whereNull('shipment_status')
                    ->orWhere('shipment_status', '')
                    ->orWhereIn('shipment_status', ['not_booked', 'ready_for_packing', 'pending']);
            })
            ->whereDate('target_date', '<=', now()->addDays($leadDays)->toDateString());
    }

    public function scopeDueForBirthdayShipping(Builder $query, int $leadDays = 6): Builder
    {
        return $this->scopeDueForTargetDateShipping($query, $leadDays);
    }

    protected static function booted(): void
    {
        self::saving(function (Order $order) {
            $rawAmount = (float) ($order->getAttributes()['amount'] ?? 0);
            if ($rawAmount <= 0 && $order->project_id) {
                $project = $order->project ?? Project::find($order->project_id);
                if ($project && $project->amount > 0) {
                    $packSize = max(1, (int) ($order->box_pack_size ?: ($project->box_pack_size ?? 1)));
                    $order->amount = (float) $project->amount * $packSize;
                }
            }

            if (! empty($order->address_line1) && empty($order->shipping_address)) {
                $order->shipping_address = $order->formatted_shipping_address;
            }

            $rawTarget = ! empty($order->target_date) ? $order->target_date : (! empty($order->dob) ? $order->dob : null);
            if (! empty($rawTarget)) {
                $targetStr = is_string($rawTarget)
                    ? $rawTarget
                    : ($rawTarget instanceof \DateTimeInterface ? $rawTarget->format('Y-m-d') : null);

                if ($targetStr) {
                    $normalized = OrderService::normalizeTargetDate($targetStr);
                    if ($normalized) {
                        $order->target_date = $normalized;
                    }
                }
            }

            $resolvedState = '';
            if (! empty($order->state) && $order->state !== 'Unknown' && (! $order->isDirty('pincode') || $order->isDirty('state'))) {
                $resolvedState = trim((string) $order->state);
            } else {
                $derived = trim((string) self::getStateFromPincode((string) $order->extracted_pincode));
                if ($derived === '' || $derived === 'Unknown') {
                    $derived = trim((string) $order->extracted_state);
                }
                if ($derived !== '' && $derived !== 'Unknown') {
                    $resolvedState = $derived;
                }
            }

            if ($resolvedState !== '' && Schema::hasColumn('orders', 'state') && (empty($order->state) || ($order->isDirty('pincode') && ! $order->isDirty('state')))) {
                $order->state = $resolvedState;
            }

            if (empty($order->zone) && $resolvedState !== '') {
                $order->zone = self::getZoneFromState($resolvedState) ?: null;
            }
        });
    }

    public function getFormattedShippingAddressAttribute(): string
    {
        $parts = array_filter([
            ! empty($this->address_line1) ? trim((string) $this->address_line1) : null,
            ! empty($this->address_line2) ? trim((string) $this->address_line2) : null,
            ! empty($this->landmark) ? 'Landmark: '.trim((string) $this->landmark) : null,
        ]);

        if (! empty($parts)) {
            if (empty($this->address_line1) && ! empty($this->shipping_address)) {
                array_unshift($parts, trim((string) $this->shipping_address));
            }

            return implode(', ', array_unique($parts));
        }

        return (string) ($this->shipping_address ?? '');
    }

    /**
     * Mask the second half of a phone number for privacy on printed labels (e.g. 12345*****).
     */
    public static function maskPhone(?string $phone): string
    {
        $clean = trim((string) $phone);
        if ($clean === '') {
            return '';
        }

        $len = mb_strlen($clean);
        if ($len === 1) {
            return '*';
        }

        $visibleCount = (int) ceil($len / 2);

        return mb_substr($clean, 0, $visibleCount).str_repeat('*', $len - $visibleCount);
    }

    public function getFullAddressAttribute(): string
    {
        $base = $this->formatted_shipping_address;
        $city = trim($this->extracted_city ?? $this->city ?? '');
        $pincode = trim($this->extracted_pincode ?? $this->pincode ?? '');

        $parts = array_filter([
            $base ?: null,
            $city ?: null,
            $pincode ?: null,
        ]);

        return implode(', ', $parts);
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

    public function manifestItem(): HasOne
    {
        return $this->hasOne(ManifestItem::class)->latestOfMany();
    }

    public function orderNotes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest();
    }

    public function manifest(): BelongsTo
    {
        return $this->belongsTo(Manifest::class, 'manifest_id');
    }

    public function shipmentLog(): BelongsTo
    {
        return $this->belongsTo(ShipmentLog::class, 'shipment_id');
    }

    public function rtoDecidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rto_decided_by');
    }

    public function getCityAndPincodeAttribute(): string
    {
        $city = trim($this->city ?? '');
        $pincode = trim($this->pincode ?? '');

        if ($city !== '' && $pincode !== '') {
            return $city.' - '.$pincode;
        }

        // Fallback: extract from shipping address
        $address = $this->shipping_address;
        if (empty($address)) {
            return ($city ?: '').($pincode ? ' - '.$pincode : '') ?: '—';
        }

        // Extract pincode (look for 6 digit number)
        if (empty($pincode) && preg_match('/\b\d{6}\b/', $address, $matches)) {
            $pincode = $matches[0];
        }

        // Extract city
        if (empty($city)) {
            $lines = array_map('trim', preg_split('/[\n,]/', $address));
            $lines = array_filter($lines);
            foreach (array_reverse($lines) as $line) {
                if ($pincode && str_contains($line, $pincode)) {
                    $line = trim(str_replace($pincode, '', $line));
                    $line = trim($line, ' -');
                }

                $states = ['maharashtra', 'gujarat', 'karnataka', 'haryana', 'punjab', 'rajasthan', 'uttar pradesh', 'madhya pradesh', 'tamil nadu', 'kerala', 'andhra pradesh', 'telangana', 'west bengal', 'bihar', 'odisha', 'delhi', 'goa', 'assam', 'india', 'state', 'pin', 'code'];
                if (in_array(strtolower($line), $states)) {
                    continue;
                }

                if (! empty($line) && ! preg_match('/^\d+$/', $line) && strlen($line) < 30) {
                    $city = $line;
                    break;
                }
            }
        }

        if ($city !== '' && $pincode !== '') {
            return $city.' - '.$pincode;
        }

        return ($city ?: '').($pincode ? ' - '.$pincode : '') ?: '—';
    }

    public function latestShipmentLog(): HasOne
    {
        return $this->hasOne(ShipmentLog::class)->latestOfMany();
    }

    public function getLatestShipmentLogAttribute(): ?ShipmentLog
    {
        if ($this->relationLoaded('latestShipmentLog')) {
            return $this->getRelation('latestShipmentLog');
        }
        if ($this->relationLoaded('shipmentLogs')) {
            return $this->shipmentLogs->sortByDesc('id')->first();
        }

        return $this->latestShipmentLog()->first();
    }

    public function hasLostShipment(): bool
    {
        if ($this->relationLoaded('latestShipmentLog') && $this->latestShipmentLog?->shipment_status === 'lost') {
            return true;
        }

        if ($this->relationLoaded('shipmentLogs')) {
            return $this->shipmentLogs->contains(fn ($log) => $log->shipment_status === 'lost');
        }

        return $this->shipmentLogs()->where('shipment_status', 'lost')->exists();
    }

    public function latestLostShipmentLog(): ?ShipmentLog
    {
        if ($this->relationLoaded('shipmentLogs')) {
            return $this->shipmentLogs->where('shipment_status', 'lost')->sortByDesc('id')->first();
        }

        return $this->shipmentLogs()->where('shipment_status', 'lost')->latest('id')->first();
    }

    public function calculateNewShippingCost(float $newCost): float
    {
        if ($this->hasLostShipment() && $this->shipment_status !== 'booked') {
            return round((float) $this->shipping_cost + $newCost, 2);
        }

        return round($newCost, 2);
    }

    public function getTrackingUrlAttribute(?string $value): string
    {
        if (in_array($this->shipment_status, ['not_booked', 'cancelled'], true)) {
            return '#';
        }

        $awb = trim((string) ($this->attributes['awb_number'] ?? $this->awb_number ?? ''));
        if (empty($awb)) {
            $latestLog = $this->latest_shipment_log;
            if ($latestLog && ! in_array($latestLog->shipment_status, ['cancelled', 'lost'], true)) {
                $awb = trim((string) ($latestLog->tracking_number ?? ''));
            }
        }

        if (empty($awb)) {
            return (! empty($value) && $value !== '#') ? $value : '#';
        }

        if (! empty($value) && filter_var($value, FILTER_VALIDATE_URL) && ! in_array(rtrim($value, '/'), ['#', 'https://tracking.shreemaruti.com', 'https://www.shreemaruticourier.com', 'https://shipmozo.com', 'https://www.bluedart.com'], true)) {
            return $value;
        }

        $courier = strtolower(trim((string) ($this->attributes['courier_name'] ?? $this->courier_name ?? $this->latest_shipment_log?->courier_name ?? '')));
        if (str_contains($courier, 'maruti') || str_contains($courier, 'shree')) {
            return "https://www.shreemaruticourier.com/track-consignment/?consignment_no={$awb}";
        }
        if (str_contains($courier, 'bluedart') || str_contains($courier, 'blue')) {
            return "https://www.bluedart.com/tracking?handler=tracking&awb={$awb}";
        }
        if (str_contains($courier, 'mozo') || str_contains($courier, 'shipmozo')) {
            return "https://shipmozo.com/track?awb={$awb}";
        }
        if (str_contains($courier, 'delhivery')) {
            return "https://www.delhivery.com/track/package/{$awb}";
        }
        return "https://www.google.com/search?q=track+package+{$awb}";
    }

    public function getAwbNumberAttribute(?string $value): ?string
    {
        if (in_array($this->shipment_status, ['not_booked', 'cancelled'], true)) {
            return null;
        }

        if (! empty($value)) {
            return $value;
        }

        $latestLog = $this->latest_shipment_log;
        if ($latestLog && ! empty($latestLog->tracking_number) && ! in_array($latestLog->shipment_status, ['cancelled', 'lost'], true)) {
            return $latestLog->tracking_number;
        }

        return null;
    }

    public function getExtractedPincodeAttribute(): string
    {
        $pincode = trim($this->pincode ?? '');
        if (! empty($pincode)) {
            return $pincode;
        }
        if (preg_match('/\b\d{6}\b/', $this->shipping_address ?? '', $matches)) {
            return $matches[0];
        }

        return '';
    }

    public function getExtractedCityAttribute(): string
    {
        $city = trim($this->city ?? '');
        if (! empty($city)) {
            return $city;
        }
        // Extract city from shipping address
        $address = $this->shipping_address;
        if (empty($address)) {
            return '—';
        }
        $pincode = $this->extracted_pincode;
        $lines = array_map('trim', preg_split('/[\n,]/', $address));
        $lines = array_filter($lines);
        foreach (array_reverse($lines) as $line) {
            if ($pincode && str_contains($line, $pincode)) {
                $line = str_replace($pincode, '', $line);
            }
            $line = trim($line, " \t\n\r\0\x0B-,");
            if (! empty($line) && strlen($line) > 2 && ! preg_match('/\d/', $line)) {
                return $line;
            }
        }

        return '—';
    }

    public function getBestCourierSuggestionAttribute(): string
    {
        $length = floatval($this->length ?? 0);
        $width = floatval($this->width ?? 0);
        $height = floatval($this->height ?? 0);
        $weight = floatval($this->weight ?? 0);

        if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0) {
            return '—';
        }

        $pincode = $this->extracted_pincode;
        if (! $pincode || ! preg_match('/^\d{6}$/', $pincode)) {
            return 'Not Available';
        }

        $settingsHash = md5(Setting::getValue('courier_partners', '[]'));
        $cacheKey = "order_suggestion_{$this->id}_{$pincode}_{$weight}_{$length}_{$width}_{$height}_{$settingsHash}";

        return Cache::remember($cacheKey, 86400, function () use ($length, $width, $height, $weight, $pincode) {
            // Resolve origin warehouse
            $warehouse = Warehouse::query()->orderBy('name')->first();
            $pickupPincode = $warehouse->pincode ?? '412201';
            $originState = $warehouse->state ?? 'Maharashtra';
            $originCity = $warehouse->city ?? 'Pune';

            $deliveryPincode = $pincode;
            $destState = $this->extracted_state;
            $destCity = $this->extracted_city;

            // Retrieve settings via centralized helper
            $bluedartPartner = Setting::getCourierPartner('bluedart');
            $shipmozoPartner = Setting::getCourierPartner('shipmozo');
            $marutiPartner   = Setting::getCourierPartner('maruti');

            $options = [];

            // 1. Blue Dart Calculation
            if ($bluedartPartner) {
                try {
                    $bluedartService = resolve(BlueDartService::class);
                    $res = $bluedartService->calculateRate(
                        $bluedartPartner,
                        $pickupPincode,
                        $deliveryPincode,
                        $weight, // grams (DB now stores grams)
                        $length,
                        $width,
                        $height,
                        false, // isCod
                        0.0,   // orderAmount
                        false, // isRvp
                        $originState,
                        $destState
                    );
                    if ($res && ($res['serviceable'] ?? false)) {
                        $bdZone = $res['zone'] ?? 1;
                        $bluedartEta = match ($bdZone) {
                            1 => '1-2 days',
                            2 => '2-3 days',
                            3 => '2-4 days',
                            4 => '4-5 days',
                            5 => '5-7 days',
                            default => '3-5 days'
                        };
                        $options[] = [
                            'name' => 'Bluedart',
                            'rate' => $res['rate'],
                            'eta' => $bluedartEta,
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning('[Suggestion] Bluedart calculation failed: '.$e->getMessage());
                }
            }

            // 2. Shipmozo Calculation
            if ($shipmozoPartner) {
                try {
                    $shipmozoService = resolve(ShipmozoService::class);
                    $res = $shipmozoService->calculateRate(
                        $shipmozoPartner,
                        $pickupPincode,
                        $deliveryPincode,
                        $weight, // grams (DB now stores grams)
                        $length,
                        $width,
                        $height,
                        $originState,
                        $destState,
                        $originCity,
                        $destCity,
                        floatval(($this->amount ?? 0) > 0 ? $this->amount : 1000)
                    );
                    if ($res && ($res['serviceable'] ?? false)) {
                        $options[] = [
                            'name' => 'Shipmozo',
                            'rate' => $res['rate'],
                            'eta' => $res['eta'] ?? '3-5 days',
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning('[Suggestion] Shipmozo calculation failed: '.$e->getMessage());
                }
            }

            // 3. Shree Maruti Calculation
            if ($marutiPartner && ($marutiPartner['is_active'] ?? false)) {
                try {
                    $marutiService = resolve(ShreeMarutiService::class);
                    $activeMaruti = $marutiPartner;
                    $authRes = $marutiService->authenticate($activeMaruti);
                    if ($authRes['success'] && ! empty($authRes['token'])) {
                        $rateRes = $marutiService->calculateRate($activeMaruti, $authRes['token'], [
                            'from_pincode' => $pickupPincode,
                            'to_pincode' => $deliveryPincode,
                            'weight_grams' => $weight,
                            'length' => $length,
                            'width' => $width,
                            'height' => $height,
                        ]);
                        if ($rateRes && ($rateRes['success'] ?? false) && floatval($rateRes['rate'] ?? 0) > 0) {
                            $options[] = [
                                'name' => 'Shree Maruti',
                                'rate' => floatval($rateRes['rate']),
                                'eta' => '3-4 days',
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('[Suggestion] Shree Maruti calculation failed: '.$e->getMessage());
                }
            }

            if (empty($options)) {
                return 'Not Available';
            }

            // Sort options by rate ascending
            usort($options, function ($a, $b) {
                return $a['rate'] <=> $b['rate'];
            });

            $best = $options[0];

            return '<span style="font-weight:600; font-size:0.79rem;">'.$best['name'].'</span><br><span class="muted" style="font-size:0.75rem;">₹'.number_format($best['rate'], 2).' | '.($best['eta'] !== 'None' ? 'ETA '.$best['eta'] : 'ETA None').'</span>';
        });
    }

    public static function getStateFromPincode(string $pincode): string
    {
        static $prefix3Mappings = [
            '194' => 'Ladakh',
            '246' => 'Uttarakhand', '248' => 'Uttarakhand', '249' => 'Uttarakhand', '262' => 'Uttarakhand', '263' => 'Uttarakhand',
            '403' => 'Goa',
            '605' => 'Puducherry',
            '737' => 'Sikkim',
            '744' => 'Andaman and Nicobar Islands',
            '790' => 'Arunachal Pradesh', '791' => 'Arunachal Pradesh', '792' => 'Arunachal Pradesh',
            '793' => 'Meghalaya', '794' => 'Meghalaya',
            '795' => 'Manipur',
            '796' => 'Mizoram',
            '797' => 'Nagaland', '798' => 'Nagaland',
            '799' => 'Tripura',
            '814' => 'Jharkhand', '815' => 'Jharkhand', '816' => 'Jharkhand',
            '825' => 'Jharkhand', '826' => 'Jharkhand', '827' => 'Jharkhand', '828' => 'Jharkhand', '829' => 'Jharkhand',
            '831' => 'Jharkhand', '832' => 'Jharkhand', '833' => 'Jharkhand', '834' => 'Jharkhand', '835' => 'Jharkhand',
        ];

        static $mappings = null;
        if ($mappings === null) {
            $mappings = [
                '11' => 'Delhi',
                '12' => 'Haryana', '13' => 'Haryana',
                '14' => 'Punjab', '15' => 'Punjab',
                '16' => 'Chandigarh',
                '17' => 'Himachal Pradesh',
                '18' => 'Jammu and Kashmir', '19' => 'Jammu and Kashmir',
                '20' => 'Uttar Pradesh', '21' => 'Uttar Pradesh', '22' => 'Uttar Pradesh', '23' => 'Uttar Pradesh', '24' => 'Uttar Pradesh', '25' => 'Uttar Pradesh', '26' => 'Uttar Pradesh', '27' => 'Uttar Pradesh', '28' => 'Uttar Pradesh',
                '30' => 'Rajasthan', '31' => 'Rajasthan', '32' => 'Rajasthan', '33' => 'Rajasthan', '34' => 'Rajasthan',
                '36' => 'Gujarat', '37' => 'Gujarat', '38' => 'Gujarat', '39' => 'Gujarat',
                '40' => 'Maharashtra', '41' => 'Maharashtra', '42' => 'Maharashtra', '43' => 'Maharashtra', '44' => 'Maharashtra',
                '45' => 'Madhya Pradesh', '46' => 'Madhya Pradesh', '47' => 'Madhya Pradesh', '48' => 'Madhya Pradesh',
                '49' => 'Chhattisgarh',
                '50' => 'Telangana',
                '51' => 'Andhra Pradesh', '52' => 'Andhra Pradesh', '53' => 'Andhra Pradesh',
                '56' => 'Karnataka', '57' => 'Karnataka', '58' => 'Karnataka', '59' => 'Karnataka',
                '60' => 'Tamil Nadu', '61' => 'Tamil Nadu', '62' => 'Tamil Nadu', '63' => 'Tamil Nadu', '64' => 'Tamil Nadu',
                '67' => 'Kerala', '68' => 'Kerala', '69' => 'Kerala',
                '70' => 'West Bengal', '71' => 'West Bengal', '72' => 'West Bengal', '73' => 'West Bengal', '74' => 'West Bengal',
                '75' => 'Odisha', '76' => 'Odisha', '77' => 'Odisha',
                '78' => 'Assam',
                '79' => 'North East States',
                '80' => 'Bihar', '81' => 'Bihar', '82' => 'Bihar', '83' => 'Bihar', '84' => 'Bihar', '85' => 'Bihar',
            ];
        }

        $cleanPin = trim($pincode);
        $prefix3 = substr($cleanPin, 0, 3);
        if ($prefix3 !== '' && isset($prefix3Mappings[$prefix3])) {
            return $prefix3Mappings[$prefix3];
        }

        $prefix = substr($cleanPin, 0, 2);

        return $mappings[$prefix] ?? 'Unknown';
    }

    public static function getZoneFromState(string $stateName): string
    {
        $state = strtolower(str_replace([' ', '-', '&', '_'], '', $stateName));

        static $regions = null;
        if ($regions === null) {
            $regions = [
                'North' => ['delhi', 'haryana', 'punjab', 'chandigarh', 'himachalpradesh', 'uttarpradesh', 'uttarakhand', 'rajasthan', 'jammuandkashmir', 'jammukashmir', 'jammu', 'kashmir', 'ladakh'],
                'East' => ['bihar', 'odisha', 'orissa', 'westbengal', 'jharkhand'],
                'West' => ['maharashtra', 'goa', 'madhyapradesh', 'chhattisgarh', 'gujarat', 'diudaman', 'dadranagarhaveli'],
                'South' => ['karnataka', 'tamilnadu', 'kerala', 'andhrapradesh', 'telangana', 'pondicherry', 'puducherry'],
                'North East' => ['nagaland', 'mizoram', 'manipur', 'meghalaya', 'arunachalpradesh', 'tripura', 'sikkim', 'assam', 'northeaststates'],
            ];
        }

        foreach ($regions as $region => $states) {
            if (in_array($state, $states, true)) {
                return $region;
            }
        }

        return '';
    }

    public static function getPincodePrefixesForZone(string $zone): array
    {
        $normalized = strtolower(trim($zone));

        return match ($normalized) {
            'north' => ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23', '24', '25', '26', '27', '28', '30', '31', '32', '33', '34'],
            'west' => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46', '47', '48', '49'],
            'south' => ['50', '51', '52', '53', '56', '57', '58', '59', '60', '61', '62', '63', '64', '67', '68', '69'],
            'east' => ['70', '71', '72', '73', '74', '75', '76', '77', '80', '81', '82', '83', '84', '85'],
            'north east', 'northeast', 'ne' => ['78', '79', '737'],
            default => [],
        };
    }

    public function getExtractedZoneAttribute(): string
    {
        if (! empty($this->zone)) {
            return $this->zone;
        }

        $state = $this->extracted_state;
        if (! empty($state) && $state !== 'Unknown') {
            return self::getZoneFromState($state);
        }

        return '';
    }

    public function getExtractedStateAttribute(): string
    {
        if (! empty($this->attributes['state']) && $this->attributes['state'] !== 'Unknown') {
            return (string) $this->attributes['state'];
        }

        $address = strtolower(trim(($this->shipping_address ?? '').' '.($this->address_line2 ?? '')));
        if (! empty($address)) {
            $statesList = [
                'maharashtra', 'gujarat', 'karnataka', 'haryana', 'punjab', 'rajasthan', 'uttar pradesh', 'uttarpradesh', 'uttarakhand', 'madhya pradesh', 'madhyapradesh', 'tamil nadu', 'tamilnadu', 'kerala', 'andhra pradesh', 'andhrapradesh', 'telangana', 'west bengal', 'westbengal', 'bihar', 'jharkhand', 'odisha', 'orissa', 'delhi', 'goa', 'assam', 'sikkim', 'nagaland', 'mizoram', 'manipur', 'meghalaya', 'tripura', 'arunachal pradesh', 'arunachal', 'jammu and kashmir', 'jammu', 'kashmir', 'ladakh', 'chhattisgarh', 'puducherry', 'chandigarh', 'himachal pradesh',
            ];
            foreach ($statesList as $state) {
                if (str_contains($address, $state)) {
                    return ucwords($state);
                }
            }
        }

        return self::getStateFromPincode($this->extracted_pincode);
    }

    /**
     * Resolve all plant items for this order with quantities based on the project's box pack size.
     *
     * @return array<int, array{id: int|string, product_name: string, sku: string, quantity: int, max_qty: int, unit_price: float, line_total: float}>
     */
    public function resolvePlantItems(): array
    {
        $project = $this->project ?? ($this->project_id ? Project::find($this->project_id) : null);
        $packSize = max(1, (int) ($this->box_pack_size ?: ($project?->box_pack_size ?? 1)));
        $itemUnitPrice = (float) ($project?->amount ?? 0);
        $orderAmount = floatval(($this->amount > 0) ? $this->amount : ($itemUnitPrice * $packSize));

        // 1. Gather candidate plant names from Project
        $plantCandidates = [];

        if ($project) {
            // Check plant_items array
            if (is_array($project->plant_items) && count($project->plant_items) > 0) {
                foreach ($project->plant_items as $pItem) {
                    $name = trim((string) ($pItem['name'] ?? ''));
                    if ($name !== '') {
                        $plantCandidates[] = [
                            'name' => $name,
                            'quantity' => max(0, (int) ($pItem['quantity'] ?? 0)),
                        ];
                    }
                }
            }

            // Fallback: check project_requirements for category === 'plants_name'
            if (empty($plantCandidates) && is_array($project->project_requirements)) {
                foreach ($project->project_requirements as $req) {
                    if (($req['category'] ?? '') === 'plants_name' && ! empty(trim((string) ($req['name'] ?? '')))) {
                        $plantCandidates[] = [
                            'name' => trim((string) $req['name']),
                            'quantity' => max(0, (int) ($req['quantity'] ?? 0)),
                        ];
                    }
                }
            }

            // Fallback: check product_name (comma separated)
            if (empty($plantCandidates) && ! empty($project->product_name)) {
                $names = array_map('trim', explode(',', $project->product_name));
                foreach ($names as $n) {
                    if ($n !== '') {
                        $plantCandidates[] = ['name' => $n, 'quantity' => 0];
                    }
                }
            }
        }

        // If no project plants found, fallback to order's existing items in DB
        if (empty($plantCandidates)) {
            $hasItems = $this->relationLoaded('items') ? $this->items->isNotEmpty() : $this->items()->exists();
            if ($hasItems) {
                $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
                $dbItems = [];
                foreach ($items as $idx => $item) {
                    $name = trim((string) ($item->product_name ?? ''));
                    if ($name !== '' && $name !== '—' && $name !== '-') {
                        $plantCandidates[] = [
                            'id' => $item->id,
                            'name' => $item->product_name,
                            'sku' => $item->sku,
                            'quantity' => (int) $item->quantity,
                        ];
                    }
                }
            }
        }

        // If still empty, use fallback
        if (empty($plantCandidates)) {
            $plantCandidates[] = [
                'name' => $project?->product_name ?: 'Plant Item',
                'quantity' => 0,
            ];
        }

        $count = count($plantCandidates);
        $items = [];
        $totalAllocatedQty = 0;

        // Set quantities for each item based on box_pack_size
        foreach ($plantCandidates as $idx => $candidate) {
            $qty = $packSize;

            $sku = ! empty($candidate['sku'])
                ? $candidate['sku']
                : (($project?->code ? $project->code : 'PLT').'-0'.($idx + 1));

            $items[] = [
                'id' => $candidate['id'] ?? ($idx + 1),
                'product_name' => $candidate['name'],
                'sku' => $sku,
                'quantity' => $qty,
                'max_qty' => $qty,
                'unit_price' => 0.0,
                'line_total' => 0.0,
            ];
            $totalAllocatedQty += $qty;
        }

        // Calculate unit prices and line totals from order amount
        $unitPrice = $totalAllocatedQty > 0 ? round($orderAmount / $totalAllocatedQty, 2) : 0.0;
        $runningTotal = 0.0;

        foreach ($items as $idx => &$item) {
            $item['unit_price'] = $unitPrice;
            if ($idx === count($items) - 1) {
                // Adjust last item line total so total precisely matches order amount
                $item['line_total'] = round($orderAmount - $runningTotal, 2);
            } else {
                $item['line_total'] = round($unitPrice * $item['quantity'], 2);
                $runningTotal += $item['line_total'];
            }
        }
        unset($item);

        return $items;
    }

    /**
     * Ensure that the order's line items are properly synchronized to the project's
     * box pack size and order amount. If items are missing, have single-item stale quantities,
     * or line totals don't match the item pricing, it synchronizes them.
     */
    public function ensureItemsSynced(bool $force = false): void
    {
        $project = $this->project ?? ($this->project_id ? Project::find($this->project_id) : null);
        $packSize = max(1, (int) ($this->box_pack_size ?: ($project?->box_pack_size ?? 1)));
        $itemUnitPrice = (float) ($project?->amount ?? 0);
        $expectedOrderAmount = floatval(($this->amount > 0) ? $this->amount : ($itemUnitPrice * $packSize));

        if ($this->amount <= 0 && $expectedOrderAmount > 0) {
            $this->update(['amount' => $expectedOrderAmount]);
        }

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        if (! $force && $items->isNotEmpty()) {
            $totalQty = (int) $items->sum('quantity');
            // If pack size is > 1 but items were saved with only 1 unit (stale import bug), scale to pack size
            if ($totalQty === 1 && $packSize > 1) {
                $this->items()->delete();
                foreach ($this->resolvePlantItems() as $pItem) {
                    $this->items()->create([
                        'product_name' => $pItem['product_name'],
                        'sku' => $pItem['sku'],
                        'quantity' => $pItem['quantity'],
                        'unit_price' => $pItem['unit_price'],
                        'line_total' => $pItem['line_total'],
                    ]);
                }
                $this->unsetRelation('items');
                return;
            }

            // Otherwise, update existing items' unit price and line total if out of sync
            if ($itemUnitPrice > 0 && abs((float) ($items->first()->unit_price ?? 0) - $itemUnitPrice) > 0.01) {
                foreach ($items as $item) {
                    $item->update([
                        'unit_price' => $itemUnitPrice,
                        'line_total' => round($item->quantity * $itemUnitPrice, 2),
                    ]);
                }
            }
            return;
        }

        $resolved = $this->resolvePlantItems();
        if (! empty($resolved)) {
            $this->items()->delete();
            foreach ($resolved as $pItem) {
                $this->items()->create([
                    'product_name' => $pItem['product_name'],
                    'sku' => $pItem['sku'],
                    'quantity' => $pItem['quantity'],
                    'unit_price' => $pItem['unit_price'],
                    'line_total' => $pItem['line_total'],
                ]);
            }
            $this->unsetRelation('items');
        }
    }

    /**
     * Resolve booking items, effective box pack size, and total order amount for booking modals.
     * Preserves previously customized order items so re-opened bookings retain adjusted quantities.
     *
     * @return array{box_pack_size: int, items: array<int, array<string, mixed>>, amount: float}
     */
    public function resolveBookingItemsAndPackSize(): array
    {
        $project = $this->project ?? ($this->project_id ? Project::find($this->project_id) : null);
        $projectPackSize = max(1, (int) ($this->box_pack_size ?: ($project?->box_pack_size ?? 1)));
        $existingItems = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $resolvedFromProject = $this->resolvePlantItems();

        $totalExistingQty = (int) $existingItems->sum('quantity');
        $totalExistingAmount = round((float) $existingItems->sum('line_total'), 2);
        $isStaleSingleItem = $totalExistingQty === 1 && $projectPackSize > 1 && $totalExistingAmount < (float) $this->amount;

        if ($existingItems->isNotEmpty() && ! $isStaleSingleItem) {
            $items = [];
            foreach ($existingItems as $idx => $item) {
                $qty = max(1, (int) $item->quantity);
                $unitPrice = round((float) $item->unit_price, 2);
                $lineTotal = round((float) $item->line_total, 2);
                if ($unitPrice <= 0 && $lineTotal > 0) {
                    $unitPrice = round($lineTotal / $qty, 2);
                }

                $items[] = [
                    'id' => $item->id ?? ($idx + 1),
                    'product_name' => $item->product_name ?: ($project?->product_name ?: 'Plant Item'),
                    'sku' => $item->sku ?: (($project?->code ?: 'PLT').'-0'.($idx + 1)),
                    'quantity' => $qty,
                    'max_qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal > 0 ? $lineTotal : round($qty * $unitPrice, 2),
                ];
            }

            $packSize = max(1, (int) ($items[0]['quantity'] ?? $projectPackSize));
            $amount = round(collect($items)->sum('line_total'), 2);

            return [
                'box_pack_size' => $packSize,
                'items' => $items,
                'amount' => $amount > 0 ? $amount : (float) $this->amount,
            ];
        }

        $calculatedAmount = round(collect($resolvedFromProject)->sum('line_total'), 2);

        return [
            'box_pack_size' => $projectPackSize,
            'items' => $resolvedFromProject,
            'amount' => $calculatedAmount > 0 ? $calculatedAmount : (float) $this->amount,
        ];
    }

    /**
     * Synchronize order line items and recalculate order amount when box pack size
     * or custom item quantities are updated during shipment booking.
     *
     * @param  array<int, array<string, mixed>>|null  $customItems
     * @return array<int, array<string, mixed>>
     */
    public function syncBookingItems(?int $boxPackSize = null, ?array $customItems = null): array
    {
        if (! empty($customItems) && is_array($customItems)) {
            $this->items()->delete();
            $customTotal = 0.0;
            $syncedItems = [];

            foreach ($customItems as $cItem) {
                $cQty = max(1, (int) ($cItem['quantity'] ?? 1));
                $cUnitPrice = max(0.0, floatval($cItem['unit_price'] ?? 0));
                $cLineTotal = isset($cItem['line_total']) && $cItem['line_total'] !== '' && $cUnitPrice <= 0
                    ? round(floatval($cItem['line_total']), 2)
                    : round($cQty * $cUnitPrice, 2);

                if (isset($cItem['line_total']) && $cUnitPrice > 0) {
                    $explicitTotal = round(floatval($cItem['line_total']), 2);
                    if (abs($explicitTotal - round($cQty * $cUnitPrice, 2)) <= 1.0) {
                        $cLineTotal = $explicitTotal;
                    }
                }

                $createdItem = $this->items()->create([
                    'product_name' => trim((string) ($cItem['product_name'] ?? 'Plant Item')) ?: 'Plant Item',
                    'sku' => $cItem['sku'] ?? null,
                    'quantity' => $cQty,
                    'unit_price' => $cUnitPrice,
                    'line_total' => $cLineTotal,
                ]);
                $customTotal += $cLineTotal;
                $syncedItems[] = $createdItem->toArray();
            }

            $orderUpdates = [
                'box_pack_size' => $boxPackSize ?: max(1, (int) ($syncedItems[0]['quantity'] ?? 1)),
            ];
            if ($customTotal > 0) {
                $orderUpdates['amount'] = round($customTotal, 2);
            }
            $this->update($orderUpdates);
            $this->unsetRelation('items');

            return $syncedItems;
        }

        if ($boxPackSize !== null && $boxPackSize >= 1) {
            $resolved = $this->resolveBookingItemsAndPackSize();
            $baseItems = $resolved['items'];
            if (! empty($baseItems)) {
                $this->items()->delete();
                $customTotal = 0.0;
                $syncedItems = [];

                foreach ($baseItems as $bItem) {
                    $unitPrice = max(0.0, floatval($bItem['unit_price'] ?? 0));
                    $lineTotal = round($boxPackSize * $unitPrice, 2);

                    $createdItem = $this->items()->create([
                        'product_name' => $bItem['product_name'] ?? 'Plant Item',
                        'sku' => $bItem['sku'] ?? null,
                        'quantity' => $boxPackSize,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ]);
                    $customTotal += $lineTotal;
                    $syncedItems[] = $createdItem->toArray();
                }

                $orderUpdates = ['box_pack_size' => $boxPackSize];
                if ($customTotal > 0) {
                    $orderUpdates['amount'] = round($customTotal, 2);
                }
                $this->update($orderUpdates);
                $this->unsetRelation('items');

                return $syncedItems;
            }
        }

        $this->ensureItemsSynced();
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->toArray();
    }
}

