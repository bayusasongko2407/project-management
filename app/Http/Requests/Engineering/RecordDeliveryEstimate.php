<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordDeliveryEstimate extends FormRequest
{
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'min:1'],
            'allocation_id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:0'],
            'expected_on' => ['present', 'nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
