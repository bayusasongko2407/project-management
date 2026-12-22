<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class DecideBudget extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['delegation_id' => ['sometimes', 'nullable', 'integer', 'min:1'], 'version' => ['required', 'integer', 'min:1'], 'decision' => ['required', 'in:approve,return,reject'],
            'note' => ['required_if:decision,return,reject', 'nullable', 'string', 'max:2000']];
    }
}
