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

    public function getCityAndPincodeAttribute(): string
    {
        $city = trim($this->city ?? '');
        $pincode = trim($this->pincode ?? '');

        if ($city !== '' && $pincode !== '') {
            return $city . ' - ' . $pincode;
        }

        // Fallback: extract from shipping address
        $address = $this->shipping_address;
        if (empty($address)) {
            return ($city ?: '') . ($pincode ? ' - ' . $pincode : '') ?: '—';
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

                if (!empty($line) && !preg_match('/^\d+$/', $line) && strlen($line) < 30) {
                    $city = $line;
                    break;
                }
            }
        }

        if ($city !== '' && $pincode !== '') {
            return $city . ' - ' . $pincode;
        }
        return ($city ?: '') . ($pincode ? ' - ' . $pincode : '') ?: '—';
    }

    public function getLatestShipmentLogAttribute(): ?\App\Models\ShipmentLog
    {
        return $this->shipmentLogs()->orderByDesc('id')->first();
    }

    public function getTrackingUrlAttribute(): string
    {
        $latestLog = $this->latest_shipment_log;
        if (!$latestLog || !in_array($latestLog->shipment_status, ['booked', 'manifested'], true) || empty($latestLog->tracking_number)) {
            return '#';
        }

        $awb = trim($latestLog->tracking_number);
        $courier = strtolower(trim($latestLog->courier_name ?? ''));
        if (str_contains($courier, 'delhivery')) {
            return "https://www.delhivery.com/track/package/{$awb}";
        }
        if (str_contains($courier, 'maruti') || str_contains($courier, 'shree')) {
            return "https://www.shreemaruticourier.com/track-consignment/?consignment_no={$awb}";
        }
        if (str_contains($courier, 'bluedart') || str_contains($courier, 'blue')) {
            return "https://www.bluedart.com/tracking?handler=tracking&awb={$awb}";
        }
        if (str_contains($courier, 'mozo') || str_contains($courier, 'shipmozo')) {
            return "https://shipmozo.com/track?awb={$awb}";
        }

        return "https://www.google.com/search?q=track+package+{$awb}";
    }

    public function getAwbNumberAttribute(): ?string
    {
        $latestLog = $this->latest_shipment_log;
        if ($latestLog && in_array($latestLog->shipment_status, ['booked', 'manifested'], true)) {
            return $latestLog->tracking_number;
        }
        return null;
    }
}

