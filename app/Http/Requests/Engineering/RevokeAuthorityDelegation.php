<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\AuthorityDelegation;
use Illuminate\Foundation\Http\FormRequest;

final class RevokeAuthorityDelegation extends FormRequest
{
    public function authorize(): bool
    {
        return AuthorityDelegation::eligible($this->user());
    }

    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000'],
            'password' => ['required', 'string', 'max:255']];
    }
}
