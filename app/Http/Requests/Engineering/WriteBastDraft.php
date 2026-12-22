<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class WriteBastDraft extends FormRequest
{
    public function rules(): array
    {
        $edit = $this->isMethod('PATCH');
        $presence = $edit ? ['sometimes', 'required'] : ['required'];

        return [
            'version' => ['required', 'integer', 'min:1'],
            'project_id' => $edit ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'number' => $edit ? ['prohibited'] : ['sometimes', 'required', 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'document_on' => [...$presence, 'date_format:Y-m-d'],
            'work_summary' => [...$presence, 'string', 'max:10000'],
            'engineering_representative' => [...$presence, 'string', 'max:200'],
            'engineering_title' => [...$presence, 'string', 'max:120'],
            'client_representative' => [...$presence, 'string', 'max:200'],
            'client_title' => [...$presence, 'string', 'max:120'],
            'reason' => [$edit ? 'required' : 'nullable', 'string', 'max:2000'],
            'status' => ['prohibited'],
        ];
    }
}
