<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringWbsNode extends Model
{
    protected $table = 'engineering_wbs_nodes';

    protected $guarded = ['id'];

    protected $casts = ['version' => 'integer'];
}
