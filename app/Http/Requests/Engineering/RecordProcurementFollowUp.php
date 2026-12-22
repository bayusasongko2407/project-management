<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class RecordProcurementFollowUp extends FormRequest
{
    public function rules(): array
    {
        return [
            'spp_item_id' => ['nullable', 'integer', 'min:1'],
            'followed_up_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'contact' => ['nullable', 'string', 'max:160'],
            'method' => ['required', 'string', 'max:80'],
            'external_status' => ['nullable', 'string', 'max:160'],
            'result' => ['required', 'string', 'max:4000'],
            'issue' => ['nullable', 'string', 'max:4000'],
            'expected_po_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:followed_up_on'],
            'next_follow_up_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:followed_up_on'],
            'document_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
