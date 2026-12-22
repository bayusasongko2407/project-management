<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EngineeringDocument extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'request_id', 'project_id', 'task_id', 'spp_id', 'material_receipt_id', 'asset_id', 'testing_record_id', 'punch_item_id', 'bast_version_id', 'uploaded_by', 'storage_key', 'original_name',
        'mime', 'size_bytes', 'sha256', 'created_at', 'ope_id', 'purpose', 'supersedes_id', 'attachment_policy_version', 'retain_until', 'ope_category',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'size_bytes' => 'integer'];
    }

    public function storagePath(): string
    {
        return 'engineering-documents/'.$this->storage_key;
    }
}
