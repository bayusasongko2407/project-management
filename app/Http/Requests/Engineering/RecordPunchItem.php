<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordPunchItem extends FormRequest
{
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return [
                'version' => ['required', 'integer', 'min:1'],
                'assignee_id' => ['required', 'integer', 'min:1'],
                'due_on' => ['required', 'date_format:Y-m-d'],
            ];
        }

        return [
            'testing_record_id' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:2000'],
            'severity' => ['required', 'in:critical,major,minor'],
            'assignee_id' => ['required', 'integer', 'min:1'],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
