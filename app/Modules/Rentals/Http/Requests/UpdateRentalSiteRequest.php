<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Requests;

use App\Modules\Rentals\Models\RentalSite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateRentalSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageOffice() ?? false;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['nullable', 'exists:projects,id'],
            'company_name' => ['required', 'string', 'max:255'],
            'site_name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(RentalSite::STATUSES))],
            'site_mode' => ['nullable', Rule::in(array_keys(RentalSite::SITE_MODES))],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_alternate_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'map_link' => ['nullable', 'url', 'max:500'],
            'assigned_staff_ids' => ['nullable', 'array'],
            'assigned_staff_ids.*' => ['integer', 'exists:users,id'],
            'plant_items' => ['nullable', 'array'],
            'plant_items.*.name' => ['nullable', 'string', 'max:160'],
            'plant_items.*.qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'pot_items' => ['nullable', 'array'],
            'pot_items.*.name' => ['nullable', 'string', 'max:160'],
            'pot_items.*.size' => ['nullable', 'string', 'max:100'],
            'pot_items.*.qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'contract_start_date' => ['nullable', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'po_date' => ['nullable', 'date'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'contract_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'visit_frequency' => ['required', Rule::in(array_keys(RentalSite::FREQUENCIES))],
            'visit_interval_days' => ['nullable', 'required_if:visit_frequency,custom', 'integer', 'min:1', 'max:365'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
