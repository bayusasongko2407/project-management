<?php

namespace App\Http\Resources\Engineering;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\EngineeringAsset
 * @property-read string $project_name
 * @property-read string|null $wbs_code
 * @property-read string|null $wbs_title
 * @property-read int|null $visible_source_id
 * @property-read string|null $source_code
 * @property-read string|null $source_name
 * @property-read string $recorder_name
 * @property-read string|null $verifier_name
 */
final class AssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'project_id' => (string) $this->project_id,
            'project_name' => $this->project_name,
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'location' => $this->location,
            'department' => $this->department,
            'model' => $this->model,
            'serial' => $this->serial,
            'ready_on' => $this->ready_on,
            'warranty_until' => $this->warranty_until,
            'wbs_id' => $this->wbs_id === null ? null : (string) $this->wbs_id,
            'wbs_code' => $this->wbs_code,
            'wbs_title' => $this->wbs_title,
            'kind' => $this->improves_asset_id === null ? 'new' : 'improvement',
            'source_asset' => $this->visible_source_id === null ? null : [
                'id' => (string) $this->visible_source_id, 'code' => $this->source_code, 'name' => $this->source_name,
            ],
            'status' => $this->status,
            'version' => $this->version,
            'recorded_by' => ['id' => (string) $this->recorded_by, 'name' => $this->recorder_name],
            'verified_by' => $this->verified_by === null ? null : ['id' => (string) $this->verified_by, 'name' => $this->verifier_name],
            'verified_at' => $this->verified_at === null ? null : Carbon::parse($this->verified_at)->utc()->toISOString(),
            'verification_document_id' => $this->verification_document_id === null ? null : (string) $this->verification_document_id,
        ];
    }
}
