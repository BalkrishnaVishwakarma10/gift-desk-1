<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Requests;

use App\Modules\Rentals\Models\RentalVisit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRentalVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageOffice() ?? false;
    }

    public function rules(): array
    {
        return [
            'rental_site_id' => ['required', 'exists:rental_sites,id'],
            'visit_type' => ['required', Rule::in(array_keys(RentalVisit::TYPES))],
            'assigned_staff_id' => ['nullable', 'exists:users,id'],
            'scheduled_date' => ['required', 'date'],
            'scheduled_time_slot' => ['nullable', 'string', 'max:100'],
            'visit_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
