<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\BudgetAmounts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

final class RecordPurchaseOrder extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->input('order');
        try {
            $order = is_string($payload) ? json_decode($payload, true, 32, JSON_THROW_ON_ERROR) : null;
        } catch (\JsonException) {
            $order = null;
        }
        if (! is_array($order)) {
            throw ValidationException::withMessages(['order' => 'Data PO harus berupa objek JSON.']);
        }
        $this->merge(['order' => $order]);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB],
            'order' => ['required', 'array:issuer,number,issued_on,vendor,currency,lines'],
            'order.issuer' => ['required', 'string', 'max:160', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'order.number' => ['required', 'string', 'max:80', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'order.issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'order.vendor' => ['required', 'string', 'max:160'],
            'order.currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/D'],
            'order.lines' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'order.lines.*' => ['required', 'array:description,unit,quantity,document_amount,allocations'],
            'order.lines.*.description' => ['required', 'string', 'max:200'],
            'order.lines.*.unit' => ['required', 'string', 'max:40'],
            'order.lines.*.quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'order.lines.*.document_amount' => ['required', 'string', BudgetAmounts::QUANTITY],
            'order.lines.*.allocations' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'order.lines.*.allocations.*' => ['required', 'array:spp_item_id,spp_version,quantity,document_amount'],
            'order.lines.*.allocations.*.spp_item_id' => ['required', 'integer', 'min:1'],
            'order.lines.*.allocations.*.spp_version' => ['required', 'integer', 'min:1'],
            'order.lines.*.allocations.*.quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'order.lines.*.allocations.*.document_amount' => ['required', 'string', BudgetAmounts::QUANTITY],
        ];
    }
}
