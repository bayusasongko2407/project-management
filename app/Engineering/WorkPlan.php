<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringTask;
use App\Models\EngineeringWbsNode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkPlan
{
    public const DECIMAL = 'regex:/^(?:100(?:\.0{1,2})?|(?:0|[1-9][0-9]?)(?:\.[0-9]{1,2})?)$/D';

    public static function version(Model $record, mixed $version): void
    {
        abort_unless($record->version === (int) $version, 409, 'Versi data berubah. Muat ulang rencana proyek.');
    }

    public static function wbs(int $projectId, int $nodeId): EngineeringWbsNode
    {
        $node = EngineeringWbsNode::query()->where('project_id', $projectId)->lockForUpdate()->find($nodeId);
        if (! $node) {
            throw ValidationException::withMessages(['wbs_id' => 'WBS harus berasal dari proyek yang sama.']);
        }

        return $node;
    }

    public static function parent(EngineeringProject $project, ?int $parentId, ?int $nodeId = null): void
    {
        if ($parentId === null) {
            return;
        }
        $parents = EngineeringWbsNode::query()->where('project_id', $project->id)->lockForUpdate()->pluck('parent_id', 'id')->all();
        if (! array_key_exists($parentId, $parents)) {
            throw ValidationException::withMessages(['parent_id' => 'Induk WBS harus berasal dari proyek yang sama.']);
        }
        if (EngineeringTask::query()->where('wbs_id', $parentId)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['parent_id' => 'WBS yang memiliki tugas tidak dapat menerima anak WBS.']);
        }
        $seen = [];
        for ($ancestor = $parentId; $ancestor !== null; $ancestor = $parents[$ancestor] ?? null) {
            $ancestor = (int) $ancestor;
            if ($ancestor === $nodeId || isset($seen[$ancestor])) {
                throw ValidationException::withMessages(['parent_id' => 'Struktur WBS tidak boleh berputar.']);
            }
            $seen[$ancestor] = true;
        }
    }

    public static function leaf(EngineeringProject $project, int $wbsId): void
    {
        self::wbs($project->id, $wbsId);
        if (EngineeringWbsNode::query()->where('project_id', $project->id)->where('parent_id', $wbsId)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['wbs_id' => 'Pilih WBS paling bawah untuk tugas.']);
        }
    }

    public static function dependencies(EngineeringProject $project, ?int $taskId, array $predecessors): void
    {
        if ($predecessors === []) {
            return;
        }
        $tasks = EngineeringTask::query()->where('project_id', $project->id);
        if ($tasks->whereIn('id', $predecessors)->lockForUpdate()->get(['id'])->count() !== count($predecessors)) {
            throw ValidationException::withMessages(['predecessor_ids' => 'Semua pendahulu harus berasal dari proyek yang sama.']);
        }
        if ($taskId === null) {
            return;
        }

        $edges = DB::table('engineering_task_dependencies as dependency')
            ->join('engineering_tasks as task', 'task.id', '=', 'dependency.task_id')
            ->where('task.project_id', $project->id)->lockForUpdate()
            ->get(['dependency.task_id', 'dependency.predecessor_id'])->groupBy('task_id');
        $seen = [];
        while ($predecessors !== []) {
            $candidate = (int) array_pop($predecessors);
            if ($candidate === $taskId) {
                throw ValidationException::withMessages(['predecessor_ids' => 'Dependensi tugas tidak boleh berputar.']);
            }
            if (isset($seen[$candidate])) {
                continue;
            }
            $seen[$candidate] = true;
            foreach ($edges[$candidate] ?? [] as $edge) {
                $predecessors[] = $edge->predecessor_id;
            }
        }
    }
}
