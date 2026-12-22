<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class HierarchicalPlan
{
    public static function read(User $actor, string $kind, int $subject, bool $includeActions = false): array
    {
        $work = WorkScope::readRecord($actor, $kind, $subject);
        $plan = DB::table('engineering_work_plans')->where('kind', $kind)->where('subject_id', $subject)->first();
        $linksReady = Schema::hasColumn('engineering_plan_milestones', 'node_id');
        $projectFields = $kind === 'project' ? ['project_tasks' => [], 'task_assignees' => [], 'can_edit_tasks' => WorkScope::hasOperationalAccess($actor, $kind, $subject) && ProjectTaskPlan::canEdit($actor, $work)] : [];
        if (! $plan) {
            return self::withSchedule($projectFields + ['id' => null, 'version' => 0, 'active' => false, 'nodes' => [], 'tasks' => [], 'milestones' => [], 'progress' => null, 'milestone_links_ready' => $linksReady], []);
        }
        $nodes = DB::table('engineering_plan_nodes')->where('plan_id', $plan->id)->where('active', true)->orderBy('id')->get();
        $keys = $nodes->pluck('key', 'id');

        $result = ['id' => (string) $plan->id, 'version' => (int) $plan->version, 'active' => (bool) $plan->active,
            'nodes' => $nodes->map(fn ($n) => ['id' => (string) $n->id, 'key' => $n->key, 'parent_key' => $keys[$n->parent_id] ?? null, 'title' => $n->title, 'weight' => PhysicalProgress::decimal($n->weight_units)]),
            'tasks' => DB::table('engineering_plan_tasks')->where('plan_id', $plan->id)->where('active', true)->orderBy('id')->get()->map(fn ($t) => ['id' => (string) $t->id, 'version' => (int) $t->version, 'key' => $t->key, 'node_key' => $keys[$t->node_id], 'title' => $t->title, 'assignee_id' => (string) $t->assignee_id, 'start_date' => $t->start_date, 'due_date' => $t->due_date, 'weight' => PhysicalProgress::decimal($t->weight_units), 'predecessors' => json_decode($t->predecessors, true), 'status' => $t->status, 'reported' => PhysicalProgress::decimal($t->reported_units), 'verified' => PhysicalProgress::decimal($t->verified_units)]),
            'milestones' => DB::table('engineering_plan_milestones')->where('plan_id', $plan->id)->where('active', true)->orderBy('id')->get()->map(fn ($m) => (array) $m + [
                'node_key' => $keys[$m->node_id ?? 0] ?? null,
                'delay_days' => $m->actual_date === null ? null : (int) Carbon::parse($m->planned_date, 'UTC')->diffInDays(Carbon::parse($m->actual_date, 'UTC'), false),
            ]),
            'milestone_links_ready' => $linksReady,
            'progress' => $plan->active ? PhysicalProgress::decimal(self::progress($plan->id)) : null];
        $previous = self::latestSnapshot($plan);
        if ($kind === 'project') {
            $result += array_replace($projectFields, array_intersect_key($previous, ['project_tasks' => true, 'task_assignees' => true]));
        }
        $effortByTask = array_column($previous['tasks'] ?? [], 'effort_points', 'key');
        $result['tasks'] = $result['tasks']->map(fn ($task) => $task + ['effort_points' => $effortByTask[$task['key']] ?? null]);
        $result['weight_suggestion'] = $previous['weight_suggestion'] ?? 'manual';
        $result = self::withSchedule($result, $previous['schedule_points'] ?? []);
        if ($includeActions && WorkScope::hasOperationalAccess($actor, $kind, $subject)) {
            $editable = $plan->active && $work->approval_status === 'approved' && ! isset($work->postponed_at)
                && ! in_array($work->work_status, ['completed', 'cancelled'], true);
            $canReport = $editable && WorkScope::canAssign($actor, $kind, $subject, $actor->id);
            $canReview = $editable && ((int) $work->leader_id === (int) $actor->id || $actor->hasRole('engineering_manager'));
            $ownReports = DB::table('engineering_plan_reports as report')
                ->join('engineering_plan_tasks as task', 'task.id', '=', 'report.task_id')
                ->where('task.plan_id', $plan->id)->where('report.event', 'report')
                ->where('report.actor_id', $actor->id)->pluck('report.task_id')->flip();
            $doneKeys = $result['tasks']->where('status', 'done')->pluck('key')->all();
            $result['tasks'] = $result['tasks']->map(fn ($task) => $task + [
                'can_report' => $canReport && in_array((int) $actor->id, $previous['task_assignees'][$task['key']] ?? [(int) $task['assignee_id']], true)
                    && in_array($task['status'], ['todo', 'in_progress'], true)
                    && ! array_diff($task['predecessors'], $doneKeys),
                'can_verify' => $canReview && $task['status'] === 'awaiting_review'
                    && ! in_array((int) $actor->id, $previous['task_assignees'][$task['key']] ?? [(int) $task['assignee_id']], true) && ! isset($ownReports[$task['id']]),
            ]);
        }

        return $result;
    }

    public static function save(User $actor, string $kind, int $subject, array $input): array
    {
        $work = WorkScope::record($actor, $kind, $subject, true);
        WorkScope::lead($actor, $work);
        $plan = DB::table('engineering_work_plans')->where('kind', $kind)->where('subject_id', $subject)->lockForUpdate()->first();
        abort_unless((int) ($plan->version ?? 0) === (int) $input['version'], 409, 'Versi rencana berubah.');
        if ($kind === 'project' && $plan && ! isset($input['project_tasks'])) {
            abort_if(! empty(self::latestSnapshot($plan)['project_tasks']), 409, 'Gunakan alur tugas Project untuk memperbarui penugasan.');
        }
        $preservedAssignees = isset($input['project_tasks']) && $plan
            ? DB::table('engineering_plan_tasks')->where('plan_id', $plan->id)->where('active', true)->pluck('assignee_id', 'key')->all()
            : [];
        self::validate($actor, $kind, $subject, $input, $preservedAssignees);
        $linksReady = Schema::hasColumn('engineering_plan_milestones', 'node_id');
        foreach ($input['milestones'] as $milestone) {
            abort_if(isset($milestone['node_key']) && ! $linksReady, 503, 'Relasi milestone WBS memerlukan pembaruan skema.');
        }
        if (! $plan) {
            $planId = DB::table('engineering_work_plans')->insertGetId(['kind' => $kind, 'subject_id' => $subject, 'version' => 0, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $planId = $plan->id;
        }
        // MariaDB's case-insensitive unique keys must agree with the in-memory graph.
        foreach (['nodes', 'tasks', 'milestones'] as $type) {
            $stored = DB::table('engineering_plan_'.$type)->where('plan_id', $planId)->pluck('key')
                ->keyBy(fn ($key) => strtolower($key));
            foreach ($input[$type] as $row) {
                $existing = $stored->get(strtolower($row['key']));
                if ($existing !== null && $existing !== $row['key']) {
                    self::invalid('Gunakan ejaan kode yang sudah tersimpan: '.$existing.'.');
                }
            }
        }
        $pending = DB::table('engineering_plan_tasks')->where('plan_id', $planId)
            ->where('active', true)->where('status', 'awaiting_review')->pluck('key')->all();
        abort_if($pending && (! $input['activate'] || array_diff($pending, array_column($input['tasks'], 'key'))), 409,
            'Selesaikan verifikasi progres sebelum menghapus tugas atau menonaktifkan baseline.');

        // Records are retired rather than deleted; progress and past baselines remain traceable.
        foreach (['nodes', 'tasks', 'milestones'] as $type) {
            DB::table('engineering_plan_'.$type)->where('plan_id', $planId)->update(['active' => false]);
        }
        $nodes = [];
        foreach ($input['nodes'] as $n) {
            $values = ['parent_id' => null, 'title' => $n['title'], 'weight_units' => PhysicalProgress::units($n['weight']), 'active' => true];
            DB::table('engineering_plan_nodes')->updateOrInsert(['plan_id' => $planId, 'key' => $n['key']], $values);
            $nodes[$n['key']] = DB::table('engineering_plan_nodes')->where('plan_id', $planId)->where('key', $n['key'])->value('id');
        }
        foreach ($input['nodes'] as $n) {
            DB::table('engineering_plan_nodes')->where('id', $nodes[$n['key']])->update(['parent_id' => isset($n['parent_key']) ? $nodes[$n['parent_key']] : null]);
        }
        foreach ($input['tasks'] as $t) {
            $q = DB::table('engineering_plan_tasks')->where('plan_id', $planId)->where('key', $t['key']);
            $old = $q->first();
            if ($old && DB::table('engineering_plan_reports')->where('task_id', $old->id)->exists()) {
                abort_unless((int) $old->assignee_id === (int) $t['assignee_id'] && (int) $old->node_id === (int) $nodes[$t['node_key']], 409, 'Tugas yang memiliki laporan tidak boleh dialihkan atau dipindahkan diam-diam. Buat tugas pengganti dengan kode baru.');
            }
            $values = ['node_id' => $nodes[$t['node_key']], 'title' => $t['title'], 'assignee_id' => $t['assignee_id'], 'start_date' => $t['start_date'], 'due_date' => $t['due_date'], 'weight_units' => PhysicalProgress::units($t['weight']), 'predecessors' => json_encode($t['predecessors'] ?? []), 'active' => true, 'version' => (int) ($old->version ?? 0) + 1];
            if ($old) {
                $q->update($values);
            } else {
                DB::table('engineering_plan_tasks')->insert($values + ['plan_id' => $planId, 'key' => $t['key']]);
            }
        }
        foreach ($input['milestones'] as $m) {
            $identity = ['plan_id' => $planId, 'key' => $m['key']];
            $values = ['title' => $m['title'], 'planned_date' => $m['planned_date'], 'criteria' => $m['criteria'], 'active' => true];
            if ($linksReady) {
                if (array_key_exists('node_key', $m)) {
                    $values['node_id'] = isset($m['node_key']) ? $nodes[$m['node_key']] : null;
                } else {
                    $oldNode = DB::table('engineering_plan_milestones')->where($identity)->value('node_id');
                    abort_if($oldNode !== null && ! in_array($oldNode, $nodes), 409, 'Tentukan kembali WBS milestone yang terkait dengan WBS yang dihapus.');
                }
            }
            DB::table('engineering_plan_milestones')->updateOrInsert($identity, $values);
        }
        $version = (int) ($plan->version ?? 0) + 1;
        DB::table('engineering_work_plans')->where('id', $planId)->update(['version' => $version, 'active' => $input['activate'], 'updated_at' => now()]);
        $snapshot = self::read($actor, $kind, $subject);
        // Keeping effort in the versioned snapshot preserves earlier estimates without changing task storage.
        $effortByTask = array_column($input['tasks'], 'effort_points', 'key');
        $snapshot['tasks'] = $snapshot['tasks']->map(function (array $task) use ($effortByTask): array {
            if (array_key_exists($task['key'], $effortByTask)) {
                $points = $effortByTask[$task['key']];
                $task['effort_points'] = $points === null ? null : (int) $points;
            }

            return $task;
        });
        foreach (['project_tasks', 'task_assignees'] as $field) {
            if (isset($input[$field])) {
                $snapshot[$field] = $input[$field];
            }
        }
        unset($snapshot['can_edit_tasks']);
        $snapshot['weight_suggestion'] = $input['weight_suggestion'] ?? 'manual';
        $snapshot = self::withSchedule($snapshot, $input['schedule_points'] ?? $snapshot['schedule_points']);
        DB::table('engineering_plan_history')->insert(['plan_id' => $planId, 'version' => $version, 'actor_id' => $actor->id, 'reason' => $input['reason'], 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        Audit::record($actor->id, 'save_work_plan', $kind, $subject, ['plan_version' => $version, 'active' => $input['activate'], 'reason' => $input['reason']]);

        WorkManagement::activity($actor, $kind, $subject, 'plan_saved', $input['reason'], ['plan_id' => $planId, 'plan_version' => $version, 'recipient_ids' => array_merge(array_column($input['tasks'], 'assignee_id'), ...array_values($input['task_assignees'] ?? []))]);

        return ['id' => (string) $planId, 'version' => $version];
    }

    private static function latestSnapshot(object $plan): array
    {
        $history = DB::table('engineering_plan_history')->where('plan_id', $plan->id)->where('version', '<=', $plan->version)->orderByDesc('version')->value('snapshot');

        return $history ? json_decode($history, true, 512, JSON_THROW_ON_ERROR) : [];
    }

    private static function validate(User $actor, string $kind, int $subject, array $input, array $preservedAssignees): void
    {
        $nodes = array_column($input['nodes'], null, 'key');
        $tasks = array_column($input['tasks'], null, 'key');
        foreach (['nodes', 'tasks', 'milestones'] as $type) {
            $keys = array_map('strtolower', array_column($input[$type], 'key'));
            if (count(array_unique($keys)) !== count($keys)) {
                self::invalid('Kode WBS, tugas dan milestone harus unik dalam jenis masing-masing (huruf besar/kecil setara).');
            }
        }
        foreach ($input['milestones'] as $milestone) {
            if (isset($milestone['node_key']) && ! isset($nodes[$milestone['node_key']])) {
                self::invalid('WBS milestone harus berada dalam rencana yang sama.');
            }
        }
        if (! empty($input['schedule_points'])) {
            if (count($input['schedule_points']) < 2) {
                self::invalid('Kurva jadwal memerlukan minimal dua titik.');
            }
            ScheduleBaseline::validateCurve($input['schedule_points']);
        }
        $children = [];
        $taskGroups = [];
        foreach ($nodes as $key => $node) {
            $parent = $node['parent_key'] ?? '';
            if ($parent !== '' && ! isset($nodes[$parent])) {
                self::invalid('Induk WBS tidak ditemukan pada rencana yang sama.');
            }
            $children[$parent][] = $key;
            $seen = [];
            for ($cursor = $key; $cursor !== ''; $cursor = $nodes[$cursor]['parent_key'] ?? '') {
                if (isset($seen[$cursor])) {
                    self::invalid('WBS tidak boleh berputar.');
                } $seen[$cursor] = true;
            }
        }
        foreach ($tasks as $key => $task) {
            if (! isset($nodes[$task['node_key']]) || isset($children[$task['node_key']])) {
                self::invalid('Tugas harus pada WBS paling bawah dalam rencana yang sama.');
            }
            if ((int) ($preservedAssignees[$key] ?? 0) !== (int) $task['assignee_id']
                && ! WorkScope::canAssign($actor, $kind, $subject, (int) $task['assignee_id'])) {
                self::invalid('Assignee harus Leader atau anggota aktif yang memiliki akses pekerjaan.');
            }
            if ($task['due_date'] < $task['start_date']) {
                self::invalid('Tanggal akhir tugas mendahului tanggal mulai.');
            }
            $taskGroups[$task['node_key']][] = $key;
            $stack = $task['predecessors'] ?? [];
            $seen = [];
            while ($stack) {
                $prior = array_pop($stack);
                if ((string) $prior === (string) $key || ! isset($tasks[$prior])) {
                    self::invalid('Dependensi harus ada dalam rencana yang sama dan tidak boleh berputar.');
                }
                if (isset($seen[$prior])) {
                    continue;
                } $seen[$prior] = true;
                foreach ($tasks[$prior]['predecessors'] ?? [] as $p) {
                    $stack[] = $p;
                }
            }
        }
        if (! $input['activate']) {
            return;
        }
        if (! $nodes || ! $tasks) {
            self::invalid('Baseline memerlukan WBS dan tugas.');
        }
        foreach ($children as $parent => $keys) {
            $total = array_sum(array_map(fn ($k) => PhysicalProgress::units($nodes[$k]['weight']), $keys));
            $historicalEmpty = isset($input['project_tasks'], $nodes[$parent]) && $total === 0
                && PhysicalProgress::units($nodes[$parent]['weight']) === 0;
            if ($total !== 10000 && ! $historicalEmpty) {
                self::invalid('Bobot akar dan bobot anak lokal setiap parent harus 100%.');
            }
        }
        foreach ($nodes as $key => $n) {
            if (! isset($children[$key])) {
                $historicalEmpty = isset($input['project_tasks']) && ! isset($taskGroups[$key])
                    && PhysicalProgress::units($n['weight']) === 0;
                if (! $historicalEmpty && array_sum(array_map(fn ($k) => PhysicalProgress::units($tasks[$k]['weight']), $taskGroups[$key] ?? [])) !== 10000) {
                    self::invalid('Bobot tugas pada setiap WBS leaf harus 100%.');
                }
            }
        }
    }

    public static function progress(int $planId): ?int
    {
        return self::progressBatch([$planId])[$planId] ?? null;
    }

    /** @param list<int> $planIds @return array<int, int|null> */
    public static function progressBatch(array $planIds): array
    {
        $planIds = array_values(array_unique(array_map('intval', $planIds)));
        if ($planIds === []) {
            return [];
        }
        $nodesByPlan = DB::table('engineering_plan_nodes')->whereIn('plan_id', $planIds)->where('active', true)->get()->groupBy('plan_id');
        $tasksByPlan = DB::table('engineering_plan_tasks')->whereIn('plan_id', $planIds)->where('active', true)->get()->groupBy('plan_id');
        $result = [];
        foreach ($planIds as $planId) {
            $result[$planId] = self::calculateProgress($nodesByPlan->get($planId, collect()), $tasksByPlan->get($planId, collect()));
        }

        return $result;
    }

    private static function calculateProgress($activeNodes, $activeTasks): ?int
    {
        $nodes = $activeNodes->keyBy('id');
        if ($nodes->isEmpty()) {
            return null;
        }
        $tasks = $activeTasks->groupBy('node_id');
        $children = $nodes->groupBy(fn ($n) => $n->parent_id ?? 0);
        $rollup = function (int $parent) use (&$rollup, $children, $tasks): float {
            $total = 0;
            foreach ($children[$parent] ?? [] as $node) {
                if (isset($children[$node->id])) {
                    $value = $rollup($node->id);
                } else {
                    $value = 0;
                    foreach ($tasks[$node->id] ?? [] as $task) {
                        $value += $task->weight_units * ($task->verified_units ?? 0);
                    }
                    $value /= 10000;
                }
                $total += $node->weight_units * $value;
            }

            return $total / 10000;
        };

        return (int) round($rollup(0));
    }

    public static function report(User $actor, string $kind, int $subject, int $taskId, array $input, bool $verify): array
    {
        $work = WorkScope::record($actor, $kind, $subject, true);
        abort_unless(! $actor->hasRole('client') && $work->approval_status === 'approved', 403);
        abort_if(isset($work->postponed_at) || in_array($work->work_status, ['completed', 'cancelled'], true), 409);
        $plan = DB::table('engineering_work_plans')->where('kind', $kind)->where('subject_id', $subject)->lockForUpdate()->first();
        abort_unless($plan && $plan->active, 409, 'Aktifkan baseline rencana dahulu.');
        $task = DB::table('engineering_plan_tasks')->where('plan_id', $plan->id)->where('active', true)->where('id', $taskId)->lockForUpdate()->firstOrFail();
        WorkScope::version($task, (int) $input['version']);
        $assignees = $kind === 'project' ? (self::latestSnapshot($plan)['task_assignees'][$task->key] ?? [(int) $task->assignee_id]) : [(int) $task->assignee_id];
        if ($verify) {
            abort_unless((int) $work->leader_id === (int) $actor->id || $actor->hasRole('engineering_manager'), 403);
            abort_if(in_array((int) $actor->id, $assignees, true) || DB::table('engineering_plan_reports')->where('task_id', $taskId)->where('event', 'report')->where('actor_id', $actor->id)->exists(), 403, 'Tidak boleh memverifikasi laporan sendiri.');
            abort_unless($task->status === 'awaiting_review', 409);
            $accepted = $input['accept'];
            $units = (int) $task->reported_units;
            $changes = ['status' => $accepted && $units === 10000 ? 'done' : 'in_progress'];
            if ($accepted) {
                $changes['verified_units'] = $units;
            }
            $event = $accepted ? 'verified' : 'returned';
        } else {
            abort_unless(in_array((int) $actor->id, $assignees, true) && WorkScope::canAssign($actor, $kind, $subject, $actor->id), 403);
            abort_unless(in_array($task->status, ['todo', 'in_progress'], true), 409);
            foreach (json_decode($task->predecessors, true) as $key) {
                abort_unless(DB::table('engineering_plan_tasks')->where('plan_id', $plan->id)->where('key', $key)->where('active', true)->where('verified_units', 10000)->exists(), 409, 'Pendahulu harus selesai terverifikasi.');
            }
            $units = PhysicalProgress::units($input['progress']);
            abort_if($units < (int) $task->verified_units, 422, 'Progres tidak boleh lebih kecil dari progres terverifikasi.');
            $changes = ['reported_units' => $units, 'status' => 'awaiting_review'];
            $event = 'report';
        }
        DB::table('engineering_plan_tasks')->where('id', $taskId)->update($changes + ['version' => (int) $task->version + 1]);
        DB::table('engineering_plan_reports')->insert(['task_id' => $taskId, 'actor_id' => $actor->id, 'event' => $event, 'progress_units' => $units, 'notes' => $input['notes'], 'work_date' => $input['work_date'] ?? null, 'created_at' => now()]);
        Audit::record($actor->id, 'work_task_'.$event, $kind, $subject, ['task_id' => $taskId, 'version' => (int) $task->version + 1]);

        $recipients = $assignees;
        if (! $verify && (int) $work->leader_id === (int) $actor->id) {
            $recipients = array_merge($recipients, User::role('engineering_manager')->where('active', true)->pluck('id')->all());
        }
        WorkManagement::activity($actor, $kind, $subject, 'task_'.$event, $input['notes'], ['task_id' => $taskId, 'recipient_ids' => $recipients]);

        return ['id' => (string) $taskId, 'version' => (int) $task->version + 1];
    }

    public static function milestone(User $actor, string $kind, int $subject, string $key, array $input): array
    {
        $work = WorkScope::record($actor, $kind, $subject, true);
        WorkScope::lead($actor, $work);
        $plan = DB::table('engineering_work_plans')->where('kind', $kind)->where('subject_id', $subject)->lockForUpdate()->firstOrFail();
        abort_unless($plan->active && (int) $plan->version === (int) $input['version'], 409);
        $milestone = DB::table('engineering_plan_milestones')->where('plan_id', $plan->id)->where('key', $key)->where('active', true)->firstOrFail();
        DB::table('engineering_plan_milestones')->where('id', $milestone->id)->update(['actual_date' => $input['actual_date']]);
        DB::table('engineering_work_plans')->where('id', $plan->id)->update(['version' => (int) $plan->version + 1, 'updated_at' => now()]);
        DB::table('engineering_plan_history')->insert(['plan_id' => $plan->id, 'version' => (int) $plan->version + 1, 'actor_id' => $actor->id, 'reason' => $input['reason'], 'snapshot' => json_encode(self::read($actor, $kind, $subject), JSON_THROW_ON_ERROR), 'created_at' => now()]);
        WorkManagement::activity($actor, $kind, $subject, 'milestone_recorded', $input['reason'], ['milestone_key' => $key]);

        return ['id' => (string) $milestone->id, 'version' => (int) $plan->version + 1];
    }

    private static function withSchedule(array $snapshot, array $points): array
    {
        $date = now('Asia/Jakarta')->toDateString();
        $planned = $snapshot['active'] && $points ? ScheduleBaseline::planned($points, $date) : null;
        $verified = $snapshot['progress'] === null ? null : PhysicalProgress::units($snapshot['progress']);
        $snapshot['schedule_points'] = $points;
        $snapshot['schedule_as_of'] = $planned === null ? null : $date;
        $snapshot['planned_progress'] = PhysicalProgress::decimal($planned);
        $snapshot['schedule_variance'] = PhysicalProgress::decimal($planned !== null && $verified !== null ? $verified - $planned : null);

        return $snapshot;
    }

    private static function invalid(string $message): never
    {
        throw ValidationException::withMessages(['plan' => $message]);
    }
}
