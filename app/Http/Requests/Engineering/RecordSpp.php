<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\BudgetAmounts;
use Illuminate\Foundation\Http\FormRequest;

final class RecordSpp extends FormRequest
{
    public function rules(): array
    {
        $correction = $this->routeIs('engineering.spp.correct');
        $edit = $correction || $this->isMethod('PATCH');
        $presence = $edit ? ['sometimes', 'required'] : ['required'];

        $rules = [
            'project_id' => $edit ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'number' => [...$presence, 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'spp_date' => [...$presence, 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'version' => $edit ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'status' => ['prohibited'],
            'procurement_received_date' => ['prohibited'],
            'items' => [...$presence, 'array', 'list', 'min:1'],
            'items.*' => ['required', 'array:id,budget_line_id,name,description,quantity,unit,onsite_date,estimate_unit_price'],
            'items.*.id' => $edit ? ['sometimes', 'required', 'integer', 'min:1', 'distinct'] : ['prohibited'],
            'items.*.budget_line_id' => ['required', 'integer', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:200'],
            'items.*.description' => ['nullable', 'string', 'max:10000'],
            'items.*.quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.onsite_date' => ['required', 'date_format:Y-m-d'],
            'items.*.estimate_unit_price' => ['nullable', 'string', BudgetAmounts::UNIT_PRICE],
        ];

        if ($correction) {
            $rules['reason'] = ['required', 'string', 'max:2000'];
            $rules['document_id'] = ['required', 'integer', 'min:1'];
        }

        return $rules;
    }
}
