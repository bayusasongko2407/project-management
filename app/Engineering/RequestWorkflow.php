<?php
namespace App\Engineering;
use App\Models\User;
use App\Models\EngineeringRequest;
use App\Models\EngineeringProject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class RequestWorkflow
{
    public function transition(User $actor, int $id, string $action, array $data): EngineeringRequest
    {
        $transitions = [
            'submit' => ['submitted', ['draft' => 'requests.submit', 'revision_required' => 'requests.submit']],
            'verify' => ['verified', ['submitted' => 'requests.verify']],
            'return' => ['revision_required', ['submitted' => 'requests.verify', 'verified' => 'requests.decide']],
            'approve' => ['approved', ['verified' => 'requests.decide']],
            'reject' => ['rejected', ['verified' => 'requests.decide']],
            'hold' => ['on_hold', ['verified' => 'requests.decide']],
            'resume' => ['verified', ['on_hold' => 'requests.decide']],
        ];
        abort_unless(isset($transitions[$action]), 404);
        [$nextStatus, $permissions] = $transitions[$action];
        abort_unless(
            $actor->active && collect($permissions)->contains(fn (string $permission) => $actor->can($permission)),
            403,
            'Akses ditolak.',
        );

        return DB::transaction(function () use ($actor, $id, $action, $data, $nextStatus, $permissions) {
            $row = Access::requests($actor)->lockForUpdate()->findOrFail($id);
            $previousStatus = $row->status;
            $permission = $permissions[$previousStatus] ?? null;
            abort_unless($permission, 409, 'Transisi status tidak diizinkan.');
            Access::require($actor, $permission);
            abort_unless($row->version === (int) $data['version'], 409, 'Versi data berubah.');

            $ownsRequest = (int) $row->requester_id === (int) $actor->id;
            if ($action === 'submit') {
                abort_unless($ownsRequest, 403);
            } else {
                if ($ownsRequest) {
                    throw new RequestSelfReviewDenied;
                }
            }

            $reason = $data['reason'] ?? null;
            $row->status = $nextStatus;
            $row->version++;
            $row->decision_reason = $reason;
            $row->save();
            Audit::record($actor->id, $action, 'client_request', $row->id, [
                'from' => $previousStatus,
                'to' => $nextStatus,
                'version' => $row->version,
                'reason' => $reason,
            ]);
            RequestNotifications::record($row, $actor->id, $action);
            return $row;
        });
    }
    public function assign(User $actor,int $id,array $data): EngineeringRequest {
        Access::require($actor,'projects.assign');
        return DB::transaction(function() use($actor,$id,$data){
            $row=Access::requests($actor)->lockForUpdate()->findOrFail($id);
            abort_unless($row->status==='approved' && $row->version===(int)$data['version'],409);
            abort_if((int)$row->requester_id===(int)$actor->id,403);
            abort_if(EngineeringProject::where('request_id',$row->id)->exists(),409,'Proyek sudah terdaftar.');
            $leader=User::findOrFail($data['leader_id']); abort_if((int)$leader->id===(int)$row->requester_id,422,'Pemohon tidak dapat menjadi Leader proyek sendiri.'); abort_unless($leader->active && $leader->hasRole('project_leader'),422,'Leader tidak aktif atau bukan Project Leader.');
            $row->leader_id=$leader->id; $row->version++; $row->save();
            Audit::record($actor->id,'assign','client_request',$row->id,['leader_id'=>$leader->id]);
            RequestNotifications::record($row, $actor->id, 'assign');
            return $row;
        });
    }
    public function register(User $actor,int $id,array $data): EngineeringProject {
        Access::require($actor,'projects.register');
        return DB::transaction(function() use($actor,$id,$data){
            $row=Access::requests($actor)->lockForUpdate()->findOrFail($id);
            abort_unless($row->status==='approved' && $row->leader_id && $row->version===(int)$data['version'],409,'Request belum siap.');
            abort_if(EngineeringProject::where('request_id',$row->id)->exists(),409,'Proyek sudah terdaftar.');
            $leader=User::findOrFail($row->leader_id); abort_unless($leader->active && $leader->hasRole('project_leader'),422);
            $p=EngineeringProject::create(['code'=>(string)Str::uuid(),'request_id'=>$row->id,'client_id'=>$row->requester_id,'leader_id'=>$row->leader_id,'name'=>$row->title,'department'=>$row->department,'location'=>$row->location,'classification'=>$data['classification'],'target_date'=>$row->required_date,'status'=>'initiated','version'=>1]);
            $row->version++; $row->save();
            Audit::record($actor->id,'register','project',$p->id,['request_id'=>$row->id]);
            RequestNotifications::record($row, $actor->id, 'register');
            return $p;
        });
    }
}
