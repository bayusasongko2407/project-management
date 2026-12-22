<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringMilestone extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['version' => 'integer'];
}
