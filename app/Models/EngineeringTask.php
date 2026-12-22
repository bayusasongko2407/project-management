<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class EngineeringTask extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'version' => 'integer', 'weight_units' => 'integer',
        'reported_units' => 'integer', 'verified_units' => 'integer',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function wbs(): BelongsTo
    {
        return $this->belongsTo(EngineeringWbsNode::class, 'wbs_id');
    }

    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'engineering_task_dependencies', 'task_id', 'predecessor_id');
    }
}
