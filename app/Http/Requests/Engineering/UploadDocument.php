<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class UploadDocument extends FormRequest
{
    public const MAX_KIB = 20 * 1024;

    public function rules(): array
    {
        return [
            'subject_type' => ['required', 'in:client_request,project,task,spp,material_receipt,asset,testing_record,punch_item,bast_version'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:1'],
            'file' => ['required', 'file', 'max:'.self::MAX_KIB],
        ];
    }
}
