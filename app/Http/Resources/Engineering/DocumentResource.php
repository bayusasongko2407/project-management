<?php

namespace App\Http\Resources\Engineering;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\EngineeringDocument */
final class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->original_name,
            'mime' => $this->mime,
            'size_bytes' => $this->size_bytes,
            'created_at' => $this->created_at->utc()->toISOString(),
        ];
    }
}
