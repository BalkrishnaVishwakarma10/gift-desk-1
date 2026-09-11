<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('projects', 'code')->ignore($this->route('project')),
            ],
            'project_mode' => ['nullable', 'string', 'max:50'],
            'client_name' => ['required', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:20'],
            'client_alternate_phone' => ['nullable', 'string', 'max:20'],
            'client_gst' => ['nullable', 'string', 'max:50'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date'],
            'project_value' => ['nullable', 'numeric', 'min:0'],
            'order_quantity' => ['nullable', 'integer', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0'],
            'product_name' => ['nullable', 'string', 'max:255'],
            'plant_items' => ['nullable', 'array'],
            'plant_items.*.name' => ['nullable', 'string', 'max:255'],
            'plant_items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'project_requirements' => ['nullable', 'array'],
            'project_requirements.*.category' => ['nullable', 'string', 'max:100'],
            'project_requirements.*.name' => ['nullable', 'string', 'max:255'],
            'project_requirements.*.quantity' => ['nullable', 'integer', 'min:0'],
            'box_pack_size' => ['nullable', 'integer', 'min:1'],
            'pot_type' => ['nullable', 'string', 'max:50'],
            'pot_size' => ['nullable', 'string', 'max:50'],
            'box_type' => ['nullable', 'string', 'max:50'],
            'sub_box_type' => ['nullable', 'string', 'max:50'],
            'branding' => ['nullable', 'array'],
            'branding.*' => ['string'],
            'delivery_location' => ['nullable', 'string', 'max:100'],
            'delivery_mode' => ['nullable', 'string', 'max:50'],
            'occasion' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,on_hold,completed,archived'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The project name is mandatory.',
            'client_name.required' => 'The client name is mandatory.',
            'product_name.required' => 'Please enter at least one product name.',
            'box_pack_size.required' => 'The box pack size is mandatory.',
            'box_pack_size.integer' => 'The box pack size must be a whole number.',
            'box_pack_size.min' => 'The box pack size must be at least 1.',
        ];
    }
}

