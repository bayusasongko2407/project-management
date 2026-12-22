<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\Access;
use Illuminate\Foundation\Http\FormRequest;

final class ApproveAccountEmail extends FormRequest
{
    public function authorize(): bool
    {
        return Access::canAdminister($this->user(), 'users.manage')
            && (int) $this->user()->id !== (int) $this->route('id');
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:190'],
            'version' => ['required', 'integer', 'min:1'],
            'password' => ['required', 'string', 'max:128', 'current_password'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.current_password' => 'Password Administrator tidak sesuai.',
            'reason.required' => 'Tuliskan alasan persetujuan akses email.',
        ];
    }
}
