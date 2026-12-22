<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringTestingRecord extends Model
{
    protected $fillable = ['title', 'tested_on', 'result', 'outcome'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'uat_number' => 'integer'];
    }
}
