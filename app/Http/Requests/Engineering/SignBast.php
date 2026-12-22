<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class SignBast extends FormRequest
{
    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'party' => ['required', 'in:manager,client,asset'],
            'document_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'], 'consent_version' => ['required', 'in:engiboard-bast-v1'],
            'consent' => ['required', 'accepted'], 'password' => ['required', 'string', 'max:255']];
    }
}
