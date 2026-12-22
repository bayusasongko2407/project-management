<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class DecideUat extends FormRequest
{
    public function rules(): array
    {
        $failed = $this->input('decision') === 'fail';

        return [
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:pass,fail'],
            'reason' => [$failed ? 'required' : 'nullable', 'string', 'max:2000'],
            'findings' => [$failed ? 'required' : 'prohibited', 'array', 'list', 'min:1', 'max:20'],
            'findings.*' => ['required', 'array:description,severity'],
            'findings.*.description' => ['required', 'string', 'max:2000'],
            'findings.*.severity' => ['required', 'in:critical,major,minor'],
        ];
    }
}
