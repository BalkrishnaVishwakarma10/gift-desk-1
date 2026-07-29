<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'shipping_cost' => 0.00,
            'subtotal' => 0.00,
            'tax_amount' => 0.00,
            'grand_total' => 0.00,
        ]);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'order_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('orders', 'order_number')->ignore($this->route('order')),
            ],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'order_date' => ['required', 'date'],
            'status' => ['sometimes', 'required', 'in:pending,confirmed,cancelled,completed'],
            'shipment_status' => ['sometimes', 'required', 'in:not_booked,booked,manifested,in_transit,delivered,RTO,cancelled'],
            'courier_name' => ['nullable', 'string', 'max:255'],
            'shipping_address' => ['nullable', 'string'],
            'billing_address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'grand_total' => ['nullable', 'numeric', 'min:0'],
            'length' => ['required', 'numeric', 'min:0.01'],
            'width' => ['required', 'numeric', 'min:0.01'],
            'height' => ['required', 'numeric', 'min:0.01'],
            'weight' => ['required', 'numeric', 'min:0.01'],
            'city' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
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
            'order_number.unique' => 'This order number has already been taken.',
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
            'weight.min' => 'The weight must be greater than 0.',
        ];
    }
}

