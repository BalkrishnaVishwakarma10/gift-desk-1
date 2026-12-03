<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Rules\MatchesActiveProject;
use Illuminate\Foundation\Http\FormRequest;

final class ImportOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'project_id' => ['bail', 'required', 'exists:projects,id', new MatchesActiveProject('import orders')],
        ];
    }
}
