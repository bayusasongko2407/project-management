<?php

namespace App\Http\Resources\Engineering;

use App\Models\EngineeringProject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EngineeringProject */
final class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => (string) $this->id, 'code' => $this->code, 'name' => $this->name, 'request_id' => (string) $this->request_id, 'client_id' => (string) $this->client_id, 'leader_id' => (string) $this->leader_id, 'leader_name' => $this->whenLoaded('leader', fn () => $this->leader?->name), 'client_name' => $this->whenLoaded('client', fn () => $this->client?->name), 'department' => $this->department, 'location' => $this->location, 'classification' => $this->classification, 'target_date' => $this->target_date, 'status' => $this->status, 'scope' => $this->scope, 'acceptance_criteria' => $this->acceptance_criteria, 'version' => $this->version, 'survey' => $this->when((int) $request->user()->id !== (int) $this->client_id, $this->survey)];
    }
}
