import { ChevronDown, ChevronRight, Plus } from 'lucide-react';
import { Fragment, useEffect, useRef, useState } from 'react';
import { api } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { PlanHistory, ScheduleSummary } from './plan-history';
import TaskProgressActions from './task-progress-actions';
import type { Options, Plan, PlanTask, ProjectAssignment, Work } from './types';
import { ActionForm, Field, Panel, day, formatDate, states } from './ui';

type Choice = { value: string; label: string };
type SubtaskForm = { id: number; saved?: ProjectAssignment };

function AssignmentFields({
    prefix,
    assignment,
    choices,
    multiple = false,
    rowLabel,
}: {
    prefix: string;
    assignment?: ProjectAssignment;
    choices: Choice[];
    multiple?: boolean;
    rowLabel: string;
}) {
    const selected = assignment?.assignee_ids.map(String) ?? [];
    const field = (name: string) => `${prefix}${name}`;
    const [checked, setChecked] = useState(selected);
    const allowed = choices.some((choice) => choice.value === selected[0]);
    return (
        <>
            <td className="p-2">
                <Field
                    name={field('title')}
                    label={`Nama ${rowLabel}`}
                    hideLabel
                    value={assignment?.title}
                />
            </td>
            <td className="p-2">
                <Field
                    name={field('description')}
                    label={`Keterangan ${rowLabel}`}
                    value={assignment?.description}
                    multiline
                    required={false}
                    hideLabel
                    inputClassName="sm:min-h-9 sm:py-1.5"
                />
            </td>
            <td className="p-2">
                {multiple ? (
                    <details className="rounded-md border p-2.5">
                        <summary
                            className="cursor-pointer text-sm font-medium"
                            aria-label={`Penanggung jawab ${rowLabel}`}
                        >
                            {checked.length
                                ? `Penanggung jawab · ${checked.length} dipilih`
                                : 'Pilih penanggung jawab'}
                        </summary>
                        <fieldset className="mt-2 grid gap-2">
                            <legend className="sr-only">
                                Penanggung jawab {rowLabel}
                            </legend>
                            {choices.map((choice) => (
                                <label
                                    key={choice.value}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        name={field('assignee_ids')}
                                        value={choice.value}
                                        checked={checked.includes(choice.value)}
                                        onChange={(event) => {
                                            const checkedNow =
                                                event.currentTarget.checked;
                                            setChecked((current) =>
                                                checkedNow
                                                    ? [...current, choice.value]
                                                    : current.filter(
                                                          (id) =>
                                                              id !==
                                                              choice.value,
                                                      ),
                                            );
                                        }}
                                    />
                                    {choice.label}
                                </label>
                            ))}
                            {checked.some(
                                (id) =>
                                    !choices.some(
                                        (choice) => choice.value === id,
                                    ),
                            ) && (
                                <p className="text-sm text-muted-foreground">
                                    Sebagian penanggung jawab sudah tidak aktif
                                    di Project ini.
                                </p>
                            )}
                        </fieldset>
                    </details>
                ) : (
                    <Field
                        name={field('assignee_ids')}
                        label={`Penanggung jawab ${rowLabel}`}
                        hideLabel
                        value={allowed ? selected[0] : ''}
                        options={choices}
                    />
                )}
            </td>
            <td className="p-2">
                <Field
                    name={field('start_date')}
                    label={`Tanggal mulai ${rowLabel}`}
                    hideLabel
                    type="date"
                    value={assignment?.start_date ?? day()}
                />
            </td>
            <td className="p-2">
                <Field
                    name={field('due_date')}
                    label={`Tanggal selesai ${rowLabel}`}
                    hideLabel
                    type="date"
                    value={assignment?.due_date ?? day()}
                />
            </td>
        </>
    );
}

function AssignmentForm({
    project,
    version,
    saved,
    choices,
    members,
    onDone,
    onCancel,
}: {
    project: string;
    version: number;
    saved?: ProjectAssignment;
    choices: Choice[];
    members: Choice[];
    onDone: () => void;
    onCancel: () => void;
}) {
    const [subtasks, setSubtasks] = useState<SubtaskForm[]>(
        saved?.subtasks.map((item, id) => ({ id, saved: item })) ?? [],
    );
    const nextId = useRef(subtasks.length);
    const editor = useRef<HTMLDivElement>(null);
    useEffect(() => {
        editor.current
            ?.querySelector<HTMLElement>('input[name="task.title"]')
            ?.focus();
    }, []);
    return (
        <ActionForm
            label="Simpan tugas"
            stickyActions
            submit={async (_values, form) => {
                const data = new FormData(form);
                const fields = (prefix: string, key?: string) => ({
                    key,
                    title: data.get(`${prefix}title`),
                    description: data.get(`${prefix}description`),
                    assignee_ids: data.getAll(`${prefix}assignee_ids`),
                    start_date: data.get(`${prefix}start_date`),
                    due_date: data.get(`${prefix}due_date`),
                });
                await api(`core/project/${project}/task-plan`, 'PUT', {
                    version,
                    task: {
                        ...fields('task.', saved?.key),
                        subtasks: subtasks.map((item, index) =>
                            fields(`task.subtasks.${index}.`, item.saved?.key),
                        ),
                    },
                });
                onDone();
            }}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-semibold">
                    {saved ? `Ubah ${saved.title}` : 'Tugas baru'}
                </h3>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onCancel}
                >
                    Batal
                </Button>
            </div>
            <div
                ref={editor}
                className="max-h-[min(55vh,36rem)] overflow-auto rounded-md border"
                role="region"
                aria-label="Isian tugas dan subtugas"
                tabIndex={0}
            >
                <table className="w-full min-w-[59rem] table-fixed text-sm">
                    <caption className="sr-only">
                        Isian tugas dan subtugas
                    </caption>
                    <colgroup>
                        <col className="w-24" />
                        <col />
                        <col />
                        <col className="w-44" />
                        <col className="w-36" />
                        <col className="w-36" />
                        <col className="w-20" />
                    </colgroup>
                    <thead className="sticky top-0 z-10 border-b bg-muted text-left">
                        <tr>
                            {[
                                'Jenis',
                                'Nama',
                                'Keterangan',
                                'Penanggung jawab',
                                'Mulai',
                                'Selesai',
                                'Aksi',
                            ].map((title) => (
                                <th
                                    key={title}
                                    scope="col"
                                    className="p-2 font-medium"
                                >
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        <tr className="border-b bg-muted/30 align-top">
                            <th
                                scope="row"
                                className="p-2 text-left font-medium"
                            >
                                Tugas
                            </th>
                            <AssignmentFields
                                prefix="task."
                                assignment={saved}
                                choices={choices}
                                rowLabel="tugas"
                            />
                            <td />
                        </tr>
                        {subtasks.map((item, index) => (
                            <tr
                                key={item.id}
                                data-subtask={item.id}
                                className="border-b align-top"
                            >
                                <th
                                    scope="row"
                                    className="py-2 pr-2 pl-4 text-left font-normal"
                                >
                                    <span aria-hidden="true">└ </span>Subtugas{' '}
                                    {index + 1}
                                </th>
                                <AssignmentFields
                                    prefix={`task.subtasks.${index}.`}
                                    assignment={item.saved}
                                    choices={members}
                                    rowLabel={`subtugas ${index + 1}`}
                                    multiple
                                />
                                <td className="p-2">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Hapus subtugas ${index + 1} dari form`}
                                        onClick={() =>
                                            setSubtasks((current) =>
                                                current.filter(
                                                    (row) => row.id !== item.id,
                                                ),
                                            )
                                        }
                                    >
                                        Hapus
                                    </Button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {members.length > 0 && (
                <Button
                    type="button"
                    variant="outline"
                    disabled={subtasks.length >= 100}
                    onClick={() => {
                        const id = nextId.current++;
                        setSubtasks((current) => [...current, { id }]);
                        requestAnimationFrame(() => {
                            editor.current
                                ?.querySelector<HTMLElement>(
                                    `[data-subtask="${id}"] input`,
                                )
                                ?.focus();
                        });
                    }}
                >
                    Tambah subtugas
                </Button>
            )}
        </ActionForm>
    );
}

export default function ProjectPlanning({
    work,
    options,
    refresh,
}: {
    work: Work;
    options: Options;
    refresh: () => void;
}) {
    const path = `core/project/${work.id}/plan`;
    const [state, setState] = useState<{ plan?: Plan; error?: string }>();
    const [revision, setRevision] = useState(0);
    const [editing, setEditing] = useState<string>();
    const [selectedTask, setSelectedTask] = useState<string>();
    const [wbsClosed, setWbsClosed] = useState<Record<string, boolean>>({});
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});
    const editTrigger = useRef<HTMLButtonElement>(null);
    const addTask = useRef<HTMLButtonElement>(null);
    const progressPanel = useRef<HTMLElement>(null);
    useEffect(() => {
        if (selectedTask) progressPanel.current?.focus();
    }, [selectedTask]);
    const [historyOpen, setHistoryOpen] = useState(false);
    useEffect(() => {
        let live = true;
        api<Plan>(path)
            .then(({ data }) => {
                if (live) setState({ plan: data });
            })
            .catch((error: Error) => {
                if (live) setState({ error: error.message });
            });
        return () => {
            live = false;
        };
    }, [path, revision]);
    const reload = () => {
        setRevision((value) => value + 1);
        refresh();
    };
    if (state?.error) return <ErrorNotice>{state.error}</ErrorNotice>;
    if (!state?.plan)
        return <LoadingNotice>Memuat tugas Project…</LoadingNotice>;

    const plan = state.plan;
    const groups = plan.project_tasks ?? [];
    const byTask = new Map(plan.tasks.map((task) => [task.key, task]));
    const byNode = new Map(plan.nodes.map((node) => [node.key, node]));
    const groupKeys = new Set(groups.map((task) => task.key));
    const legacy = plan.tasks.filter((task) => !groupKeys.has(task.node_key));
    const names = new Map(
        work.members.map((member) => [String(member.id), member.name]),
    );
    for (const person of options.people) names.set(person.id, person.name);
    if (work.leader_id && work.leader_name)
        names.set(String(work.leader_id), work.leader_name);
    const nameList = (ids: (number | string)[]) =>
        ids.map((id) => names.get(String(id)) ?? `Akun ${id}`).join(', ');
    const members = options.people
        .filter(
            (person) =>
                person.roles.some(
                    (role) =>
                        role === 'project_member' || role === 'project_leader',
                ) &&
                work.members.some(
                    (member) =>
                        member.active && String(member.id) === person.id,
                ),
        )
        .map((person) => ({ value: person.id, label: person.name }));
    const choices =
        work.leader_id && work.leader_name
            ? [
                  { value: String(work.leader_id), label: work.leader_name },
                  ...members.filter(
                      (member) => member.value !== String(work.leader_id),
                  ),
              ]
            : members;
    function closeEditor() {
        setEditing(undefined);
        requestAnimationFrame(() => {
            const trigger = editTrigger.current;
            (trigger?.isConnected ? trigger : addTask.current)?.focus();
        });
    }
    const saveDone = () => {
        closeEditor();
        reload();
    };
    const progress = (row?: PlanTask) =>
        row && (
            <>
                <p className="text-sm text-muted-foreground">
                    {states[row.status ?? ''] ?? row.status} · Terverifikasi{' '}
                    {row.verified ?? '0.00'}%
                </p>
                <TaskProgressActions
                    kind="project"
                    subject={work.id}
                    task={row}
                    refresh={reload}
                />
            </>
        );
    const selected = selectedTask ? byTask.get(selectedTask) : undefined;
    const assignmentCells = (row: ProjectAssignment, task?: PlanTask) => (
        <>
            <td className="p-2 align-top wrap-anywhere">
                {nameList(row.assignee_ids)}
            </td>
            <td className="p-2 align-top text-xs tabular-nums">
                <span className="block whitespace-nowrap">
                    Mulai {formatDate(row.start_date)}
                </span>
                <span className="block whitespace-nowrap text-muted-foreground">
                    Target {formatDate(row.due_date)}
                </span>
            </td>
            <td className="p-2 align-top">
                {task ? (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        aria-label={`Progres ${row.title}`}
                        aria-expanded={selectedTask === task.key}
                        onClick={() =>
                            setSelectedTask(
                                selectedTask === task.key
                                    ? undefined
                                    : task.key,
                            )
                        }
                    >
                        {task.verified ?? '0.00'}%
                    </Button>
                ) : (
                    '—'
                )}
            </td>
        </>
    );
    const currentTask = groups.find((task) => task.key === editing);
    return (
        <>
            <Panel title="Tugas Project">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                        <span>{groups.length + legacy.length} tugas</span>
                        {groups.some((task) => task.subtasks.length > 0) && (
                            <span>
                                {groups.reduce(
                                    (total, task) =>
                                        total + task.subtasks.length,
                                    0,
                                )}{' '}
                                subtugas
                            </span>
                        )}
                        <span>
                            {plan.progress === null
                                ? 'Progres belum tersedia'
                                : `Progres terverifikasi ${plan.progress}%`}
                        </span>
                    </p>
                    {plan.can_edit_tasks && (
                        <Button
                            ref={addTask}
                            type="button"
                            disabled={!!editing}
                            onClick={(event) => {
                                editTrigger.current = event.currentTarget;
                                setEditing('new');
                            }}
                        >
                            <Plus aria-hidden="true" /> Tambah tugas
                        </Button>
                    )}
                </div>
                {editing &&
                    (editing === 'new' || currentTask) &&
                    plan.can_edit_tasks && (
                        <AssignmentForm
                            key={editing}
                            project={work.id}
                            version={plan.version}
                            saved={currentTask}
                            choices={choices}
                            members={members}
                            onDone={saveDone}
                            onCancel={closeEditor}
                        />
                    )}
                {!groups.length && !legacy.length && !editing && (
                    <EmptyNotice>
                        {work.approval_status === 'approved'
                            ? 'Belum ada tugas Project.'
                            : 'Tugas dapat dibuat setelah Project disetujui.'}
                    </EmptyNotice>
                )}
                {groups.length > 0 && (
                    <div
                        className="max-h-[min(55vh,36rem)] overflow-auto rounded-md border"
                        role="region"
                        aria-label="Daftar tugas Project"
                        tabIndex={0}
                    >
                        <table className="w-full min-w-[38rem] text-sm">
                            <caption className="sr-only">
                                Tugas dan subtugas Project
                            </caption>
                            <thead className="sticky top-0 z-10 border-b bg-muted text-left">
                                <tr>
                                    {[
                                        'Tugas',
                                        'Penanggung jawab',
                                        'Jadwal',
                                        'Progres',
                                        'Aksi',
                                    ].map((title) => (
                                        <th
                                            key={title}
                                            scope="col"
                                            className="p-2 font-medium"
                                        >
                                            {title}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {groups.map((task) => (
                                    <Fragment key={task.key}>
                                        <tr className="border-b bg-muted/30">
                                            <th
                                                scope="row"
                                                className="p-2 text-left align-top font-medium wrap-anywhere"
                                            >
                                                <div>{task.title}</div>
                                                {task.description && (
                                                    <div className="mt-1 text-xs font-normal whitespace-pre-wrap text-muted-foreground">
                                                        {task.description}
                                                    </div>
                                                )}
                                                {task.subtasks.length > 0 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        className="mt-1"
                                                        aria-label={`${collapsed[task.key] ? 'Tampilkan' : 'Sembunyikan'} subtugas ${task.title}`}
                                                        aria-expanded={
                                                            !collapsed[task.key]
                                                        }
                                                        onClick={() =>
                                                            setCollapsed(
                                                                (current) => ({
                                                                    ...current,
                                                                    [task.key]:
                                                                        !current[
                                                                            task
                                                                                .key
                                                                        ],
                                                                }),
                                                            )
                                                        }
                                                    >
                                                        {collapsed[task.key] ? (
                                                            <ChevronRight aria-hidden="true" />
                                                        ) : (
                                                            <ChevronDown aria-hidden="true" />
                                                        )}
                                                        {task.subtasks.length}{' '}
                                                        subtugas
                                                    </Button>
                                                )}
                                            </th>
                                            {assignmentCells(
                                                task,
                                                task.subtasks.length === 0
                                                    ? byTask.get(task.key)
                                                    : undefined,
                                            )}
                                            <td className="p-2 align-top">
                                                {plan.can_edit_tasks && (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        aria-label={`Ubah tugas ${task.title}`}
                                                        disabled={!!editing}
                                                        onClick={(event) => {
                                                            editTrigger.current =
                                                                event.currentTarget;
                                                            setEditing(
                                                                task.key,
                                                            );
                                                        }}
                                                    >
                                                        Ubah tugas
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                        {!collapsed[task.key] &&
                                            task.subtasks.map((child) => (
                                                <tr
                                                    key={child.key}
                                                    className="border-b"
                                                >
                                                    <th
                                                        scope="row"
                                                        className="py-2 pr-2 pl-5 text-left align-top font-normal wrap-anywhere"
                                                    >
                                                        <div className="border-l-2 border-primary/40 pl-3">
                                                            <span aria-hidden="true">
                                                                └{' '}
                                                            </span>
                                                            {child.title}
                                                        </div>
                                                        {child.description && (
                                                            <div className="mt-1 text-xs whitespace-pre-wrap text-muted-foreground">
                                                                {
                                                                    child.description
                                                                }
                                                            </div>
                                                        )}
                                                    </th>
                                                    {assignmentCells(
                                                        child,
                                                        byTask.get(child.key),
                                                    )}
                                                    <td />
                                                </tr>
                                            ))}
                                    </Fragment>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {selected && (
                    <section
                        className="space-y-2 rounded-md border p-3"
                        aria-label={`Progres ${selected.title}`}
                        ref={progressPanel}
                        tabIndex={-1}
                    >
                        <h3 className="font-medium">{selected.title}</h3>
                        {progress(selected)}
                    </section>
                )}
                {legacy.length > 0 && (
                    <div className="space-y-2">
                        <h3 className="font-medium">
                            Tugas dari rencana sebelumnya
                        </h3>
                        {legacy.map((row) => (
                            <article
                                key={row.key}
                                className="space-y-2 rounded-md border p-3"
                            >
                                <h4 className="font-medium">{row.title}</h4>
                                <p className="text-sm text-muted-foreground">
                                    {nameList([row.assignee_id])} ·{' '}
                                    {formatDate(row.start_date)} –{' '}
                                    {formatDate(row.due_date)}
                                </p>
                                {progress(row)}
                            </article>
                        ))}
                    </div>
                )}
            </Panel>
            {plan.nodes.length > 0 && (
                <Panel title="Paket kerja (WBS)">
                    <div
                        className="overflow-x-auto rounded-md border"
                        role="region"
                        aria-label="Tabel bobot WBS"
                        tabIndex={0}
                    >
                        <table className="w-full min-w-[32rem] text-sm">
                            <caption className="sr-only">
                                Bobot otomatis. Bobot subtugas dihitung dalam
                                tugas induknya.
                            </caption>
                            <thead className="border-b bg-muted text-left">
                                <tr>
                                    <th scope="col" className="p-2 font-medium">
                                        Tugas
                                    </th>
                                    <th scope="col" className="p-2 font-medium">
                                        Penanggung jawab
                                    </th>
                                    <th
                                        scope="col"
                                        className="p-2 text-right font-medium"
                                    >
                                        Bobot (%)
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {groups.map((task) => (
                                    <Fragment key={task.key}>
                                        <tr className="border-b bg-muted/30">
                                            <th
                                                scope="row"
                                                className="p-2 text-left font-medium"
                                            >
                                                {task.subtasks.length ? (
                                                    <button
                                                        type="button"
                                                        aria-expanded={
                                                            !wbsClosed[task.key]
                                                        }
                                                        onClick={() =>
                                                            setWbsClosed(
                                                                (current) => ({
                                                                    ...current,
                                                                    [task.key]:
                                                                        !current[
                                                                            task
                                                                                .key
                                                                        ],
                                                                }),
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-2 rounded px-1 py-1 text-left focus-visible:ring-2"
                                                    >
                                                        {wbsClosed[task.key] ? (
                                                            <ChevronRight
                                                                size={16}
                                                                aria-hidden="true"
                                                            />
                                                        ) : (
                                                            <ChevronDown
                                                                size={16}
                                                                aria-hidden="true"
                                                            />
                                                        )}
                                                        {task.title}
                                                    </button>
                                                ) : (
                                                    task.title
                                                )}
                                            </th>
                                            <td className="p-2">
                                                {nameList(task.assignee_ids)}
                                            </td>
                                            <td className="p-2 text-right font-medium tabular-nums">
                                                {byNode.get(task.key)?.weight}%
                                            </td>
                                        </tr>
                                        {!wbsClosed[task.key] &&
                                            task.subtasks.map((child) => (
                                                <tr
                                                    key={child.key}
                                                    className="border-b"
                                                >
                                                    <th
                                                        scope="row"
                                                        className="py-2 pr-2 pl-5 text-left font-normal"
                                                    >
                                                        <span className="ml-2 border-l-2 border-primary/40 pl-3">
                                                            <span aria-hidden="true">
                                                                └{' '}
                                                            </span>
                                                            {child.title}
                                                        </span>
                                                    </th>
                                                    <td className="p-2">
                                                        {nameList(
                                                            child.assignee_ids,
                                                        )}
                                                    </td>
                                                    <td className="p-2 text-right tabular-nums">
                                                        {
                                                            byTask.get(
                                                                child.key,
                                                            )?.weight
                                                        }
                                                        %{' '}
                                                        <span className="text-xs text-muted-foreground">
                                                            lokal
                                                        </span>
                                                        <div className="text-xs text-muted-foreground">
                                                            {(
                                                                (Number(
                                                                    byNode.get(
                                                                        task.key,
                                                                    )?.weight,
                                                                ) *
                                                                    Number(
                                                                        byTask.get(
                                                                            child.key,
                                                                        )
                                                                            ?.weight,
                                                                    )) /
                                                                100
                                                            ).toLocaleString(
                                                                'id-ID',
                                                                {
                                                                    maximumFractionDigits: 2,
                                                                },
                                                            )}
                                                            % Project
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                    </Fragment>
                                ))}
                                {plan.nodes
                                    .filter((node) => !groupKeys.has(node.key))
                                    .map((node) => (
                                        <tr key={node.key} className="border-b">
                                            <th
                                                scope="row"
                                                className="p-2 text-left font-normal"
                                            >
                                                {node.title}
                                                {node.parent_key
                                                    ? ` · ${byNode.get(node.parent_key)?.title ?? node.parent_key}`
                                                    : ''}
                                            </th>
                                            <td className="p-2">—</td>
                                            <td className="p-2 text-right tabular-nums">
                                                {node.weight}%
                                            </td>
                                        </tr>
                                    ))}
                            </tbody>
                        </table>
                    </div>
                </Panel>
            )}
            {plan.id && (
                <Panel title="Histori dan jadwal">
                    {Boolean(plan.schedule_points?.length) && (
                        <ScheduleSummary plan={plan} />
                    )}
                    {plan.milestones.map((milestone) => (
                        <div
                            key={milestone.key}
                            className="space-y-2 border-b pb-3"
                        >
                            <p>
                                {milestone.title} ·{' '}
                                {formatDate(milestone.planned_date)}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {milestone.criteria} · Selesai aktual{' '}
                                {formatDate(milestone.actual_date)}
                            </p>
                            {plan.can_edit_tasks && plan.active && (
                                <ActionForm
                                    label="Catat realisasi milestone"
                                    submit={async (values) => {
                                        await api(
                                            `core/project/${work.id}/milestones/${milestone.key}`,
                                            'POST',
                                            {
                                                ...values,
                                                version: plan.version,
                                            },
                                        );
                                        reload();
                                    }}
                                >
                                    <Field
                                        name="actual_date"
                                        label="Tanggal aktual terpenuhi"
                                        type="date"
                                        value={milestone.actual_date ?? day()}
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
                        <PlanHistory key={plan.version} path={path} />
                    )}
                </Panel>
            )}
        </>
    );
}
