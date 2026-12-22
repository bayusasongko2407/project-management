<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\BudgetAmounts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

final class RecordMaterialReceipt extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->input('receipt');
        try {
            $receipt = is_string($payload) ? json_decode($payload, true, 32, JSON_THROW_ON_ERROR) : null;
        } catch (\JsonException) {
            $receipt = null;
        }
        if (! is_array($receipt)) {
            throw ValidationException::withMessages(['receipt' => 'Data penerimaan atau retur harus berupa objek JSON.']);
        }
        $this->merge(['receipt' => $receipt]);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB],
            'receipt' => ['required', 'array:project_id,purchase_order_id,source_receipt_id,number,occurred_on,reason,items'],
            'receipt.project_id' => ['required', 'integer', 'min:1'],
            'receipt.purchase_order_id' => ['required', 'integer', 'min:1'],
            'receipt.source_receipt_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'receipt.number' => ['required', 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'receipt.occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'receipt.reason' => [$this->filled('receipt.source_receipt_id') ? 'required' : 'prohibited', 'string', 'max:2000'],
            'receipt.items' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'receipt.items.*' => ['required', 'array:allocation_id,quantity,condition'],
            'receipt.items.*.allocation_id' => ['required', 'integer', 'min:1', 'distinct'],
            'receipt.items.*.quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'receipt.items.*.condition' => ['required', 'string', 'max:200'],
        ];
    }
}
