<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\AuthorityDelegation;
use Illuminate\Foundation\Http\FormRequest;

final class CreateAuthorityDelegation extends FormRequest
{
    public function authorize(): bool
    {
        return AuthorityDelegation::eligible($this->user());
    }

    public function rules(): array
    {
        $timestamp = ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D'];

        return ['delegate_id' => ['required', 'integer', 'min:1'], 'starts_at' => $timestamp,
            'ends_at' => [...$timestamp, 'after:starts_at'], 'reason' => ['required', 'string', 'max:2000'],
            'password' => ['required', 'string', 'max:255']];
    }
}
