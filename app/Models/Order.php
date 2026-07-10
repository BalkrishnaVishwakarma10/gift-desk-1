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
        'printing_status',
        'shipment_status',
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

    public function manifestItem(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ManifestItem::class)->latestOfMany();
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

    public function getExtractedPincodeAttribute(): string
    {
        $pincode = trim($this->pincode ?? '');
        if (!empty($pincode)) {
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
        if (!empty($city)) {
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
            if (!empty($line) && strlen($line) > 2 && !preg_match('/\d/', $line)) {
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
        if (!$pincode || !preg_match('/^\d{6}$/', $pincode)) {
            return 'Not Available';
        }

        $firstDigit = $pincode[0];
        $isOdd = ((int)$firstDigit % 2 !== 0);

        // Convert weight (in grams) to kg
        $weightKg = $weight / 1000;
        
        // Volumetric weight: (L * W * H) / 5000
        $volumetricWeight = ($length * $width * $height) / 5000;
        
        // Chargeable weight
        $chargeableWeight = max($weightKg, $volumetricWeight);
        
        // Helper to calculate rate based on base cost and rate per additional 0.5kg
        $calcRate = function($baseCost, $additionalCost) use ($chargeableWeight) {
            if ($chargeableWeight <= 0.5) {
                return $baseCost;
            }
            $extraHalfKgs = ceil(($chargeableWeight - 0.5) / 0.5);
            return $baseCost + ($extraHalfKgs * $additionalCost);
        };

        $options = [];

        // Delhivery: always serviceable
        $options[] = [
            'name' => 'Delhivery',
            'rate' => $calcRate(60.18, 15.00),
            'eta' => '5 days'
        ];

        // Shree Maruti: odd starting digits
        if ($isOdd) {
            $options[] = [
                'name' => 'Shree Maruti',
                'rate' => $calcRate(35.00, 10.00),
                'eta' => 'None'
            ];
        }

        // Bluedart: even starting digits
        if (!$isOdd) {
            $options[] = [
                'name' => 'Bluedart',
                'rate' => $calcRate(50.00, 20.00),
                'eta' => '3 days'
            ];
        }

        // Shipmozo: starts with 3, 4, 5
        if (in_array($firstDigit, ['3', '4', '5'])) {
            $options[] = [
                'name' => 'Shipmozo',
                'rate' => $calcRate(43.66, 12.00),
                'eta' => '3 days'
            ];
        }

        if (empty($options)) {
            return 'Not Available';
        }

        // Sort options by rate ascending
        usort($options, function ($a, $b) {
            return $a['rate'] <=> $b['rate'];
        });

        $best = $options[0];
        
        return $best['name'] . ' <br><span class="muted" style="font-size:0.75rem;">Rs ' . number_format($best['rate'], 2) . ' | ' . ($best['eta'] !== 'None' ? 'ETA ' . $best['eta'] : 'ETA None') . '</span>';
    }
}

