<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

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
        $this->merge([
            'status' => $this->status ?? 'pending',
            'packaging_status' => $this->packaging_status ?? 'pending',
        ]);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'order_number' => ['required', 'string', 'max:100', Rule::unique('orders', 'order_number')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'order_date' => ['required', 'date'],
            'status' => ['required', 'in:pending,confirmed,cancelled,completed'],
            'packaging_status' => ['required', 'in:pending,ready_for_packing,packed,shipped,booked,manifested,in_transit,delivered,RTO,cancelled'],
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
            'packaging_status.required' => 'Please select a packaging status.',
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

