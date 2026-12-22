<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringMaterialReceipt extends Model
{
    protected $fillable = [
        'project_id', 'purchase_order_id', 'source_receipt_id', 'recorded_by', 'number', 'number_key',
        'occurred_on', 'status', 'reason', 'version',
    ];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
