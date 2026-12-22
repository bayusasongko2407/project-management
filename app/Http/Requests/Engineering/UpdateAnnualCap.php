<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\BudgetAmounts;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAnnualCap extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'cap_amount' => ['required', 'string', BudgetAmounts::UNIT_PRICE],
            'reason' => ['required', 'string', 'max:2000']];
    }
}
