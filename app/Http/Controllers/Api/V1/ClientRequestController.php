<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\RequestWorkflow;
use App\Http\Requests\Engineering\ClientRequestInput;
use App\Http\Resources\Engineering\ClientRequestResource;
use App\Models\EngineeringRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class ClientRequestController
{
    public function index(Request $r)
    {
        $v = $r->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100', 'q' => 'sometimes|nullable|string|max:120', 'status' => 'sometimes|nullable|in:draft,submitted,verified,revision_required,approved,rejected,on_hold']);
        $q = Access::requests($r->user());
        if (! empty($v['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v['q']).'%';
            $q->where(fn ($filter) => $filter->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("number LIKE ? ESCAPE '!'", [$term]));
        }
        if (! empty($v['status'])) {
            $q->where('status', $v['status']);
        }

        return ClientRequestResource::collection($q->latest('id')->paginate($v['per_page'] ?? 25));
    }

    public function show(Request $r, int $id)
    {
        $row = Access::requests($r->user())->findOrFail($id);
        Gate::authorize('view', $row);

        return new ClientRequestResource($row);
    }

    public function store(ClientRequestInput $r)
    {
        $u = $r->user();
        Access::require($u, 'requests.create');
        abort_unless($u->department, 422, 'Departemen akun belum ditentukan.');
        $row = EngineeringRequest::create($r->validated() + ['number' => (string) Str::uuid(), 'requester_id' => $u->id, 'department' => $u->department, 'request_date' => now('Asia/Jakarta')->toDateString(), 'status' => 'draft', 'version' => 1]);
        Audit::record($u->id, 'create', 'client_request', $row->id);

        return response()->json(['data' => ['id' => (string) $row->id, 'status' => $row->status, 'version' => $row->version]], 201);
    }

    public function update(ClientRequestInput $r, int $id)
    {
        $row = Access::requests($r->user())->where('requester_id', $r->user()->id)->lockForUpdate()->findOrFail($id);
        $v = $r->validated();
        abort_unless($row->version === (int) $v['version'] && in_array($row->status, ['draft', 'revision_required'], true), 409);
        Gate::authorize('update', $row);
        unset($v['version']);
        $row->fill($v);
        $row->version++;
        $row->save();
        Audit::record($r->user()->id, 'update', 'client_request', $row->id, ['version' => $row->version]);

        return response()->json(['data' => ['id' => (string) $row->id, 'status' => $row->status, 'version' => $row->version]]);
    }

    public function transition(Request $r, int $id, string $action, RequestWorkflow $flow)
    {
        $reasonRequired = in_array($action, ['return', 'reject', 'hold', 'resume'], true);
        $v = $r->validate([
            'version' => 'required|integer|min:1',
            'reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);
        $row = $flow->transition($r->user(), $id, $action, $v);

        return response()->json(['data' => ['id' => (string) $row->id, 'status' => $row->status, 'version' => $row->version]]);
    }

    public function assign(Request $r, int $id, RequestWorkflow $flow)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'leader_id' => 'required|integer|min:1']);
        $row = $flow->assign($r->user(), $id, $v);

        return response()->json(['data' => ['id' => (string) $row->id, 'version' => $row->version, 'status' => $row->status]]);
    }

    public function register(Request $r, int $id, RequestWorkflow $flow)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'classification' => 'required|in:capex,opex,mixed']);
        $row = $flow->register($r->user(), $id, $v);

        return response()->json(['data' => ['id' => (string) $row->id, 'version' => $row->version, 'status' => $row->status]], 201);
    }
}
