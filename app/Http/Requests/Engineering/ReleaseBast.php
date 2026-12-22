<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class ReleaseBast extends FormRequest
{
    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'method' => ['required', 'in:in_app,upload'],
            'acceptance' => ['required', 'in:clean,conditional'], 'asset_officer_id' => ['nullable', 'integer', 'min:1'],
            'password' => ['required', 'string', 'max:255'], 'reason' => ['required', 'string', 'max:2000']];
    }
}
