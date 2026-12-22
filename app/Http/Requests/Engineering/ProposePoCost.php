<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\BudgetAmounts;
use Illuminate\Foundation\Http\FormRequest;

final class ProposePoCost extends FormRequest
{
    protected function prepareForValidation(): void
    {
        try {
            $raw = $this->input('terms');
            $this->merge(['terms' => is_string($raw) ? json_decode($raw, true, 32, JSON_THROW_ON_ERROR) : null]);
        } catch (\JsonException) {
            $this->merge(['terms' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
            'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB],
            'terms' => ['required', 'array:rate,allocations'],
            'terms.rate' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,8})?$/D'],
            'terms.allocations' => ['required', 'array', 'list', 'min:1', 'max:900'],
            'terms.allocations.*' => ['required', 'array:id,gross,discount,extra,vat,vat_noncreditable'],
            'terms.allocations.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'terms.allocations.*.gross' => ['required', 'string', BudgetAmounts::QUANTITY],
            'terms.allocations.*.discount' => ['required', 'string', BudgetAmounts::QUANTITY],
            'terms.allocations.*.extra' => ['required', 'string', BudgetAmounts::QUANTITY],
            'terms.allocations.*.vat' => ['required', 'string', BudgetAmounts::QUANTITY],
            'terms.allocations.*.vat_noncreditable' => ['required', 'boolean'],
        ];
    }
}
