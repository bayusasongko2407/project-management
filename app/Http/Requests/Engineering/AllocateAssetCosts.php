<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\AssetCosts;
use Illuminate\Foundation\Http\FormRequest;

final class AllocateAssetCosts extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('engineering_fixed_asset') && $this->user()->can('assets.allocate') && AssetCosts::canRead($this->user());
    }

    public function rules(): array
    {
        return [
            'asset_version' => ['required', 'integer', 'min:1'], 'cost_version' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:2000'],
            'allocations' => ['present', 'array', 'list', 'max:100'],
            'allocations.*' => ['required', 'array:allocation_id,amount_idr,source_event_id'],
            'allocations.*.allocation_id' => ['required', 'integer', 'min:1', 'distinct'],
            'allocations.*.source_event_id' => ['required', 'integer', 'min:1'],
            'allocations.*.amount_idr' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,22})$/D'],
        ];
    }
}
