<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringSpp extends Model
{
    protected $table = 'engineering_spps';

    protected $guarded = ['id'];

    protected $casts = ['version' => 'integer'];
}
