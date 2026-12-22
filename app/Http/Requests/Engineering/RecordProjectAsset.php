<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordProjectAsset extends FormRequest
{
    public function rules(): array
    {
        $edit = $this->isMethod('PATCH');
        $required = $edit ? ['sometimes', 'required'] : ['required'];

        return [
            'project_id' => $edit ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'improves_asset_id' => $edit ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'version' => $edit ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'reason' => $edit ? ['required', 'string', 'max:2000'] : ['prohibited'],
            'status' => ['prohibited'],
            'code' => [...$required, 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'name' => [...$required, 'string', 'max:200'],
            'category' => [...$required, 'string', 'max:120'],
            'location' => [...$required, 'string', 'max:200'],
            'department' => [...$required, 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial' => ['nullable', 'string', 'max:120'],
            'wbs_id' => ['nullable', 'integer', 'min:1'],
            'ready_on' => ['nullable', 'date_format:Y-m-d'],
            'warranty_until' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
