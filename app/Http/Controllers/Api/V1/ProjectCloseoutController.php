<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\BastFinal;
use App\Engineering\PrivateDocument;
use App\Engineering\ProjectCloseout;
use App\Engineering\WorkPlan;
use App\Http\Requests\Engineering\SubmitCloseout;
use App\Http\Requests\Engineering\UploadDocument;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ProjectCloseoutController
{
    public function check(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['documents_complete' => ['sometimes', 'in:0,1']]);
        $p = ProjectCloseout::projects($r->user())->findOrFail($id);

        return DB::transaction(fn () => response()->json(['data' => ProjectCloseout::evaluate($p, ($v['documents_complete'] ?? '1') === '1') + ['project_version' => $p->version, 'project_status' => $p->status]]));
    }

    public function owners(Request $r, int $id): JsonResponse
    {
        $p = ProjectCloseout::projects($r->user())->findOrFail($id);
        abort_unless($r->user()->can('closeout.decide') || ((int) $p->leader_id === (int) $r->user()->id && $r->user()->can('closeout.submit')), 403);

        return $this->people($r, $id, false);
    }

    public function officers(Request $r, int $id): JsonResponse
    {
        Access::require($r->user(), 'bast.release');
        abort_unless($r->user()->hasRole('engineering_manager'), 403);
        BastFinal::ready();
        Access::internalProjects($r->user())->findOrFail($id);

        return $this->people($r, $id, true);
    }

    private function people(Request $r, int $project, bool $asset): JsonResponse
    {
        $v = $r->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v['q'] ?? '');
        $p = EngineeringProject::findOrFail($project);
        $applicable = DB::table('engineering_asset_impacts')->where('project_id', $project)->where('status', 'applicable')->exists();
        $users = User::query()->where('active', true)->permission('projects.view');
        if ($asset) {
            $users->role('engineering_fixed_asset')->permission('assets.view')->permission('bast.sign');
            if (! $applicable) {
                $users->whereRaw('1=0');
            }
        } else {
            $users->permission('closeout.view')->permission('closeout.followup')->where(function ($q) use ($p, $project, $applicable) {
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', ['engineering_manager', 'engineering_analyst', 'engineering_administration']))
                    ->orWhere(fn ($r) => $r->where('id', $p->leader_id)->whereHas('roles', fn ($role) => $role->where('name', 'project_leader')))
                    ->orWhere(fn ($r) => $r->whereIn('id', DB::table('engineering_project_members')->where('project_id', $project)->select('user_id'))->whereHas('roles', fn ($role) => $role->where('name', 'project_member')));
                if ($applicable) {
                    $q->orWhereHas('roles', fn ($r) => $r->where('name', 'engineering_fixed_asset'));
                }
            });
        }
        $rows = $users->when($term !== '', fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$term.'%']))->orderBy('name')->orderBy('id')->paginate($v['per_page'] ?? 25, ['id', 'name']);

        return ProjectPlanController::collection($rows, fn ($u) => ['id' => (string) $u->id, 'name' => $u->name]);
    }

    public function proof(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['project_version' => ['required', 'integer', 'min:1'], 'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB]]);
        $p = ProjectCloseout::projects($r->user())->lockForUpdate()->findOrFail($id);
        abort_unless(($r->user()->can('closeout.submit') && (int) $p->leader_id === (int) $r->user()->id) || ($r->user()->hasRole('engineering_manager') && $r->user()->can('closeout.decide')), 403);
        abort_unless(in_array($p->status, ['handed_over', 'closing'], true), 409, 'Bukti pengajuan hanya tersedia saat serah terima/peninjauan penutupan.');
        WorkPlan::version($p, $v['project_version']);
        $file = app(PrivateDocument::class)->store($r->file('file'), $r->user()->id, $r->attributes->get('engineering_file_digest'), ['project_id' => $id]);
        $p->version++;
        $p->save();
        Audit::record($r->user()->id, 'closeout_proof', 'project', $id, ['document_id' => $file->id, 'version' => $p->version]);

        return response()->json(['data' => ['id' => (string) $file->id, 'project_version' => $p->version]], 201);
    }

    public function submit(SubmitCloseout $r, int $id): JsonResponse
    {
        return response()->json(['data' => ProjectCloseout::submit($r->user(), $id, $r->validated())], 201);
    }

    public function decide(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['version' => ['required', 'integer', 'min:1'], 'decision' => ['required', 'in:approve,return'], 'reason' => ['required', 'string', 'max:2000'], 'password' => ['required', 'string', 'max:255']]);

        return response()->json(['data' => ProjectCloseout::decide($r->user(), $id, $v)]);
    }

    public function index(Request $r, int $id): JsonResponse
    {
        ProjectCloseout::projects($r->user())->findOrFail($id);
        $v = $r->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $rows = ProjectCloseout::visible($r->user())->where('project_id', $id)->orderByDesc('id')->paginate($v['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($c) => ['id' => (string) $c->id, 'project_id' => (string) $c->project_id, 'version' => (int) $c->version,
            'status' => $c->status, 'submitted_by' => (string) $c->submitted_by, 'decided_by' => $c->decided_by === null ? null : (string) $c->decided_by, 'reason' => $c->reason, 'decision_reason' => $c->decision_reason, 'basis_hash' => $c->basis_hash, 'created_at' => Carbon::parse($c->created_at)->utc()->toISOString()]);
    }

    public function obligations(Request $r, int $id): JsonResponse
    {
        $closeout = ProjectCloseout::visible($r->user())->where('id', $id)->first();
        abort_unless($closeout, 404);
        $v = $r->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $rows = DB::table('engineering_closeout_obligations as o')->join('users as owner', 'owner.id', 'o.owner_id')->where('o.closeout_id', $id);
        if (! $r->user()->hasAnyRole(['engineering_manager', 'project_leader', 'engineering_analyst', 'engineering_administration', 'engineering_fixed_asset'])) {
            $rows->where('o.owner_id', $r->user()->id);
        }

        return ProjectPlanController::collection($rows->orderBy('o.id')->paginate($v['per_page'] ?? 25, ['o.*', 'owner.name as owner_name']), fn ($o) => ['id' => (string) $o->id, 'key' => $o->obligation_key, 'kind' => $o->kind, 'source_id' => $o->source_id === null ? null : (string) $o->source_id,
            'title' => $o->title, 'owner_id' => (string) $o->owner_id, 'owner_name' => $o->owner_name, 'due_on' => $o->due_on, 'status' => $o->status, 'version' => (int) $o->version,
            'document_id' => (string) $o->document_id, 'reason' => $o->reason, 'overdue' => $o->status !== 'fulfilled' && $o->due_on < now('Asia/Jakarta')->toDateString()]);
    }

    public function history(Request $r, int $id): JsonResponse
    {
        abort_unless(ProjectCloseout::visible($r->user())->where('id', $id)->exists(), 404);
        $v = $r->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        return ProjectPlanController::collection(DB::table('engineering_closeout_events')->where('closeout_id', $id)->orderByDesc('id')->paginate($v['per_page'] ?? 25), fn ($e) => ['id' => (string) $e->id, 'actor_id' => (string) $e->actor_id, 'version' => (int) $e->version, 'action' => $e->action, 'reason' => $e->reason, 'snapshot_hash' => $e->snapshot_hash, 'created_at' => Carbon::parse($e->created_at)->utc()->toISOString()]);
    }

    public function followup(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['version' => ['required', 'integer', 'min:1'], 'action' => ['required', 'in:note,submit_completion,verify_completion,return_completion,reassign'],
            'note' => ['required', 'string', 'max:2000'], 'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB],
            'owner_id' => ['required_if:action,reassign', 'integer', 'min:1'], 'due_on' => ['required_if:action,reassign', 'date_format:Y-m-d']]);

        return response()->json(['data' => ProjectCloseout::followup($r->user(), $id, $v, $r->file('file'), $r->attributes->get('engineering_file_digest'))], 201);
    }

    public function followups(Request $r, int $id): JsonResponse
    {
        $o = DB::table('engineering_closeout_obligations')->where('id', $id)->whereIn('closeout_id', ProjectCloseout::visible($r->user())->select('id'))->first();
        abort_unless($o, 404);
        abort_unless((int) $o->owner_id === (int) $r->user()->id || $r->user()->hasAnyRole(['engineering_manager', 'project_leader', 'engineering_analyst', 'engineering_administration', 'engineering_fixed_asset']), 403);
        $v = $r->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        return ProjectPlanController::collection(DB::table('engineering_closeout_followups')->where('obligation_id', $id)->orderByDesc('id')->paginate($v['per_page'] ?? 25), fn ($f) => ['id' => (string) $f->id, 'actor_id' => (string) $f->actor_id, 'action' => $f->action, 'version' => (int) $f->version, 'note' => $f->note, 'document_id' => (string) $f->document_id, 'changes' => json_decode($f->snapshot, true), 'created_at' => Carbon::parse($f->created_at)->utc()->toISOString()]);
    }
}
