<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\Access;
use App\Engineering\AccountRoles;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAccountRoles extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return Access::canAdminister($actor, 'roles.manage') && (int) $actor->id !== (int) $this->route('id');
    }

    public function rules(): array
    {
        return AccountRoles::validationRules() + [
            'version' => ['required', 'integer', 'min:1'],
            'password' => ['required', 'string', 'max:128', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'roles.required' => 'Pilih setidaknya satu peran.',
            'roles.*.in' => 'Peran yang dipilih tidak tersedia.',
            'roles.*.distinct' => 'Pilih setiap peran hanya satu kali.',
            'password.current_password' => 'Password Administrator tidak sesuai.',
        ];
    }
}
