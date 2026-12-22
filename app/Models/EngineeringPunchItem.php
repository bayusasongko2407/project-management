<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringPunchItem extends Model
{
    protected $fillable = ['severity', 'description', 'assignee_id', 'due_on'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
