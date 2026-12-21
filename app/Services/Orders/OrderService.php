<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Exceptions\OrderImportValidationException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use SplFileObject;

final class OrderService implements OrderServiceInterface
{
    public const SHIPMENT_SEQUENCE = ['not_booked', 'booked', 'manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'RTO', 'rto_delivered', 'cancelled'];

    /**
     * Canonical export report columns in default output order.
     *
     * @var array<string, string>
     */
    public const EXPORT_COLUMNS = [
        'order_number' => 'Order Number',
        'project' => 'Project',
        'customer_name' => 'Customer Name',
        'customer_email' => 'Customer Email',
        'customer_phone' => 'Customer Phone',
        'alternate_phone' => 'Alternate Phone',
        'shipping_address' => 'Shipping Address',
        'city' => 'City',
        'pincode' => 'Pincode',
        'zone' => 'Zone',
        'order_date' => 'Order Date',
        'dob' => 'DOB (Birthday)',
        'ship_by_date' => 'Target Ship Date',
        'status' => 'Status',
        'printing_status' => 'Label Status',
        'shipment_status' => 'Shipment Status',
        'courier_name' => 'Courier Name',
        'shipment_id' => 'Shipment ID',
        'manifest_id' => 'Manifest ID',
        'awb_number' => 'AWB Number',
        'amount' => 'Amount',
        'shipping_cost' => 'Shipping Cost',
        'length' => 'Length',
        'width' => 'Width',
        'height' => 'Height',
        'weight' => 'Weight',
    ];

    private const HEADER_ALIASES = [
        'order_number' => ['order_number', 'order_no', 'order_id', 'ordernumber', 'orderno', 'order id', 'order #'],
        'customer_name' => ['customer_name', 'name', 'client_name', 'customername', 'customer', 'buyer_name'],
        'customer_phone' => ['customer_phone', 'phone', 'contact', 'mobile', 'phone_number', 'customerphone', 'contact_number', 'mobile_number', 'mobile_no', 'phone_no', 'customer_mobile', 'primary_phone', 'primary_contact'],
        'alternate_phone' => ['alternate_phone', 'alternate_contact', 'alternate_mobile', 'alt_phone', 'alt_contact', 'alt_mobile', 'secondary_phone', 'secondary_contact', 'alternate_number', 'alt_phone_no', 'alt_phone_number', 'customer_alternate_phone', 'customer_alt_phone', 'emergency_contact', 'alternate_no', 'alt_no', 'alternate_contact_no', 'alternate_contact_number'],
        'customer_email' => ['customer_email', 'email', 'customeremail', 'buyer_email'],
        'shipping_address' => ['shipping_address', 'address', 'delivery_address', 'shippingaddress', 'full_address', 'full_shipping_address'],
        'address_line1' => ['address_line1', 'address_1', 'address1', 'address_line_1', 'addr1', 'street_address_1', 'street_address', 'shipping_address_line1', 'shipping_address_1', 'address_line_one', 'address_line'],
        'address_line2' => ['address_line2', 'address_2', 'address2', 'address_line_2', 'addr2', 'street_address_2', 'shipping_address_line2', 'shipping_address_2', 'address_line_two'],
        'landmark' => ['landmark', 'land_mark', 'near_by', 'nearby', 'shipping_landmark'],
        'billing_address' => ['billing_address', 'billingaddress'],
        'city' => ['city', 'destination_city', 'shipping_city'],
        'state' => ['state', 'destination_state', 'shipping_state', 'customer_state'],
        'pincode' => ['pincode', 'pin', 'postal_code', 'postalcode', 'zip', 'zipcode', 'zip_code', 'pin_code'],
        'order_date' => ['order_date', 'date', 'orderdate', 'creation_date'],
        'target_date' => ['target_date', 'targetdate', 'target date', 'target_delivery_date', 'target delivery date', 'delivery_date', 'delivery date', 'estimated_delivery_date', 'estimated_date', 'event_date', 'eventdate', 'event date', 'dob', 'date_of_birth', 'birth_date', 'birthdate', 'birthday', 'doj', 'date_of_joining', 'joining_date', 'joiningdate', 'date of joining', 'date of birth', 'anniversary', 'work_anniversary', 'work anniversary', 'anniversary_date'],
        'dob' => ['dob', 'date_of_birth', 'birth_date', 'birthdate', 'birthday', 'doj', 'date_of_joining', 'joining_date', 'joiningdate', 'date of joining', 'date of birth', 'anniversary', 'work_anniversary', 'work anniversary', 'anniversary_date', 'event_date', 'eventdate', 'event date', 'target_date', 'targetdate', 'target date', 'delivery_date', 'estimated_delivery_date', 'estimated_date'],
        'length' => ['length', 'len'],
        'width' => ['width', 'wid', 'breadth'],
        'height' => ['height', 'ht'],
        'weight' => ['weight', 'wt', 'weight_in_grams', 'weight_grams'],
        'amount' => ['amount', 'grand_total', 'subtotal', 'total', 'order_amount', 'price'],
        'zone' => ['zone', 'courier_zone', 'shipping_zone', 'delivery_zone', 'order_zone', 'zonename', 'zone_name'],
        'status' => ['status', 'order_status'],
        'notes' => ['notes', 'note', 'remarks', 'comment'],
        'courier_name' => ['courier_name', 'courier'],
    ];

    private const REQUIRED_CANONICAL_HEADERS = [
        'order_number' => 'Order Number',
        'customer_name' => 'Customer Name',
        'customer_phone' => 'Contact / Phone',
        'address_line1' => 'Address Line 1',
        'city' => 'City',
        'pincode' => 'Pincode',
        'order_date' => 'Order Date',
    ];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ActivityLogger $activityLogger
    ) {}

    public function paginate(array $filters = [], int $perPage = 100): LengthAwarePaginator
    {
        return $this->orders->search($filters, $perPage);
    }

    public function filteredQuery(array $filters = []): Builder
    {
        return $this->orders->buildFilteredQuery($filters);
    }

    /**
     * Compute exact total delivered plant quantities across orders matching active non-status filters.
     */
    public function deliveredPlantsCount(array $filters = []): int
    {
        $deliveredFilters = $filters;
        unset($deliveredFilters['shipment_statuses'], $deliveredFilters['shipment_status']);

        $baseDeliveredQuery = $this->orders->buildFilteredQuery($deliveredFilters)
            ->whereRaw('LOWER(orders.shipment_status) = ?', ['delivered']);

        if ((clone $baseDeliveredQuery)->doesntExist()) {
            return 0;
        }

        $itemTotalsSub = OrderItem::query()
            ->selectRaw('order_id as oi_order_id, COUNT(*) as oi_item_count, SUM(quantity) as oi_total_qty')
            ->groupBy('order_id');

        $effectivePackSql = Schema::hasColumn('orders', 'box_pack_size')
            ? 'COALESCE(orders.box_pack_size, (SELECT p.box_pack_size FROM projects p WHERE p.id = orders.project_id LIMIT 1), 1)'
            : 'COALESCE((SELECT p.box_pack_size FROM projects p WHERE p.id = orders.project_id LIMIT 1), 1)';

        $syncedPlantsSum = (int) (clone $baseDeliveredQuery)
            ->leftJoinSub($itemTotalsSub, 'oi', fn ($join) => $join->on('oi.oi_order_id', '=', 'orders.id'))
            ->whereRaw('COALESCE(oi.oi_item_count, 0) > 0')
            ->whereRaw("NOT (oi.oi_total_qty = 1 AND {$effectivePackSql} > 1)")
            ->sum(DB::raw('COALESCE(oi.oi_total_qty, 0)'));

        $unsyncedOrders = (clone $baseDeliveredQuery)
            ->leftJoinSub($itemTotalsSub, 'oi', fn ($join) => $join->on('oi.oi_order_id', '=', 'orders.id'))
            ->where(function ($q) use ($effectivePackSql): void {
                $q->whereRaw('COALESCE(oi.oi_item_count, 0) = 0')
                    ->orWhereRaw("oi.oi_total_qty = 1 AND {$effectivePackSql} > 1");
            })
            ->select('orders.*')
            ->with(['project', 'items'])
            ->get();

        $unsyncedPlantsSum = 0;
        foreach ($unsyncedOrders as $order) {
            $unsyncedPlantsSum += (int) collect($order->resolvePlantItems())->sum('quantity');
        }

        return $syncedPlantsSum + $unsyncedPlantsSum;
    }

    /**
     * @return list<string>
     */
    public static function availableZones(): array
    {
        $existingZones = Order::query()
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct()
            ->orderBy('zone')
            ->pluck('zone')
            ->toArray();

        $defaultZones = ['North', 'South', 'East', 'West', 'North East'];

        return array_values(array_unique(array_filter(array_merge($defaultZones, $existingZones))));
    }

    /**
     * @return list<string>
     */
    public static function availableCouriers(): array
    {
        $settingsPartners = json_decode(Setting::getValue('courier_partners', '[]'), true) ?: [];
        $settingsCourierNames = collect($settingsPartners)->pluck('name')->filter()->toArray();
        $allowedPartners = ['Bluedart', 'Shipmozo', 'Shree Maruti'];
        $availableCouriers = array_values(array_intersect(
            $allowedPartners,
            array_unique(array_filter(array_merge($allowedPartners, $settingsCourierNames)))
        ));

        if (empty($availableCouriers)) {
            $availableCouriers = $allowedPartners;
        }

        sort($availableCouriers);

        return $availableCouriers;
    }

    public function create(array $data): Order
    {
        $itemsData = $data['items'] ?? [];
        unset($data['items']);

        $order = DB::transaction(function () use ($data, $itemsData) {
            $order = $this->orders->create($data);
            if (! empty($itemsData)) {
                $totalQty = max(1, (int) collect($itemsData)->sum(fn ($i) => max(1, (int) ($i['quantity'] ?? 1))));
                foreach ($itemsData as $item) {
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = (float) ($item['unit_price'] ?? 0);
                    $fallbackAmount = $order->amount > 0 ? (float) $order->amount : (float) ($order->project->amount ?? 0.00);

                    if ($unitPrice <= 0 && $fallbackAmount > 0) {
                        $unitPrice = round($fallbackAmount / $totalQty, 2);
                    }
                    $item['quantity'] = $qty;
                    $item['unit_price'] = round($unitPrice, 2);
                    $item['line_total'] = round($qty * $unitPrice, 2);
                    $order->items()->create($item);
                }
            } else {
                $order->ensureItemsSynced();
            }

            return $order;
        });

        return $order;
    }

    public function update(Order $order, array $data): Order
    {
        $before = $order->load('items')->toArray();
        $itemsData = $data['items'] ?? [];
        unset($data['items']);

        $updated = DB::transaction(function () use ($order, $data, $itemsData) {
            $updated = $this->orders->update($order, $data);

            if (! empty($itemsData)) {
                $updated->items()->delete();

                $totalQty = max(1, (int) collect($itemsData)->sum(fn ($i) => max(1, (int) ($i['quantity'] ?? 1))));
                foreach ($itemsData as $item) {
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = (float) ($item['unit_price'] ?? 0);
                    $fallbackAmount = $updated->amount > 0 ? (float) $updated->amount : (float) ($updated->project->amount ?? 0.00);

                    if ($unitPrice <= 0 && $fallbackAmount > 0) {
                        $unitPrice = round($fallbackAmount / $totalQty, 2);
                    }

                    $item['quantity'] = $qty;
                    $item['unit_price'] = round($unitPrice, 2);
                    $item['line_total'] = round($qty * $unitPrice, 2);
                    $updated->items()->create($item);
                }
            } elseif (array_key_exists('box_pack_size', $data) && ! empty($data['box_pack_size'])) {
                $updated->syncBookingItems((int) $data['box_pack_size']);
            } else {
                $updated->ensureItemsSynced(false);
            }

            return $updated;
        });

        if (
            strtolower((string) ($before['status'] ?? '')) !== 'cancelled'
            && strtolower((string) ($updated->status ?? '')) === 'cancelled'
            && ($updated->rto_decision ?? null) !== 'closed'
        ) {
            $this->activityLogger->record(
                module: Module::ORDERS,
                action: 'cancel_order',
                previousValue: ['status' => $before['status'] ?? null],
                newValue: ['status' => $updated->status],
                status: 'success',
                metadata: [
                    'order_id' => $updated->id,
                    'order_number' => $updated->order_number,
                    'summary' => "Order #{$updated->order_number} marked as cancelled",
                ]
            );
        }

        return $updated;
    }

    public function delete(Order $order): bool
    {
        $before = $order->toArray();
        $deleted = $this->orders->delete($order);

        return $deleted;
    }

    public function bulkDelete(array $ids): int
    {
        $orders = Order::withTrashed()->whereIn('id', $ids)->get(['id', 'order_number', 'project_id']);
        $count = $orders->count();
        $orderNumbers = $orders->pluck('order_number')->filter()->values()->all();

        $deleted = $this->orders->bulkDelete($ids);

        if ($deleted > 0) {
            $this->activityLogger->record(
                module: Module::ORDERS,
                action: 'delete',
                previousValue: [],
                newValue: [],
                status: 'success',
                metadata: [
                    'deleted_count' => $deleted,
                    'order_numbers' => array_slice($orderNumbers, 0, 10),
                    'summary' => "Deleted {$deleted} orders".(! empty($orderNumbers) ? ' ('.implode(', ', array_slice($orderNumbers, 0, 5)).(count($orderNumbers) > 5 ? '...' : '').')' : ''),
                ]
            );
        }

        return $deleted;
    }

    public function importCsv(string $path): Collection
    {
        if (! Storage::disk('local')->exists($path)) {
            throw new RuntimeException('CSV file not found.');
        }

        $file = new SplFileObject(Storage::disk('local')->path($path));
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

        $headers = [];
        $rows = collect();
        $allRowErrors = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false || $row === [''] || $row === []) {
                continue;
            }

            if ($index === 0) {
                $rawHeaders = array_map(static function ($header): string {
                    $normalized = strtolower(trim((string) $header));

                    return ltrim($normalized, "\xEF\xBB\xBF");
                }, $row);

                // Map raw headers to canonical keys
                $headers = [];
                foreach ($rawHeaders as $rawHeader) {
                    $canonical = $this->resolveCanonicalHeader($rawHeader);
                    $headers[] = $canonical ?? $rawHeader;
                }

                $missingHeaders = [];
                foreach (self::REQUIRED_CANONICAL_HEADERS as $canonKey => $humanLabel) {
                    if (! in_array($canonKey, $headers, true)) {
                        if ($canonKey === 'address_line1' && in_array('shipping_address', $headers, true)) {
                            continue;
                        }
                        if ($canonKey === 'shipping_address' && in_array('address_line1', $headers, true)) {
                            continue;
                        }
                        $missingHeaders[] = $canonKey;
                    }
                }

                if (! empty($missingHeaders)) {
                    throw ValidationException::withMessages([
                        'csv_file' => 'The CSV file must contain the following required column(s): '.implode(', ', $missingHeaders).'.',
                    ]);
                }

                continue;
            }

            $mapped = [];
            foreach ($headers as $headerIndex => $header) {
                $value = isset($row[$headerIndex]) ? trim((string) $row[$headerIndex]) : null;
                $mapped[$header] = ($value === '' || $value === null) ? null : $value;
            }

            // Skip entirely blank rows
            if (collect($mapped)->filter(static fn ($value) => $value !== null)->isEmpty()) {
                continue;
            }

            $csvLineNumber = $index + 1;
            $rowErrors = [];

            // 1. Order Number (Required)
            $orderNumber = $mapped['order_number'] ?? null;
            if ($orderNumber === null || trim((string) $orderNumber) === '') {
                $rowErrors[] = 'Order number is required.';
            } elseif (strlen(trim((string) $orderNumber)) > 100) {
                $rowErrors[] = 'Order number must not exceed 100 characters.';
            } else {
                $mapped['order_number'] = trim((string) $orderNumber);
            }

            // 2. Customer Name (Required)
            $customerName = $mapped['customer_name'] ?? null;
            if ($customerName === null || trim((string) $customerName) === '') {
                $rowErrors[] = 'Customer name is required.';
            } elseif (strlen(trim((string) $customerName)) > 255) {
                $rowErrors[] = 'Customer name must not exceed 255 characters.';
            } else {
                $mapped['customer_name'] = trim((string) $customerName);
            }

            // 3. Contact / Phone (Required, 10-digit format)
            $rawPhone = $mapped['customer_phone'] ?? null;
            if ($rawPhone === null || trim((string) $rawPhone) === '') {
                $rowErrors[] = 'Contact phone number is required.';
            } else {
                $sanitizedPhone = $this->sanitizePhone((string) $rawPhone);
                if ($sanitizedPhone === null || ! $this->isValidPhone($sanitizedPhone)) {
                    $rowErrors[] = "Contact phone '{$rawPhone}' is invalid (must be a 10-digit mobile number).";
                } else {
                    $mapped['customer_phone'] = $sanitizedPhone;
                }
            }

            // 3b. Alternate Contact / Phone (Optional, 10-digit format if provided)
            $rawAltPhone = $mapped['alternate_phone'] ?? null;
            if ($rawAltPhone !== null && trim((string) $rawAltPhone) !== '') {
                $sanitizedAltPhone = $this->sanitizePhone((string) $rawAltPhone);
                if ($sanitizedAltPhone === null || ! $this->isValidPhone($sanitizedAltPhone)) {
                    $rowErrors[] = "Alternate phone '{$rawAltPhone}' is invalid (must be a 10-digit mobile number).";
                } else {
                    $mapped['alternate_phone'] = $sanitizedAltPhone;
                }
            } else {
                $mapped['alternate_phone'] = null;
            }

            // 4. Shipping Address & Structured Lines (Required)
            $addressLine1 = $mapped['address_line1'] ?? null;
            $addressLine2 = $mapped['address_line2'] ?? null;
            $landmark = $mapped['landmark'] ?? null;
            $shippingAddress = $mapped['shipping_address'] ?? null;

            if (($shippingAddress === null || trim((string) $shippingAddress) === '') &&
                ($addressLine1 === null || trim((string) $addressLine1) === '')) {
                $rowErrors[] = 'Shipping address is required.';
            } else {
                if ($addressLine1 !== null && trim((string) $addressLine1) !== '') {
                    $mapped['address_line1'] = trim((string) $addressLine1);
                }
                if ($addressLine2 !== null && trim((string) $addressLine2) !== '') {
                    $mapped['address_line2'] = trim((string) $addressLine2);
                }
                if ($landmark !== null && trim((string) $landmark) !== '') {
                    $mapped['landmark'] = trim((string) $landmark);
                }

                if ($shippingAddress !== null && trim((string) $shippingAddress) !== '') {
                    $mapped['shipping_address'] = trim((string) $shippingAddress);
                    if (empty($mapped['address_line1'])) {
                        $mapped['address_line1'] = trim((string) $shippingAddress);
                    }
                } else {
                    $parts = array_filter([
                        $mapped['address_line1'] ?? null,
                        $mapped['address_line2'] ?? null,
                        ! empty($mapped['landmark']) ? 'Landmark: '.$mapped['landmark'] : null,
                    ]);
                    $mapped['shipping_address'] = implode(', ', $parts);
                }
            }

            // 5. City (Required)
            $city = $mapped['city'] ?? null;
            if ($city === null || trim((string) $city) === '') {
                $rowErrors[] = 'City is required.';
            } else {
                $mapped['city'] = trim((string) $city);
            }

            // 6. Pincode (Required, 6-digit numeric)
            $rawPincode = $mapped['pincode'] ?? null;
            if ($rawPincode === null || trim((string) $rawPincode) === '') {
                $rowErrors[] = 'Pincode is required.';
            } else {
                $sanitizedPincode = $this->sanitizePincode((string) $rawPincode);
                if ($sanitizedPincode === null || ! $this->isValidPincode($sanitizedPincode)) {
                    $rowErrors[] = "Pincode '{$rawPincode}' is invalid (must be a 6-digit postal code).";
                } else {
                    $mapped['pincode'] = $sanitizedPincode;
                }
            }

            // 7. Order Date (Required, valid date format)
            $rawDate = $mapped['order_date'] ?? null;
            if ($rawDate === null || trim((string) $rawDate) === '') {
                $rowErrors[] = 'Order date is required.';
            } else {
                $parsedDate = $this->parseAndValidateDate((string) $rawDate);
                if ($parsedDate === null) {
                    $rowErrors[] = "Order date '{$rawDate}' is invalid (expected format: YYYY-MM-DD, DD-MM-YYYY, or DD/MM/YYYY).";
                } else {
                    $mapped['order_date'] = $parsedDate;
                }
            }

            // 7.1 Target Date (DOB / DOJ / Anniversary / Event Date) (Optional, day & month normalized to current year)
            $rawTargetDate = $mapped['target_date'] ?? $mapped['dob'] ?? null;
            if ($rawTargetDate !== null && trim((string) $rawTargetDate) !== '') {
                $parsedTargetDate = self::normalizeTargetDate((string) $rawTargetDate);
                if ($parsedTargetDate === null) {
                    $rowErrors[] = "Target delivery date / DOB / DOJ '{$rawTargetDate}' is invalid (expected format: DD-MM-YYYY, DD/MM/YYYY, D-M-YY, or YYYY-MM-DD).";
                    $mapped['target_date'] = null;
                    $mapped['dob'] = null;
                } else {
                    $mapped['target_date'] = $parsedTargetDate;
                    $mapped['dob'] = $parsedTargetDate;
                }
            } else {
                $mapped['target_date'] = null;
                $mapped['dob'] = null;
            }

            // 8. Dimensions & Weight (Length/Width/Height optional >= 0; Weight optional but must be > 100 if provided)
            $mapped['length'] = $this->parseOptionalDecimal($mapped['length'] ?? null, 'length', $rowErrors);
            $mapped['width'] = $this->parseOptionalDecimal($mapped['width'] ?? null, 'width', $rowErrors);
            $mapped['height'] = $this->parseOptionalDecimal($mapped['height'] ?? null, 'height', $rowErrors);

            $rawWeight = $mapped['weight'] ?? null;
            if ($rawWeight !== null && trim((string) $rawWeight) !== '') {
                $cleanedWeight = str_replace(',', '', trim((string) $rawWeight));
                if (! is_numeric($cleanedWeight) || (float) $cleanedWeight <= 100) {
                    $rowErrors[] = "Weight must be greater than 100 grams (found '{$rawWeight}').";
                    $mapped['weight'] = 0.0;
                } else {
                    $mapped['weight'] = (float) $cleanedWeight;
                }
            } else {
                $mapped['weight'] = 0.0;
            }

            // 9. Email (Optional, valid format if present)
            if (! empty($mapped['customer_email']) && ! filter_var($mapped['customer_email'], FILTER_VALIDATE_EMAIL)) {
                $rowErrors[] = "Customer email '{$mapped['customer_email']}' is invalid.";
            }

            // 10. Amount (Optional)
            if (isset($mapped['amount']) && $mapped['amount'] !== null && $mapped['amount'] !== '') {
                $cleanedAmount = str_replace(',', '', (string) $mapped['amount']);
                if (! is_numeric($cleanedAmount) || (float) $cleanedAmount < 0) {
                    $rowErrors[] = 'Amount must be a valid non-negative number.';
                } else {
                    $mapped['amount'] = (float) $cleanedAmount;
                }
            } else {
                $mapped['amount'] = 0.00;
            }

            // Standard Defaults
            $rawState = isset($mapped['state']) && trim((string) $mapped['state']) !== '' ? trim((string) $mapped['state']) : null;
            if ($rawState === null && ! empty($mapped['pincode'])) {
                $derivedState = Order::getStateFromPincode((string) $mapped['pincode']);
                $rawState = ($derivedState && $derivedState !== 'Unknown') ? $derivedState : null;
            }
            $mapped['state'] = $rawState;

            $rawZone = isset($mapped['zone']) && trim((string) $mapped['zone']) !== '' ? trim((string) $mapped['zone']) : null;
            if ($rawZone === null && $rawState !== null) {
                $rawZone = Order::getZoneFromState($rawState) ?: null;
            }
            $mapped['zone'] = $rawZone;
            $mapped['status'] = $this->normalizeOption($mapped['status'] ?? null, ['pending', 'processing', 'confirmed', 'cancelled', 'completed'], 'pending');
            $mapped['shipment_status'] = 'not_booked';
            $mapped['shipping_cost'] = 0.00;
            $mapped['courier_name'] = $mapped['courier_name'] ?? null;
            $mapped['billing_address'] = $mapped['billing_address'] ?? $mapped['shipping_address'];
            $mapped['notes'] = $mapped['notes'] ?? null;

            if (! empty($rowErrors)) {
                $allRowErrors[] = [
                    'row' => $csvLineNumber,
                    'order_number' => $mapped['order_number'] ?? "Row #{$csvLineNumber}",
                    'errors' => $rowErrors,
                ];
            } else {
                $rows->push($mapped);
            }
        }

        if (! empty($allRowErrors)) {
            throw new OrderImportValidationException($allRowErrors);
        }

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'csv_file' => 'The uploaded CSV file contains no order rows.',
            ]);
        }

        return $rows;
    }

    private function resolveCanonicalHeader(string $rawHeader): ?string
    {
        $normalized = strtolower(trim($rawHeader));
        $normalized = str_replace([' ', '-', '.'], '_', $normalized);

        foreach (self::HEADER_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $normalizedAlias = strtolower(str_replace([' ', '-', '.'], '_', $alias));
                if ($normalized === $normalizedAlias) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    private function sanitizePhone(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\.\(\)]+/', '', trim($value));
        if ($cleaned === null || $cleaned === '') {
            return null;
        }

        if (str_starts_with($cleaned, '+91') && strlen($cleaned) === 13) {
            $cleaned = substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '91') && strlen($cleaned) === 12) {
            $cleaned = substr($cleaned, 2);
        } elseif (str_starts_with($cleaned, '0') && strlen($cleaned) === 11) {
            $cleaned = substr($cleaned, 1);
        }

        return $cleaned;
    }

    private function isValidPhone(string $phone): bool
    {
        return (bool) preg_match('/^[6-9]\d{9}$/', $phone) || (bool) preg_match('/^\d{10}$/', $phone);
    }

    private function sanitizePincode(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return preg_replace('/[\s\-]+/', '', trim($value));
    }

    private function isValidPincode(string $pincode): bool
    {
        return (bool) preg_match('/^\d{6}$/', $pincode);
    }

    private function parseAndValidateDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        $formats = [
            'Y-m-d',
            'd-m-Y',
            'd/m/Y',
            'm/d/Y',
            'Y/m/d',
            'd.m.Y',
            'Y.m.d',
            'd-M-Y',
            'd M Y',
            'Y-m-d H:i:s',
            'd-m-Y H:i:s',
            'd/m/Y H:i:s',
        ];

        foreach ($formats as $format) {
            try {
                $d = Carbon::createFromFormat($format, $trimmed);
                if ($d !== false) {
                    $year = $d->year;
                    if ($year >= 1990 && $year <= 2100) {
                        return $d->toDateString();
                    }
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        try {
            $parsed = Carbon::parse($trimmed);
            if ($parsed->year >= 1990 && $parsed->year <= 2100) {
                return $parsed->toDateString();
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Parses a target event date (DOB, DOJ, Anniversary) and normalizes it to the current year.
     * Focuses on day and month, forcing the year to the current active year (e.g. 2026).
     */
    public static function normalizeTargetDate(?string $value, ?int $targetYear = null): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        $targetYear = $targetYear ?? (int) now()->year;

        $day = null;
        $month = null;

        $formats = [
            'd-m-Y',
            'd/m/Y',
            'd.m.Y',
            'j-n-Y',
            'j/n/Y',
            'j.n.Y',
            'd-m-y',
            'd/m/y',
            'd.m.y',
            'j-n-y',
            'j/n/y',
            'j.n.y',
            'Y-m-d',
            'Y/m/d',
            'Y.m.d',
            'm/d/Y',
            'm-d-Y',
            'm/d/y',
            'm-d-y',
            'd-M-Y',
            'd-M-y',
            'd M Y',
            'd M y',
            'd-F-Y',
            'd F Y',
            'Y-m-d H:i:s',
            'd-m-Y H:i:s',
            'd/m/Y H:i:s',
        ];

        foreach ($formats as $format) {
            try {
                $d = Carbon::createFromFormat($format, $trimmed);
                if ($d !== false) {
                    $day = (int) $d->day;
                    $month = (int) $d->month;
                    break;
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        // Fallback regex matching for D-M-Y / D/M/Y / D.M.Y or Y-M-D
        if ($day === null || $month === null) {
            if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})$/', $trimmed, $matches)) {
                $d = (int) $matches[1];
                $m = (int) $matches[2];
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31) {
                    $day = $d;
                    $month = $m;
                }
            } elseif (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/', $trimmed, $matches)) {
                $m = (int) $matches[2];
                $d = (int) $matches[3];
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31) {
                    $day = $d;
                    $month = $m;
                }
            }
        }

        // Fallback to Carbon::parse
        if ($day === null || $month === null) {
            try {
                $parsed = Carbon::parse($trimmed);
                $day = (int) $parsed->day;
                $month = (int) $parsed->month;
            } catch (\Throwable) {
                return null;
            }
        }

        if ($day === null || $month === null) {
            return null;
        }

        // Handle leap year edge case (Feb 29 on non-leap target year)
        if ($month === 2 && $day === 29) {
            $isLeap = Carbon::create($targetYear, 1, 1)->isLeapYear();
            if (! $isLeap) {
                $day = 28;
            }
        }

        try {
            return Carbon::create($targetYear, $month, $day)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseOptionalDecimal(?string $value, string $fieldName, array &$rowErrors): float
    {
        if ($value === null || trim((string) $value) === '') {
            return 0.0;
        }

        $cleaned = str_replace(',', '', trim((string) $value));
        if (! is_numeric($cleaned) || (float) $cleaned < 0) {
            $rowErrors[] = ucfirst($fieldName).' must be a valid non-negative number.';

            return 0.0;
        }

        return (float) $cleaned;
    }

    private function normalizeOption(?string $value, array $allowed, string $default): string
    {
        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, $allowed, true) ? $normalized : $default;
    }

    public function generateErrorCsv(string $originalPath, array $rowErrors, string $errorFileName): string
    {
        if (! Storage::disk('local')->exists($originalPath)) {
            throw new RuntimeException('Original CSV file not found.');
        }

        $errorsByRow = [];
        foreach ($rowErrors as $item) {
            $rowNum = (int) ($item['row'] ?? 0);
            if ($rowNum > 0) {
                $errorsByRow[$rowNum] = implode(' | ', $item['errors'] ?? []);
            }
        }

        $sourceFile = new SplFileObject(Storage::disk('local')->path($originalPath));
        $sourceFile->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

        if (! Storage::disk('local')->exists('error_imports')) {
            Storage::disk('local')->makeDirectory('error_imports');
        }

        $destRelativePath = 'error_imports/'.$errorFileName;
        $destFullPath = Storage::disk('local')->path($destRelativePath);
        $destFile = fopen($destFullPath, 'w');

        // Add UTF-8 BOM so Excel opens with proper encoding
        fwrite($destFile, "\xEF\xBB\xBF");

        foreach ($sourceFile as $index => $row) {
            if ($row === [null] || $row === false || $row === [''] || $row === []) {
                continue;
            }

            if ($index === 0) {
                $headers = $row;
                $headers[] = 'import_error_status';
                $headers[] = 'import_error_details';
                fputcsv($destFile, $headers);

                continue;
            }

            $csvLineNumber = $index + 1;
            $rowData = $row;

            if (isset($errorsByRow[$csvLineNumber])) {
                $rowData[] = 'ERROR - CORRECTION NEEDED';
                $rowData[] = $errorsByRow[$csvLineNumber];
            } else {
                $rowData[] = 'VALID';
                $rowData[] = '';
            }

            fputcsv($destFile, $rowData);
        }

        fclose($destFile);

        return $destRelativePath;
    }

    public function generateErrorSpreadsheet(string $originalPath, array $rowErrors, string $errorFileName): string
    {
        if (! Storage::disk('local')->exists($originalPath)) {
            throw new RuntimeException('Original CSV file not found.');
        }

        $errorsByRow = [];
        foreach ($rowErrors as $item) {
            $rowNum = (int) ($item['row'] ?? 0);
            if ($rowNum > 0) {
                $errorsByRow[$rowNum] = implode(' | ', $item['errors'] ?? []);
            }
        }

        $sourceFile = new SplFileObject(Storage::disk('local')->path($originalPath));
        $sourceFile->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Order Import Errors');

        $excelRow = 1;
        $maxColIndex = 1;

        foreach ($sourceFile as $index => $row) {
            if ($row === [null] || $row === false || $row === [''] || $row === []) {
                continue;
            }

            if ($index === 0) {
                $headers = $row;
                $headers[] = 'import_error_status';
                $headers[] = 'import_error_details';
                $maxColIndex = count($headers);

                foreach ($headers as $colIdx => $headerVal) {
                    $sheet->setCellValue([$colIdx + 1, $excelRow], $headerVal);
                }

                $lastColLetter = Coordinate::stringFromColumnIndex($maxColIndex);
                $sheet->getStyle("A{$excelRow}:{$lastColLetter}{$excelRow}")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => '0F172A'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E2E8F0'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getRowDimension($excelRow)->setRowHeight(24);
                $excelRow++;

                continue;
            }

            $csvLineNumber = $index + 1;
            $rowData = $row;
            $hasError = isset($errorsByRow[$csvLineNumber]);

            if ($hasError) {
                $rowData[] = 'ERROR - CORRECTION NEEDED';
                $rowData[] = $errorsByRow[$csvLineNumber];
            } else {
                $rowData[] = 'VALID';
                $rowData[] = '';
            }

            foreach ($rowData as $colIdx => $cellVal) {
                $sheet->setCellValueExplicit(
                    [$colIdx + 1, $excelRow],
                    (string) ($cellVal ?? ''),
                    DataType::TYPE_STRING
                );
            }

            $lastColLetter = Coordinate::stringFromColumnIndex(count($rowData));

            if ($hasError) {
                // Highlight entire invalid row with distinct red background fill and dark red bold text
                $sheet->getStyle("A{$excelRow}:{$lastColLetter}{$excelRow}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEE2E2'], // Soft red / rose background
                    ],
                    'font' => [
                        'color' => ['rgb' => '991B1B'], // Dark red text
                        'bold' => true,
                    ],
                    'borders' => [
                        'bottom' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'FCA5A5'],
                        ],
                        'top' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'FCA5A5'],
                        ],
                    ],
                ]);
            } else {
                $sheet->getStyle("A{$excelRow}:{$lastColLetter}{$excelRow}")->applyFromArray([
                    'font' => [
                        'color' => ['rgb' => '1E293B'],
                    ],
                ]);
            }

            $sheet->getRowDimension($excelRow)->setRowHeight(20);
            $excelRow++;
        }

        // Auto-fit column widths for clear readability
        for ($c = 1; $c <= $maxColIndex; $c++) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        if (! Storage::disk('local')->exists('error_imports')) {
            Storage::disk('local')->makeDirectory('error_imports');
        }

        $destRelativePath = 'error_imports/'.$errorFileName;
        $destFullPath = Storage::disk('local')->path($destRelativePath);

        $writer = new Xlsx($spreadsheet);
        $writer->save($destFullPath);

        return $destRelativePath;
    }

    public function canGenerateDocuments(Order $order): bool
    {
        return in_array($order->shipment_status, ['not_booked', 'booked'], true);
    }
}
