<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProjectTaskPlan
{
    public static function canEdit(User $actor, object $work): bool
    {
        return $actor->hasRole('project_leader') && ! $actor->hasRole('client')
            && (int) $work->leader_id === (int) $actor->id
            && $work->approval_status === 'approved' && ! isset($work->postponed_at)
            && ! in_array($work->work_status, ['completed', 'cancelled'], true) && $work->status !== 'closed';
    }

    public static function save(User $actor, int $project, int $version, array $input): array
    {
        $work = WorkScope::record($actor, 'project', $project, true);
        abort_unless($actor->hasRole('project_leader'), 403);
        WorkScope::lead($actor, $work);
        abort_unless(self::canEdit($actor, $work), 409, 'Project belum siap menerima perubahan tugas.');
        $plan = HierarchicalPlan::read($actor, 'project', $project);
        abort_unless($plan['version'] === $version, 409, 'Daftar tugas sudah berubah. Muat ulang sebelum menyimpan.');

        $groups = array_column($plan['project_tasks'], null, 'key');
        $key = $input['key'] ?? 'P-'.Str::uuid();
        abort_if(isset($input['key']) && ! isset($groups[$key]), 404);
        $previous = $groups[$key] ?? null;
        $entry = self::entry($input, $key);
        $oldChildren = array_column($previous['subtasks'] ?? [], null, 'key');
        $members = DB::table('engineering_work_members')->where('kind', 'project')->where('subject_id', $project)
            ->whereNull('revoked_at')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        self::checkAssignees($entry['assignee_ids'], $members, (int) $work->leader_id, false, 'task.assignee_ids');
        foreach ($input['subtasks'] as $index => $child) {
            $childKey = $child['key'] ?? 'S-'.Str::uuid();
            abort_if(isset($child['key']) && ! isset($oldChildren[$childKey]), 404);
            $field = 'task.subtasks.'.$index;
            if ($child['start_date'] < $entry['start_date'] || $child['due_date'] > $entry['due_date']) {
                throw ValidationException::withMessages([$field.'.due_date' => 'Tanggal subtugas harus berada dalam jadwal tugas induk.']);
            }
            self::checkAssignees($child['assignee_ids'], $members, (int) $work->leader_id, true, $field.'.assignee_ids');
            $entry['subtasks'][] = self::entry($child, $childKey);
        }

        $groups[$key] = $entry;
        $nodes = collect($plan['nodes'])->keyBy('key')->all();
        $nodes[$key] = ['key' => $key, 'title' => $entry['title'], 'parent_key' => null, 'weight' => '0.00'];
        abort_if(count($nodes) > 500, 422, 'Project sudah mencapai batas paket kerja.');

        $existingTasks = collect($plan['tasks'])->keyBy('key');
        $tasks = $existingTasks->reject(fn ($task) => $task['node_key'] === $key)->all();
        $assignments = $plan['task_assignees'];
        foreach ($existingTasks->where('node_key', $key) as $oldTask) {
            unset($assignments[$oldTask['key']]);
        }
        $rows = $entry['subtasks'] ?: [$entry];
        foreach ($rows as $index => $row) {
            $assignments[$row['key']] = $row['assignee_ids'];
            $oldTask = $existingTasks->get($row['key']);
            // A change in display order of the assignees must not reassign a task.
            $primary = in_array((int) ($oldTask['assignee_id'] ?? 0), $row['assignee_ids'], true)
                ? (int) $oldTask['assignee_id'] : $row['assignee_ids'][0];
            $tasks[$row['key']] = [
                'key' => $row['key'], 'title' => $row['title'], 'node_key' => $key,
                'assignee_id' => $primary, 'start_date' => $row['start_date'], 'due_date' => $row['due_date'],
                'predecessors' => $oldTask['predecessors'] ?? [], 'weight' => self::weight($index, count($rows)),
            ];
        }
        abort_if(count($tasks) > 1000, 422, 'Project sudah mencapai batas tugas.');
        $touched = $existingTasks->where('node_key', $key);
        $reported = DB::table('engineering_plan_reports')->whereIn('task_id', $touched->pluck('id'))
            ->distinct()->pluck('task_id')->map(fn ($id) => (string) $id)->all();
        foreach ($touched as $row) {
            if (in_array($row['id'], $reported, true)) {
                $before = $plan['task_assignees'][$row['key']] ?? [(int) $row['assignee_id']];
                $after = $assignments[$row['key']] ?? [];
                abort_if(array_diff($before, $after) || array_diff($after, $before), 409,
                    'Tugas yang memiliki laporan harus mempertahankan penanggung jawab dan struktur penugasannya.');
            }
        }

        self::distribute($nodes, $tasks, $plan['active']);

        $saved = HierarchicalPlan::save($actor, 'project', $project, [
            'version' => $version, 'activate' => true, 'reason' => $previous ? 'Ubah tugas Project' : 'Tambah tugas Project',
            'nodes' => array_values($nodes), 'tasks' => array_values($tasks), 'milestones' => collect($plan['milestones'])->all(),
            'project_tasks' => array_values($groups), 'task_assignees' => $assignments,
            'weight_suggestion' => 'equal',
        ]);

        return $saved + ['task_key' => $key];
    }

    private static function distribute(array &$nodes, array &$tasks, bool $active): void
    {
        $occupied = [];
        $attached = [];
        foreach ($tasks as $task) {
            $attached[$task['node_key']][] = $task['key'];
            for ($node = $task['node_key']; $node !== null && ! isset($occupied[$node]); $node = $nodes[$node]['parent_key']) {
                $occupied[$node] = true;
            }
        }
        $groups = [];
        foreach ($nodes as $node) {
            $groups[$node['parent_key'] ?? ''][] = $node['key'];
        }
        foreach ($groups as $parent => $keys) {
            if ($active && $parent !== '') {
                continue;
            }
            $funded = array_values(array_filter($keys, fn ($key) => isset($occupied[$key])));
            foreach ($keys as $key) {
                $nodes[$key]['weight'] = '0.00';
            }
            foreach ($funded as $index => $key) {
                $nodes[$key]['weight'] = self::weight($index, count($funded));
            }
        }
        if (! $active) {
            foreach ($attached as $keys) {
                foreach ($keys as $index => $key) {
                    $tasks[$key]['weight'] = self::weight($index, count($keys));
                }
            }
        }
    }

    private static function entry(array $input, string $key): array
    {
        return [
            'key' => $key, 'title' => $input['title'], 'description' => $input['description'] ?? null,
            'assignee_ids' => array_map('intval', $input['assignee_ids']), 'start_date' => $input['start_date'],
            'due_date' => $input['due_date'], 'subtasks' => [],
        ];
    }

    private static function checkAssignees(array $ids, array $members, int $leader, bool $subtask, string $field): void
    {
        $accountIds = User::query()->whereIn('id', $ids)->where('active', true)
            ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'client'))
            ->with('roles')->get()->filter(fn (User $user) => (
                ! $subtask && (int) $user->id === $leader && $user->hasRole('project_leader')
            ) || (in_array((int) $user->id, $members, true) && $user->hasAnyRole(['project_member', 'project_leader'])))
            ->pluck('id')->all();
        if (count($ids) !== count(array_unique($ids)) || array_diff($ids, $accountIds)) {
            throw ValidationException::withMessages([$field => 'Pilih penanggung jawab aktif dari Project ini.']);
        }
    }

    private static function weight(int $index, int $count): string
    {
        return PhysicalProgress::decimal(intdiv(10000, $count) + (int) ($index < 10000 % $count));
    }
}
