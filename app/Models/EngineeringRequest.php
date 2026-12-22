<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class EngineeringRequest extends Model
{
    protected $table = 'engineering_requests';
    protected $guarded = ['id'];
    protected $casts = ['version'=>'integer'];
}
