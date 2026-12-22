<?php

namespace App\Http\Requests\Engineering;

use App\Engineering\AssetCosts;
use Illuminate\Foundation\Http\FormRequest;

final class VerifyAssetCosts extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('engineering_fixed_asset') && $this->user()->can('assets.verify') && AssetCosts::canRead($this->user());
    }

    public function rules(): array
    {
        return ['asset_version' => ['required', 'integer', 'min:1'], 'cost_version' => ['required', 'integer', 'min:1'],
            'basis_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'reason' => ['required', 'string', 'max:2000'], 'document_id' => ['required', 'integer', 'min:1']];
    }
}
