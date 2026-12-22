<?php
namespace App\Http\Controllers\Api\V1;
use App\Engineering\Audit;
use App\Engineering\EngineeringMfa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\TransientToken;
final class DeviceTokenController
{
    private function user(Request $r) {
        $u=$r->user();
        abort_unless(app()->environment(['local','testing']) && config('engineering.workflow_enabled'),503);
        abort_unless($u?->active && Auth::guard('web')->check() && $u->currentAccessToken() instanceof TransientToken,403,'Gunakan sesi web untuk pengelolaan token.');
        return $u;
    }
    public function index(Request $r) {
        $u=$this->user($r);
        return response()->json(['data'=>$u->tokens()->latest('id')->limit(100)->get(['id','name','last_used_at','expires_at','created_at'])->map(fn($t)=>['id'=>(string)$t->id,'name'=>$t->name,'last_used_at'=>$t->last_used_at,'expires_at'=>$t->expires_at,'created_at'=>$t->created_at])]);
    }
    public function issue(Request $r) {
        $u=$this->user($r);
        $v=$r->validate(['name'=>'required|string|max:100','password'=>'required|current_password:web']);
        return DB::transaction(function() use($u,$v,$r) {
            $locked=$this->lockCurrentAccount($u);
            abort_if($locked->tokens()->count()>=10,422,'Maksimal 10 token; cabut token lama.');
            EngineeringMfa::enforce($r, $locked);
            $abilities = ['engineering:api'];
            if (EngineeringMfa::required($locked)) {
                $abilities[] = EngineeringMfa::proof($locked);
            }
            $t=$locked->createToken($v['name'],$abilities,now()->addDays(30));
            Audit::record($u->id,'issue_token','api_token',$t->accessToken->id);
            return response()->json(['data'=>['id'=>(string)$t->accessToken->id,'token'=>$t->plainTextToken,'expires_at'=>$t->accessToken->expires_at]],201)->header('Cache-Control','no-store');
        });
    }
    public function revoke(Request $r,int $id) {
        $u=$this->user($r);
        $r->validate(['password'=>'required|current_password:web']);
        DB::transaction(function() use($u,$id){ $t=$this->lockCurrentAccount($u)->tokens()->lockForUpdate()->findOrFail($id); $t->delete(); Audit::record($u->id,'revoke_token','api_token',$id); });
        return response()->json(['data'=>['id'=>(string)$id]]);
    }

    private function lockCurrentAccount(User $user): User
    {
        $account = User::query()->lockForUpdate()->findOrFail($user->id);
        abort_unless($account->active, 403);
        abort_unless((int) $account->engineering_account_version === (int) ($user->engineering_account_version ?? 1), 401, 'Sesi akun tidak berlaku.');

        return $account;
    }
}
