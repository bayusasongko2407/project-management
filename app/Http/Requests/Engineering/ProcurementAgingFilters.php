<?php

namespace App\Http\Requests\Engineering;

use Illuminate\Foundation\Http\FormRequest;

final class ProcurementAgingFilters extends FormRequest
{
    public function rules(): array
    {
        $endDate = ['sometimes', 'required', 'date_format:Y-m-d'];
        if ($this->filled('received_from')) {
            $endDate[] = 'after_or_equal:received_from';
        }

        return [
            'project_id' => ['sometimes', 'integer', 'min:1'],
            'received_from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'received_through' => $endDate,
            'follow_up' => ['sometimes', 'in:due,scheduled,unscheduled'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
