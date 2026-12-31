<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Requests;

use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Models\RentalVisitPhoto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompleteRentalVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var RentalVisit|null $visit */
        $visit = $this->route('visit');

        if (! $user || ! $visit) {
            return false;
        }

        if ($user->canManageOffice()) {
            return true;
        }

        return $user->isFieldStaff() && $visit->isAssignedTo($user);
    }

    public function rules(): array
    {
        return [
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['nullable', 'boolean'],
            'plants_checked' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'plants_healthy' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'plants_replaced' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'plants_added' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'plants_removed' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'replacement_notes' => ['nullable', 'string', 'max:2000'],
            'visit_notes' => ['nullable', 'string', 'max:2000'],
            'client_feedback' => ['nullable', 'string', 'max:500'],
            'survey_details' => ['nullable', 'array'],
            'survey_details.estimated_plants' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'survey_details.lighting_condition' => ['nullable', Rule::in(array_keys(RentalVisit::LIGHTING_OPTIONS))],
            'survey_details.ac_exposure' => ['nullable', Rule::in(array_keys(RentalVisit::AC_OPTIONS))],
            'survey_details.water_source_available' => ['nullable', 'boolean'],
            'survey_details.preferred_install_date' => ['nullable', 'date'],
            'auto_schedule_next' => ['nullable', 'boolean'],
            'next_visit_date' => ['nullable', 'date', 'after_or_equal:today'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'photo_category' => ['nullable', Rule::in(array_keys(RentalVisitPhoto::CATEGORIES))],
            'photo_caption' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'before_photos' => ['nullable', 'array', 'max:10'],
            'before_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'after_photos' => ['nullable', 'array', 'max:10'],
            'after_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'issue_photos' => ['nullable', 'array', 'max:10'],
            'issue_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'survey_photos' => ['nullable', 'array', 'max:10'],
            'survey_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
