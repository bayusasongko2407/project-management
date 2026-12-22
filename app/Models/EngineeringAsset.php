<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringAsset extends Model
{
    protected $fillable = [
        'code', 'name', 'category', 'location', 'department', 'model', 'serial', 'ready_on', 'warranty_until', 'wbs_id',
    ];

    protected function casts(): array
    {
        return ['version' => 'integer', 'wbs_id' => 'integer'];
    }
}
