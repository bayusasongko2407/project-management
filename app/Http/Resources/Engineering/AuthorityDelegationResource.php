<?php

namespace App\Http\Resources\Engineering;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

final class AuthorityDelegationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return ['id' => (string) $row->id, 'project_id' => (string) $row->project_id, 'scope' => $row->scope,
            'grantor_id' => (string) $row->grantor_id, 'grantor_name' => $row->grantor_name,
            'delegate_id' => (string) $row->delegate_id, 'delegate_name' => $row->delegate_name,
            'starts_at' => Carbon::parse($row->starts_at, 'UTC')->toISOString(), 'ends_at' => Carbon::parse($row->ends_at, 'UTC')->toISOString(),
            'created_at' => Carbon::parse($row->created_at, 'UTC')->toISOString(), 'state' => $row->effective_state,
            'reason' => $row->reason, 'version' => (int) $row->version,
            'revoked_at' => $row->revoked_at === null ? null : Carbon::parse($row->revoked_at, 'UTC')->toISOString(),
            'revocation_reason' => $row->revocation_reason];
    }
}
