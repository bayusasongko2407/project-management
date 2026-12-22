<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringBastDocument extends Model
{
    protected function casts(): array
    {
        return ['version' => 'integer', 'handover_number' => 'integer', 'current_draft_number' => 'integer'];
    }
}
