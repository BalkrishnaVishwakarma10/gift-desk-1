<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Rules\MatchesActiveProject;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $addressLine1 = $this->address_line1 ? trim((string) $this->address_line1) : null;
        $addressLine2 = $this->address_line2 ? trim((string) $this->address_line2) : null;
        $landmark = $this->landmark ? trim((string) $this->landmark) : null;
        $shippingAddress = $this->shipping_address ? trim((string) $this->shipping_address) : null;

        if ($addressLine1 && ! $shippingAddress) {
            $parts = array_filter([$addressLine1, $addressLine2, $landmark ? 'Landmark: '.$landmark : null]);
            $shippingAddress = implode(', ', $parts);
        }

        $rawTargetDate = $this->target_date ?? $this->dob ? trim((string) ($this->target_date ?? $this->dob)) : null;
        $targetDate = $rawTargetDate ? (OrderService::normalizeTargetDate($rawTargetDate) ?: $rawTargetDate) : null;

        $this->merge([
            'status' => $this->status ?? 'pending',
            'shipment_status' => $this->shipment_status ?? 'not_booked',
            'shipping_cost' => 0.00,
            'target_date' => $targetDate,
            'dob' => $targetDate,
            'address_line1' => $addressLine1,
            'address_line2' => $addressLine2,
            'landmark' => $landmark,
            'shipping_address' => $shippingAddress,
        ]);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['bail', 'required', 'exists:projects,id', new MatchesActiveProject('create an order')],
            'order_number' => ['required', 'string', 'max:100', Rule::unique('orders', 'order_number')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'alternate_phone' => ['nullable', 'string', 'max:20'],
            'order_date' => ['required', 'date'],
            'target_date' => ['nullable', 'date'],
            'dob' => ['nullable', 'date'],
            'status' => ['required', 'in:pending,processing,confirmed,cancelled,completed'],
            'shipment_status' => ['required', 'in:not_booked,booked,manifested,in_transit,ofd,ndr,delivered,RTO,cancelled,OFD,NDR,rto'],
            'courier_name' => ['nullable', 'string', 'max:255'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'shipping_address' => ['nullable', 'string'],
            'billing_address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'length' => ['required', 'numeric', 'min:0.01'],
            'width' => ['required', 'numeric', 'min:0.01'],
            'height' => ['required', 'numeric', 'min:0.01'],
            'weight' => ['required', 'numeric', 'gt:100'],
            'city' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'zone' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'box_pack_size' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.line_total' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'project_id.required' => 'Please select a project for this order.',
            'order_number.required' => 'The order number field is mandatory.',
            'order_number.unique' => 'Order number ":input" already exists in the system. Please use a unique order number.',
            'customer_name.required' => 'The customer name field is mandatory.',
            'order_date.required' => 'The order date field is mandatory.',
            'status.required' => 'Please select an order status.',
            'shipment_status.required' => 'Please select a shipment status.',
            'length.required' => 'The length field is mandatory.',
            'length.numeric' => 'The length must be a valid number.',
            'length.min' => 'The length must be greater than 0.',
            'width.required' => 'The width field is mandatory.',
            'width.numeric' => 'The width must be a valid number.',
            'width.min' => 'The width must be greater than 0.',
            'height.required' => 'The height field is mandatory.',
            'height.numeric' => 'The height must be a valid number.',
            'height.min' => 'The height must be greater than 0.',
            'weight.required' => 'The weight field is mandatory.',
            'weight.numeric' => 'The weight must be a valid number.',
            'weight.gt' => 'The weight must be greater than 100 grams.',
            'weight.min' => 'The weight must be greater than 100 grams.',
        ];
    }
}
