<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitCloseout extends FormRequest
{
    public function rules(): array
    {
        return ['project_version' => ['required', 'integer', 'min:1'], 'basis_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'documents_complete' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:2000'], 'exceptions' => ['present', 'array', 'list', 'max:100'],
            'exceptions.*' => ['required', 'array:key,owner_id,due_on,document_id,reason'], 'exceptions.*.key' => ['required', 'string', 'max:100', 'distinct'],
            'exceptions.*.owner_id' => ['required', 'integer', 'min:1'], 'exceptions.*.due_on' => ['required', 'date_format:Y-m-d'],
            'exceptions.*.document_id' => ['required', 'integer', 'min:1'], 'exceptions.*.reason' => ['required', 'string', 'max:2000']];
    }
}
