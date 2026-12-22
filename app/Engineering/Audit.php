<?php
namespace App\Engineering;
use Illuminate\Support\Facades\DB;
final class Audit
{
    public static function record(int $actor, string $action, string $entity, int $id, array $changes = []): void {
        DB::table('engineering_audit')->insert(['actor_id'=>$actor,'action'=>$action,'entity'=>$entity,'entity_id'=>$id,'changes'=>json_encode($changes,JSON_THROW_ON_ERROR),'request_id'=>app()->bound('request')?request()->attributes->get('engineering_request_id'):null,'created_at'=>now()]);
    }
}
