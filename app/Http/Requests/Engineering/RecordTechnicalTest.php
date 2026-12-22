<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordTechnicalTest extends FormRequest
{
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:200'],
            'tested_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'result' => ['required', 'string', 'max:10000'],
            'outcome' => ['required', 'in:passed,failed'],
        ];
    }
}
