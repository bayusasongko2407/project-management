<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordAssetImpact extends FormRequest
{
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:applicable,not_applicable'],
            'reason' => ['required_if:status,not_applicable', 'nullable', 'string', 'max:2000'],
        ];
    }
}
