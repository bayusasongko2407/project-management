<?php

namespace App\Engineering;

use Illuminate\Validation\Rule;

final class AccountRoles
{
    public static function keys(): array
    {
        return json_decode(file_get_contents(base_path('spec/permissions.json')), true, 512, JSON_THROW_ON_ERROR)['roles'];
    }

    public static function validationRules(): array
    {
        $keys = self::keys();

        return [
            'roles' => ['required', 'array', 'list', 'min:1', 'max:'.count($keys)],
            'roles.*' => ['required', 'string', 'distinct', Rule::in($keys)],
        ];
    }
}
