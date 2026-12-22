import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { FormField } from '@/components/engineering/workspace/form';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { ActionForm, Field, Panel, PanelSection, day, states } from './ui';
import { PlanHistory, ScheduleSummary } from './plan-history';
import TaskProgressActions from './task-progress-actions';
import type {
    Options,
    Plan,
    PlanMilestone,
    PlanNode,
    PlanTask,
    SchedulePoint,
    Work,
} from './types';

function nextKey(prefix: string, rows: { key: string }[]) {
    const used = new Set(rows.map((row) => row.key.toLowerCase()));
    let number = rows.length + 1;
    while (used.has(`${prefix}${number}`.toLowerCase())) number++;
    return `${prefix}${number}`;
}

type WeightSuggestion = 'equal' | 'task_count' | 'duration' | 'effort';

function suggestWeights(
    nodes: PlanNode[],
    tasks: PlanTask[],
    mode: WeightSuggestion,
) {
    const parents = new Map(nodes.map((node) => [node.key, node.parent_key]));
    const nodeFactors = new Map<string, number>();
    const taskFactors = tasks.map((task) => {
        if (mode === 'effort') return Number(task.effort_points);
        if (mode !== 'duration') return 1;
        const days =
            (Date.parse(task.due_date) - Date.parse(task.start_date)) /
                86400000 +
            1;
        return Number.isFinite(days) && days > 0 ? days : 0;
    });
    tasks.forEach((task, index) => {
        const visited = new Set<string>();
        let key: string | null | undefined = task.node_key;
        while (key && parents.has(key) && !visited.has(key)) {
            visited.add(key);
            nodeFactors.set(
                key,
                (nodeFactors.get(key) ?? 0) + taskFactors[index],
            );
            key = parents.get(key);
        }
    });
    function distribute<T>(
        rows: T[],
        group: (row: T) => string | null,
        factor: (row: T, index: number) => number,
    ) {
        const groups = new Map<
            string | null,
            { index: number; factor: number }[]
        >();
        rows.forEach((row, index) => {
            const key = group(row);
            const members = groups.get(key) ?? [];
            members.push({ index, factor: factor(row, index) });
            groups.set(key, members);
        });
        const weights = Array<number>(rows.length).fill(0);
        groups.forEach((members) => {
            const total = members.reduce(
                (sum, member) => sum + member.factor,
                0,
            );
            const shares = members.map((member) => {
                const units = total
                    ? (10000 * member.factor) / total
                    : 10000 / members.length;
                return {
                    index: member.index,
                    units: Math.floor(units),
                    remainder: units - Math.floor(units),
                };
            });
            let remaining =
                10000 - shares.reduce((sum, share) => sum + share.units, 0);
            shares.sort(
                (a, b) => b.remainder - a.remainder || a.index - b.index,
            );
            shares.forEach((share) => {
                weights[share.index] = share.units + (remaining > 0 ? 1 : 0);
                remaining--;
            });
        });
        return rows.map((row, index) => ({
            ...row,
            weight: (weights[index] / 100).toFixed(2),
        }));
    }
    return {
        nodes: distribute(
            nodes,
            (node) => node.parent_key,
            (node) => (mode === 'equal' ? 1 : (nodeFactors.get(node.key) ?? 0)),
        ),
        tasks: distribute(
            tasks,
            (task) => task.node_key,
            (_, index) => taskFactors[index],
        ),
    };
}

function PlanningGroup({
    title,
    description,
    open = false,
    children,
}: {
    title: string;
    description?: string;
    open?: boolean;
    children: ReactNode;
}) {
    return (
        <details
            open={open}
            className="min-w-0 rounded-lg border"
            onInvalidCapture={(event) => {
                event.currentTarget.open = true;
            }}
        >
            <summary className="cursor-pointer rounded-lg px-4 py-3 font-medium focus-visible:ring-2 focus-visible:ring-ring">
                {title}
            </summary>
            <div className="space-y-3 border-t p-4">
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
                {children}
            </div>
        </details>
    );
}

export default function Planning({
    work,
    options,
    me,
    refresh,
}: {
    work: Work;
    options: Options;
    me: Me;
    refresh: () => void;
}) {
    const path = `core/${work.kind}/${work.id}/plan`;
    const [plan, setPlan] = useState<Plan>();
    const [nodes, setNodes] = useState<PlanNode[]>([]);
    const [tasks, setTasks] = useState<PlanTask[]>([]);
    const [milestones, setMilestones] = useState<PlanMilestone[]>([]);
    const [schedulePoints, setSchedulePoints] = useState<SchedulePoint[]>([]);
    const [historyOpen, setHistoryOpen] = useState(false);
    const [suggestion, setSuggestion] = useState<WeightSuggestion>('equal');
    const [appliedSuggestion, setAppliedSuggestion] = useState<
        WeightSuggestion | 'manual'
    >('manual');
    const [editing, setEditing] = useState(false);
    const [selectedTask, setSelectedTask] = useState<string>();
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    useEffect(() => {
        let live = true;
        api<Plan>(path)
            .then((r) => {
                if (live) {
                    setPlan(r.data);
                    setAppliedSuggestion(r.data.weight_suggestion ?? 'manual');
                    setNodes(r.data.nodes);
                    setTasks(r.data.tasks);
                    setMilestones(r.data.milestones);
                    setSchedulePoints(r.data.schedule_points ?? []);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, revision]);
    const lead =
        work.can_operate !== false &&
        String(work.leader_id) === me.id &&
        work.approval_status === 'approved' &&
        !['completed', 'cancelled'].includes(work.work_status);
    const patchNode = (index: number, field: keyof PlanNode, value: string) =>
        setNodes((a) =>
            a.map((n, i) =>
                i === index
                    ? {
                          ...n,
                          [field]:
                              value || (field === 'parent_key' ? null : ''),
                      }
                    : n,
            ),
        );
    const patchTask = (index: number, field: keyof PlanTask, value: string) =>
        setTasks((a) =>
            a.map((n, i) =>
                i === index
                    ? {
                          ...n,
                          [field]:
                              field === 'predecessors'
                                  ? value
                                        .split(',')
                                        .map((k) => k.trim())
                                        .filter(Boolean)
                                  : value,
                      }
                    : n,
            ),
        );
    const effortReady =
        tasks.length > 0 &&
        tasks.every((task) => {
            const points = Number(task.effort_points);
            return Number.isInteger(points) && points >= 1 && points <= 10000;
        });
    const parentKeys = new Set(nodes.map((node) => node.parent_key));
    const workPackages = nodes.filter(
        (node) => node.key && !parentKeys.has(node.key),
    );
    const pendingReview = plan?.tasks.some(
        (task) => task.status === 'awaiting_review',
    );
    if (error) return <ErrorNotice>{error}</ErrorNotice>;
    if (!plan) return <LoadingNotice>Memuat rencana…</LoadingNotice>;
    const assignees = options.people.filter(
        (person) =>
            (String(work.leader_id) === person.id ||
                work.members.some(
                    (member) =>
                        member.active && String(member.id) === person.id,
                )) &&
            person.roles.some((role) =>
                [
                    'engineering_manager',
                    'project_leader',
                    'project_member',
                ].includes(role),
            ),
    );
    return (
        <Panel title="Perencanaan dan tugas">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="space-y-1">
                    <p className="font-medium">
                        {plan.active
                            ? 'Rencana aktif'
                            : plan.id
                              ? 'Rencana masih draf'
                              : 'Belum ada rencana'}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {plan.active
                            ? `Progres kerja terverifikasi ${plan.progress ?? '0.00'}%`
                            : lead
                              ? 'Susun paket kerja dan tugas, lalu aktifkan rencana agar progres dapat dilaporkan.'
                              : 'Project Leader menyiapkan dan mengaktifkan rencana.'}
                    </p>
                </div>
                {lead && (
                    <Button
                        variant={editing ? 'outline' : 'default'}
                        onClick={() => setEditing(!editing)}
                    >
                        {editing
                            ? 'Tutup editor'
                            : plan.id
                              ? 'Ubah rencana'
                              : 'Susun rencana'}
                    </Button>
                )}
            </div>
            {editing && (
                <ActionForm
                    label="Simpan seluruh rencana"
                    stickyActions
                    submit={async (v) => {
                        await api(path, 'PUT', {
                            version: plan.version,
                            nodes,
                            tasks: tasks.map((task) => ({
                                ...task,
                                effort_points: task.effort_points
                                    ? Number(task.effort_points)
                                    : null,
                            })),
                            milestones,
                            schedule_points: schedulePoints,
                            weight_suggestion: appliedSuggestion,
                            activate: v.activate === 'yes',
                            reason: v.reason,
                        });
                        setEditing(false);
                        setRevision((value) => value + 1);
                        refresh();
                    }}
                >
                    <PlanningGroup
                        title="1. Paket kerja (WBS)"
                        open
                        description="Pecah pekerjaan menjadi paket. Pilih paket induk jika paket ini berada di bawah paket lain. Bobot paket satu tingkat dalam kelompok yang sama berjumlah 100% saat rencana diaktifkan."
                    >
                        <div
                            className="overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Tabel paket kerja WBS"
                        >
                            <table className="w-full min-w-[650px] text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Kode WBS',
                                            'Nama paket kerja',
                                            'Paket induk',
                                            'Bobot (%)',
                                            'Aksi',
                                        ].map((column) => (
                                            <th key={column} scope="col">
                                                {column}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {nodes.map((n, i) => (
                                        <tr key={i}>
                                            {(
                                                [
                                                    'key',
                                                    'title',
                                                    'parent_key',
                                                    'weight',
                                                ] as const
                                            ).map((f, fi) => (
                                                <td
                                                    key={f}
                                                    className="min-w-28"
                                                >
                                                    <FormField
                                                        label={
                                                            [
                                                                'Kode WBS',
                                                                'Nama paket kerja',
                                                                'Paket induk',
                                                                'Bobot paket (%)',
                                                            ][fi] +
                                                            `, baris ${i + 1}`
                                                        }
                                                        hideLabel
                                                    >
                                                        {f === 'parent_key' ? (
                                                            <select
                                                                name={`nodes.${i}.${f}`}
                                                                value={
                                                                    n.parent_key ??
                                                                    ''
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    patchNode(
                                                                        i,
                                                                        f,
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className="min-h-11 min-w-0 rounded-md border bg-background px-2"
                                                            >
                                                                <option value="">
                                                                    Paket utama
                                                                </option>
                                                                {n.parent_key &&
                                                                    !nodes.some(
                                                                        (
                                                                            node,
                                                                        ) =>
                                                                            node.key ===
                                                                            n.parent_key,
                                                                    ) && (
                                                                        <option
                                                                            value={
                                                                                n.parent_key
                                                                            }
                                                                        >
                                                                            Pilih
                                                                            ulang
                                                                            paket
                                                                            induk
                                                                        </option>
                                                                    )}
                                                                {nodes
                                                                    .filter(
                                                                        (
                                                                            node,
                                                                            index,
                                                                        ) =>
                                                                            index !==
                                                                                i &&
                                                                            node.key,
                                                                    )
                                                                    .map(
                                                                        (
                                                                            node,
                                                                            index,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    index
                                                                                }
                                                                                value={
                                                                                    node.key
                                                                                }
                                                                            >
                                                                                {node.title ||
                                                                                    node.key}{' '}
                                                                                (
                                                                                {
                                                                                    node.key
                                                                                }
                                                                                )
                                                                            </option>
                                                                        ),
                                                                    )}
                                                            </select>
                                                        ) : (
                                                            <Input
                                                                name={`nodes.${i}.${f}`}
                                                                value={
                                                                    n[f] ?? ''
                                                                }
                                                                onChange={(e) =>
                                                                    patchNode(
                                                                        i,
                                                                        f,
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                required
                                                            />
                                                        )}
                                                    </FormField>
                                                </td>
                                            ))}
                                            <td>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setNodes((a) =>
                                                            a.filter(
                                                                (_, k) =>
                                                                    k !== i,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    Hapus baris WBS {i + 1}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setNodes((a) => [
                                    ...a,
                                    {
                                        key: nextKey('W', a),
                                        title: '',
                                        parent_key: null,
                                        weight: '0',
                                    },
                                ]);
                                requestAnimationFrame(() =>
                                    document
                                        .querySelector<HTMLElement>(
                                            '[name="nodes.' +
                                                nodes.length +
                                                '.key"]',
                                        )
                                        ?.focus(),
                                );
                            }}
                        >
                            Tambah paket kerja
                        </Button>
                    </PlanningGroup>
                    <PlanningGroup
                        title="2. Tugas dan penanggung jawab"
                        open
                        description="Pilih paket kerja yang paling rinci, tetapkan penanggung jawab dan tentukan tanggal. Bobot tugas dalam satu paket berjumlah 100% saat rencana diaktifkan."
                    >
                        <div
                            className="overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Tabel tugas OPE"
                        >
                            <table className="w-full min-w-[1300px] text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Kode tugas',
                                            'Nama tugas',
                                            'Paket kerja',
                                            'Mulai',
                                            'Selesai',
                                            'Bobot (%)',
                                            'Pendahulu',
                                            'Poin effort',
                                            'Penanggung jawab',
                                            'Aksi',
                                        ].map((column) => (
                                            <th key={column} scope="col">
                                                {column}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {tasks.map((t, i) => (
                                        <tr key={i}>
                                            {(
                                                [
                                                    'key',
                                                    'title',
                                                    'node_key',
                                                    'start_date',
                                                    'due_date',
                                                    'weight',
                                                    'predecessors',
                                                ] as const
                                            ).map((f, fi) => (
                                                <td
                                                    key={f}
                                                    className="min-w-28"
                                                >
                                                    <FormField
                                                        label={
                                                            [
                                                                'Kode tugas',
                                                                'Nama tugas',
                                                                'Paket kerja',
                                                                'Mulai',
                                                                'Selesai',
                                                                'Bobot lokal tugas %',
                                                                'Kode pendahulu (pisah koma)',
                                                            ][fi] +
                                                            `, baris ${i + 1}`
                                                        }
                                                        hideLabel
                                                    >
                                                        {f === 'node_key' ? (
                                                            <select
                                                                name={`tasks.${i}.${f}`}
                                                                required
                                                                value={
                                                                    t.node_key
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    patchTask(
                                                                        i,
                                                                        f,
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className="min-h-11 min-w-0 rounded-md border bg-background px-2"
                                                            >
                                                                <option value="">
                                                                    {workPackages.length
                                                                        ? 'Pilih paket kerja'
                                                                        : 'Tambahkan paket kerja terlebih dahulu'}
                                                                </option>
                                                                {t.node_key &&
                                                                    !workPackages.some(
                                                                        (
                                                                            node,
                                                                        ) =>
                                                                            node.key ===
                                                                            t.node_key,
                                                                    ) && (
                                                                        <option
                                                                            value={
                                                                                t.node_key
                                                                            }
                                                                        >
                                                                            {
                                                                                t.node_key
                                                                            }{' '}
                                                                            ·
                                                                            Periksa
                                                                            kembali
                                                                            paket
                                                                        </option>
                                                                    )}
                                                                {workPackages.map(
                                                                    (
                                                                        node,
                                                                        index,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                index
                                                                            }
                                                                            value={
                                                                                node.key
                                                                            }
                                                                        >
                                                                            {node.title ||
                                                                                node.key}{' '}
                                                                            (
                                                                            {
                                                                                node.key
                                                                            }
                                                                            )
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                        ) : (
                                                            <Input
                                                                name={`tasks.${i}.${f}`}
                                                                type={
                                                                    f.endsWith(
                                                                        '_date',
                                                                    )
                                                                        ? 'date'
                                                                        : 'text'
                                                                }
                                                                value={
                                                                    Array.isArray(
                                                                        t[f],
                                                                    )
                                                                        ? (
                                                                              t[
                                                                                  f
                                                                              ] as string[]
                                                                          ).join(
                                                                              ',',
                                                                          )
                                                                        : String(
                                                                              t[
                                                                                  f
                                                                              ] ??
                                                                                  '',
                                                                          )
                                                                }
                                                                onChange={(e) =>
                                                                    patchTask(
                                                                        i,
                                                                        f,
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                                required={
                                                                    f !==
                                                                    'predecessors'
                                                                }
                                                            />
                                                        )}
                                                    </FormField>
                                                </td>
                                            ))}
                                            <td className="min-w-32">
                                                <FormField
                                                    label={`Poin effort (opsional), baris ${i + 1}`}
                                                    hideLabel
                                                >
                                                    <Input
                                                        name={`tasks.${i}.effort_points`}
                                                        type="number"
                                                        min={1}
                                                        max={10000}
                                                        step={1}
                                                        value={
                                                            t.effort_points ??
                                                            ''
                                                        }
                                                        onChange={(event) =>
                                                            patchTask(
                                                                i,
                                                                'effort_points',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                </FormField>
                                            </td>
                                            <td className="min-w-32">
                                                <FormField
                                                    label={`Penanggung jawab, baris ${i + 1}`}
                                                    hideLabel
                                                >
                                                    <select
                                                        name={`tasks.${i}.assignee_id`}
                                                        required
                                                        value={t.assignee_id}
                                                        onChange={(e) =>
                                                            patchTask(
                                                                i,
                                                                'assignee_id',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="h-10 rounded-md border bg-background"
                                                    >
                                                        <option value="">
                                                            Pilih anggota/Leader
                                                        </option>
                                                        {assignees.map(
                                                            (person) => (
                                                                <option
                                                                    key={
                                                                        person.id
                                                                    }
                                                                    value={
                                                                        person.id
                                                                    }
                                                                >
                                                                    {
                                                                        person.name
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </FormField>
                                            </td>
                                            <td>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    disabled={plan.tasks.some(
                                                        (old) =>
                                                            old.key === t.key &&
                                                            old.status ===
                                                                'awaiting_review',
                                                    )}
                                                    onClick={() =>
                                                        setTasks((a) =>
                                                            a.filter(
                                                                (_, k) =>
                                                                    k !== i,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    Hapus baris tugas {i + 1}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setTasks((a) => [
                                    ...a,
                                    {
                                        key: nextKey('T', a),
                                        title: '',
                                        node_key: '',
                                        assignee_id: '',
                                        start_date: day(),
                                        due_date: day(),
                                        weight: '0',
                                        predecessors: [],
                                    },
                                ]);
                                requestAnimationFrame(() =>
                                    document
                                        .querySelector<HTMLElement>(
                                            '[name="tasks.' +
                                                tasks.length +
                                                '.key"]',
                                        )
                                        ?.focus(),
                                );
                            }}
                        >
                            Tambah tugas
                        </Button>
                    </PlanningGroup>
                    <PlanningGroup title="Pilihan lanjutan: saran bobot">
                        {' '}
                        <div className="flex flex-wrap items-end gap-2">
                            <label className="grid gap-1 text-sm">
                                Dasar usulan bobot
                                <select
                                    className="h-10 rounded-md border bg-background px-2"
                                    value={suggestion}
                                    onChange={(event) =>
                                        setSuggestion(
                                            event.target
                                                .value as WeightSuggestion,
                                        )
                                    }
                                >
                                    <option value="equal">
                                        Merata per kelompok
                                    </option>
                                    <option value="task_count">
                                        Jumlah tugas
                                    </option>
                                    <option value="duration">
                                        Durasi tugas (hari)
                                    </option>
                                    <option value="effort">
                                        Poin effort tugas
                                    </option>
                                </select>
                            </label>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    suggestion === 'effort' && !effortReady
                                }
                                onClick={() => {
                                    const result = suggestWeights(
                                        nodes,
                                        tasks,
                                        suggestion,
                                    );
                                    setNodes(result.nodes);
                                    setTasks(result.tasks);
                                    setAppliedSuggestion(suggestion);
                                }}
                            >
                                Terapkan usulan bobot
                            </Button>
                            {appliedSuggestion !== 'manual' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setAppliedSuggestion('manual')
                                    }
                                >
                                    Gunakan bobot manual
                                </Button>
                            )}
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {suggestion === 'effort' && !effortReady
                                ? 'Isi poin effort relatif pada setiap tugas untuk menerapkan usulan.'
                                : 'Bobot dapat disesuaikan manual setelah usulan diterapkan.'}
                        </p>
                    </PlanningGroup>
                    <PlanningGroup
                        title="Milestone (opsional)"
                        description="Tambahkan titik pencapaian untuk keseluruhan Project atau paket kerja tertentu."
                    >
                        {!plan.milestone_links_ready && (
                            <p className="text-sm text-muted-foreground">
                                Kaitan WBS milestone tersedia setelah pembaruan
                                skema database.
                            </p>
                        )}
                        <div
                            className="overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Tabel milestone"
                        >
                            <table className="w-full min-w-[740px] text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Kode',
                                            'Nama milestone',
                                            'Tanggal',
                                            'Kriteria',
                                            ...(plan.milestone_links_ready
                                                ? ['WBS']
                                                : []),
                                            'Aksi',
                                        ].map((column) => (
                                            <th key={column} scope="col">
                                                {column}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {milestones.map((m, i) => (
                                        <tr key={i}>
                                            {(
                                                [
                                                    'key',
                                                    'title',
                                                    'planned_date',
                                                    'criteria',
                                                ] as const
                                            ).map((f, fi) => (
                                                <td
                                                    key={f}
                                                    className="min-w-28"
                                                >
                                                    <FormField
                                                        label={
                                                            [
                                                                'Kode milestone',
                                                                'Nama milestone',
                                                                'Tanggal rencana',
                                                                'Kriteria penerimaan',
                                                            ][fi] +
                                                            `, baris ${i + 1}`
                                                        }
                                                        hideLabel
                                                    >
                                                        <Input
                                                            name={`milestones.${i}.${f}`}
                                                            type={
                                                                f ===
                                                                'planned_date'
                                                                    ? 'date'
                                                                    : 'text'
                                                            }
                                                            value={m[f]}
                                                            onChange={(e) =>
                                                                setMilestones(
                                                                    (a) =>
                                                                        a.map(
                                                                            (
                                                                                n,
                                                                                k,
                                                                            ) =>
                                                                                k ===
                                                                                i
                                                                                    ? {
                                                                                          ...n,
                                                                                          [f]: e
                                                                                              .target
                                                                                              .value,
                                                                                      }
                                                                                    : n,
                                                                        ),
                                                                )
                                                            }
                                                            required
                                                        />
                                                    </FormField>
                                                </td>
                                            ))}
                                            {plan.milestone_links_ready && (
                                                <td className="min-w-32">
                                                    <FormField
                                                        label={`WBS milestone, baris ${i + 1}`}
                                                        hideLabel
                                                    >
                                                        <select
                                                            name={`milestones.${i}.node_key`}
                                                            value={
                                                                m.node_key ?? ''
                                                            }
                                                            className="min-h-11 min-w-0 rounded-md border bg-background px-2"
                                                            onChange={(event) =>
                                                                setMilestones(
                                                                    (rows) =>
                                                                        rows.map(
                                                                            (
                                                                                row,
                                                                                index,
                                                                            ) =>
                                                                                index ===
                                                                                i
                                                                                    ? {
                                                                                          ...row,
                                                                                          node_key:
                                                                                              event
                                                                                                  .target
                                                                                                  .value ||
                                                                                              null,
                                                                                      }
                                                                                    : row,
                                                                        ),
                                                                )
                                                            }
                                                        >
                                                            <option value="">
                                                                Seluruh
                                                                pekerjaan
                                                            </option>
                                                            {m.node_key &&
                                                                !nodes.some(
                                                                    (node) =>
                                                                        node.key ===
                                                                        m.node_key,
                                                                ) && (
                                                                    <option
                                                                        value={
                                                                            m.node_key
                                                                        }
                                                                    >
                                                                        WBS{' '}
                                                                        {
                                                                            m.node_key
                                                                        }{' '}
                                                                        perlu
                                                                        dipilih
                                                                        ulang
                                                                    </option>
                                                                )}
                                                            {nodes
                                                                .filter(
                                                                    (node) =>
                                                                        node.key,
                                                                )
                                                                .map(
                                                                    (
                                                                        node,
                                                                        index,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                index
                                                                            }
                                                                            value={
                                                                                node.key
                                                                            }
                                                                        >
                                                                            {
                                                                                node.key
                                                                            }{' '}
                                                                            ·{' '}
                                                                            {
                                                                                node.title
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                        </select>
                                                    </FormField>
                                                </td>
                                            )}
                                            <td>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setMilestones((a) =>
                                                            a.filter(
                                                                (_, k) =>
                                                                    k !== i,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    Hapus milestone {i + 1}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setMilestones((a) => [
                                    ...a,
                                    {
                                        key: nextKey('M', a),
                                        node_key: null,
                                        title: '',
                                        planned_date: day(),
                                        criteria: '',
                                    },
                                ]);
                                requestAnimationFrame(() =>
                                    document
                                        .querySelector<HTMLElement>(
                                            '[name="milestones.' +
                                                milestones.length +
                                                '.key"]',
                                        )
                                        ?.focus(),
                                );
                            }}
                        >
                            Tambah milestone
                        </Button>
                    </PlanningGroup>
                    <PlanningGroup title="Kurva jadwal (opsional)">
                        <p className="text-sm text-muted-foreground">
                            Opsional. Urutkan tanggal dengan persentase
                            kumulatif dari 0% hingga 100%. Progres rencana
                            diinterpolasi per hari kalender.
                        </p>
                        <div
                            className="overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Tabel kurva jadwal"
                        >
                            <table className="w-full min-w-[450px] text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Tanggal titik',
                                            'Progres rencana %',
                                            'Aksi',
                                        ].map((column) => (
                                            <th key={column} scope="col">
                                                {column}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {schedulePoints.map((point, index) => (
                                        <tr key={index}>
                                            <td className="min-w-32">
                                                <FormField
                                                    label={`Tanggal titik, baris ${index + 1}`}
                                                    hideLabel
                                                >
                                                    <Input
                                                        name={`schedule_points.${index}.date`}
                                                        required
                                                        type="date"
                                                        value={point.date}
                                                        onChange={(event) =>
                                                            setSchedulePoints(
                                                                (rows) =>
                                                                    rows.map(
                                                                        (
                                                                            row,
                                                                            i,
                                                                        ) =>
                                                                            i ===
                                                                            index
                                                                                ? {
                                                                                      ...row,
                                                                                      date: event
                                                                                          .target
                                                                                          .value,
                                                                                  }
                                                                                : row,
                                                                    ),
                                                            )
                                                        }
                                                    />
                                                </FormField>
                                            </td>
                                            <td className="min-w-32">
                                                <FormField
                                                    label={`Progres rencana %, baris ${index + 1}`}
                                                    hideLabel
                                                >
                                                    <Input
                                                        name={`schedule_points.${index}.percent`}
                                                        required
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        value={point.percent}
                                                        onChange={(event) =>
                                                            setSchedulePoints(
                                                                (rows) =>
                                                                    rows.map(
                                                                        (
                                                                            row,
                                                                            i,
                                                                        ) =>
                                                                            i ===
                                                                            index
                                                                                ? {
                                                                                      ...row,
                                                                                      percent:
                                                                                          event
                                                                                              .target
                                                                                              .value,
                                                                                  }
                                                                                : row,
                                                                    ),
                                                            )
                                                        }
                                                    />
                                                </FormField>
                                            </td>
                                            <td>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setSchedulePoints(
                                                            (rows) =>
                                                                rows.filter(
                                                                    (_, i) =>
                                                                        i !==
                                                                        index,
                                                                ),
                                                        )
                                                    }
                                                >
                                                    Hapus titik {index + 1}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={schedulePoints.length >= 100}
                            onClick={() => {
                                setSchedulePoints((rows) => [
                                    ...rows,
                                    {
                                        date: '',
                                        percent: rows.length ? '100' : '0',
                                    },
                                ]);
                                requestAnimationFrame(() =>
                                    document
                                        .querySelector<HTMLElement>(
                                            '[name="schedule_points.' +
                                                schedulePoints.length +
                                                '.date"]',
                                        )
                                        ?.focus(),
                                );
                            }}
                        >
                            Tambah titik jadwal
                        </Button>
                    </PlanningGroup>
                    <PanelSection title="3. Simpan atau aktifkan rencana">
                        {pendingReview && (
                            <p className="text-sm text-muted-foreground">
                                Selesaikan verifikasi progres sebelum menghapus
                                tugas yang menunggu verifikasi atau
                                menonaktifkan baseline.
                            </p>
                        )}
                        <Field
                            name="activate"
                            label="Status penyimpanan"
                            value={plan.active ? 'yes' : 'no'}
                            options={[
                                ...(!pendingReview
                                    ? [{ value: 'no', label: 'Simpan draf' }]
                                    : []),
                                {
                                    value: 'yes',
                                    label: 'Aktifkan rencana untuk pelaporan',
                                },
                            ]}
                        />
                        <Field
                            name="reason"
                            label="Alasan penyimpanan/revisi"
                            multiline
                        />
                    </PanelSection>
                </ActionForm>
            )}
            {!editing && (
                <div className="space-y-4">
                    {plan.tasks.length > 0 && (
                        <h3 className="font-medium">
                            Daftar tugas dan progres
                        </h3>
                    )}
                    {plan.nodes.length > 0 && (
                        <PlanningGroup
                            title={`Paket kerja (${plan.nodes.length})`}
                        >
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[400px] text-sm">
                                    <thead>
                                        <tr>
                                            {[
                                                'Kode',
                                                'Paket kerja',
                                                'Induk',
                                                'Bobot (%)',
                                            ].map((title) => (
                                                <th key={title} scope="col">
                                                    {title}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {plan.nodes.map((n) => (
                                            <tr key={n.key}>
                                                <td>{n.key}</td>
                                                <td>{n.title}</td>
                                                <td>
                                                    {n.parent_key ?? 'Akar'}
                                                </td>
                                                <td className="text-right tabular-nums">
                                                    {n.weight}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </PlanningGroup>
                    )}
                    {plan.tasks.length > 0 && (
                        <div
                            className="overflow-x-auto rounded-md border"
                            tabIndex={0}
                            aria-label="Tugas dan progres OPE"
                        >
                            <table className="w-full min-w-[640px] text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Tugas',
                                            'Paket',
                                            'PIC',
                                            'Jadwal',
                                            'Status',
                                            'Progres (%)',
                                            'Aksi',
                                        ].map((title) => (
                                            <th scope="col" key={title}>
                                                {title}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {[...plan.tasks]
                                        .sort(
                                            (a, b) =>
                                                Number(
                                                    Boolean(
                                                        b.can_verify ||
                                                        b.can_report,
                                                    ),
                                                ) -
                                                Number(
                                                    Boolean(
                                                        a.can_verify ||
                                                        a.can_report,
                                                    ),
                                                ),
                                        )
                                        .map((t) => (
                                            <tr
                                                key={t.id}
                                                className={
                                                    t.id === selectedTask
                                                        ? 'bg-muted'
                                                        : ''
                                                }
                                            >
                                                <td>
                                                    {t.key} · {t.title}
                                                </td>
                                                <td>
                                                    {plan.nodes.find(
                                                        (n) =>
                                                            n.key ===
                                                            t.node_key,
                                                    )?.title ?? t.node_key}
                                                </td>
                                                <td>
                                                    {options.people.find(
                                                        (p) =>
                                                            String(p.id) ===
                                                            String(
                                                                t.assignee_id,
                                                            ),
                                                    )?.name ??
                                                        work.members.find(
                                                            (m) =>
                                                                String(m.id) ===
                                                                String(
                                                                    t.assignee_id,
                                                                ),
                                                        )?.name ??
                                                        t.assignee_id}
                                                </td>
                                                <td>
                                                    {t.start_date} –{' '}
                                                    {t.due_date}
                                                </td>
                                                <td>
                                                    {states[t.status ?? ''] ??
                                                        t.status}
                                                </td>
                                                <td className="text-right tabular-nums">
                                                    {t.verified ?? '0.00'}
                                                </td>
                                                <td>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        aria-expanded={
                                                            t.id ===
                                                            selectedTask
                                                        }
                                                        onClick={() =>
                                                            setSelectedTask(
                                                                t.id,
                                                            )
                                                        }
                                                    >
                                                        Rincian {t.key}
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    {plan.tasks
                        .filter((t) => t.id === selectedTask)
                        .map((t) => (
                            <article
                                className="space-y-3 rounded border p-3"
                                key={t.id}
                            >
                                <h3 className="font-medium">{t.title}</h3>
                                <TaskProgressActions
                                    kind={work.kind}
                                    subject={work.id}
                                    task={t}
                                    refresh={() => {
                                        setRevision((value) => value + 1);
                                        refresh();
                                    }}
                                />
                            </article>
                        ))}
                    {plan.active && (
                        <PlanningGroup title="Jadwal rencana dan aktual">
                            <ScheduleSummary plan={plan} />
                        </PlanningGroup>
                    )}
                    {plan.milestones.length > 0 && (
                        <h3 className="font-medium">Milestone</h3>
                    )}
                    {plan.milestones.map((m) => (
                        <div
                            key={m.key}
                            className="space-y-2 rounded border p-3"
                        >
                            <p>
                                {m.key} · {m.title} · {m.planned_date} ·{' '}
                                {m.criteria} · Selesai aktual:{' '}
                                {m.actual_date ?? 'Belum dicatat'}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {m.node_key
                                    ? `WBS ${m.node_key}`
                                    : 'Seluruh pekerjaan'}
                                {m.delay_days != null &&
                                    ` · Deviasi ${m.delay_days > 0 ? '+' : ''}${m.delay_days} hari`}
                            </p>
                            {lead && plan.active && (
                                <ActionForm
                                    label="Catat realisasi milestone"
                                    submit={async (v) => {
                                        await api(
                                            `core/${work.kind}/${work.id}/milestones/${m.key}`,
                                            'POST',
                                            { ...v, version: plan.version },
                                        );
                                        setRevision((n) => n + 1);
                                        refresh();
                                    }}
                                >
                                    <Field
                                        name="actual_date"
                                        label="Tanggal aktual terpenuhi"
                                        type="date"
                                        value={m.actual_date ?? day()}
                                    />
                                    <Field
                                        name="reason"
                                        label="Hasil kriteria penerimaan"
                                        multiline
                                    />
                                </ActionForm>
                            )}
                        </div>
                    ))}
                </div>
            )}
            {!editing && plan.id && (
                <div className="space-y-3 border-t pt-4">
                    <Button
                        variant="outline"
                        aria-expanded={historyOpen}
                        onClick={() => setHistoryOpen((open) => !open)}
                    >
                        {historyOpen
                            ? 'Tutup histori rencana'
                            : 'Lihat histori rencana'}
                    </Button>
                    {historyOpen && (
                        <PlanHistory
                            key={`${path}:${plan.version}`}
                            path={path}
                        />
                    )}
                </div>
            )}
        </Panel>
    );
}
