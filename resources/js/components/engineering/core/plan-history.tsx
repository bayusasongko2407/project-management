import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Result } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import type { Plan } from './types';
import { formatDate, formatDateTime } from './ui';

type HistoryRow = {
    version: number;
    actor_name: string;
    reason: string;
    created_at: string;
    active: boolean;
    progress: string | null;
    planned_progress: string | null;
    schedule_variance: string | null;
    schedule_as_of: string | null;
};

export function ScheduleSummary({
    plan,
}: {
    plan: Pick<
        Plan,
        'planned_progress' | 'schedule_variance' | 'schedule_as_of'
    >;
}) {
    return (
        <dl className="grid gap-2 rounded-lg border bg-muted/20 p-3 text-sm sm:grid-cols-3">
            <div>
                <dt className="text-muted-foreground">Progres rencana</dt>
                <dd className="font-medium">
                    {plan.planned_progress == null
                        ? 'Belum tersedia'
                        : `${plan.planned_progress}%`}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Deviasi jadwal</dt>
                <dd className="font-medium">
                    {plan.schedule_variance == null
                        ? 'Belum tersedia'
                        : `${Number(plan.schedule_variance) > 0 ? '+' : ''}${plan.schedule_variance} poin persentase`}
                </dd>
            </div>
            <div>
                <dt className="text-muted-foreground">Tanggal acuan</dt>
                <dd className="font-medium">
                    {formatDate(plan.schedule_as_of)}
                </dd>
            </div>
        </dl>
    );
}

function HistoryDetail({ path, version }: { path: string; version: number }) {
    const [snapshot, setSnapshot] = useState<Plan>();
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let live = true;
        api<HistoryRow & { snapshot: Plan }>(`${path}/history/${version}`)
            .then((response) => {
                if (live) setSnapshot(response.data.snapshot);
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, version, retry]);
    if (error)
        return (
            <div className="space-y-2">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    variant="outline"
                    onClick={() => {
                        setError('');
                        setRetry((n) => n + 1);
                    }}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!snapshot) return <LoadingNotice>Memuat revisi…</LoadingNotice>;
    return (
        <div className="space-y-3 rounded-lg border p-3 text-sm">
            <h4 className="font-medium">Rencana versi {version}</h4>
            <ScheduleSummary plan={snapshot} />
            <h5 className="font-medium">WBS</h5>
            <ul className="space-y-1 break-words">
                {snapshot.nodes.map((node) => (
                    <li key={node.key}>
                        {node.key} · {node.title} · {node.weight}% ·{' '}
                        {node.parent_key ?? 'Akar'}
                    </li>
                ))}
                {!snapshot.nodes.length && <li>Belum ada WBS.</li>}
            </ul>
            <h5 className="font-medium">Tugas</h5>
            <ul className="space-y-2 break-words">
                {snapshot.tasks.map((task) => (
                    <li key={task.key}>
                        {task.key} · {task.title} · WBS {task.node_key} ·{' '}
                        {task.weight}% · Terverifikasi {task.verified ?? '0.00'}
                        %<br />
                        <span className="text-muted-foreground">
                            {formatDate(task.start_date)} –{' '}
                            {formatDate(task.due_date)}
                            {task.effort_points != null
                                ? ` · Effort ${task.effort_points} poin`
                                : null}
                        </span>
                    </li>
                ))}
                {!snapshot.tasks.length && <li>Belum ada tugas.</li>}
            </ul>
            <h5 className="font-medium">Milestone</h5>
            <ul className="space-y-2 break-words">
                {snapshot.milestones.map((milestone) => (
                    <li key={milestone.key}>
                        {milestone.key} · {milestone.title} ·{' '}
                        {milestone.node_key
                            ? `WBS ${milestone.node_key}`
                            : 'Seluruh pekerjaan'}
                        <br />
                        <span className="text-muted-foreground">
                            Rencana {formatDate(milestone.planned_date)} ·
                            Aktual {formatDate(milestone.actual_date)}
                        </span>
                        <br />
                        {milestone.criteria}
                    </li>
                ))}
                {!snapshot.milestones.length && <li>Belum ada milestone.</li>}
            </ul>
            <h5 className="font-medium">Kurva jadwal</h5>
            <ul className="space-y-1">
                {snapshot.schedule_points?.map((point) => (
                    <li key={point.date}>
                        {formatDate(point.date)} · {point.percent}%
                    </li>
                ))}
                {!snapshot.schedule_points?.length && <li>Belum tersedia.</li>}
            </ul>
        </div>
    );
}

export function PlanHistory({ path }: { path: string }) {
    const [result, setResult] = useState<Result<HistoryRow[]>>();
    const [error, setError] = useState('');
    const [page, setPage] = useState(1);
    const [retry, setRetry] = useState(0);
    const [selected, setSelected] = useState<number>();
    useEffect(() => {
        let live = true;
        api<HistoryRow[]>(`${path}/history?page=${page}`)
            .then((response) => {
                if (live) setResult(response);
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, page, retry]);
    function changePage(next: number) {
        setSelected(undefined);
        setResult(undefined);
        setError('');
        setPage(next);
    }
    if (error)
        return (
            <div className="space-y-2">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    variant="outline"
                    onClick={() => {
                        setError('');
                        setRetry((n) => n + 1);
                    }}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!result) return <LoadingNotice>Memuat histori rencana…</LoadingNotice>;
    if (!result.data.length)
        return <EmptyNotice>Belum ada histori rencana.</EmptyNotice>;
    return (
        <div className="space-y-3">
            <h3 className="font-medium">Histori rencana</h3>
            {result.data.map((row) => (
                <article
                    key={row.version}
                    className="space-y-2 rounded-lg border p-3"
                >
                    <div className="flex flex-wrap items-start justify-between gap-2">
                        <div className="min-w-0 break-words">
                            <h4 className="font-medium">
                                Versi {row.version} ·{' '}
                                {row.active ? 'Aktif' : 'Draf'}
                            </h4>
                            <p className="text-sm text-muted-foreground">
                                {row.actor_name} ·{' '}
                                {formatDateTime(row.created_at)}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            aria-expanded={selected === row.version}
                            onClick={() =>
                                setSelected((current) =>
                                    current === row.version
                                        ? undefined
                                        : row.version,
                                )
                            }
                        >
                            {selected === row.version
                                ? 'Tutup versi'
                                : `Lihat versi ${row.version}`}
                        </Button>
                    </div>
                    <p className="text-sm break-words">{row.reason}</p>
                    <p className="text-sm text-muted-foreground">
                        Progres terverifikasi{' '}
                        {row.progress == null
                            ? 'belum tersedia'
                            : `${row.progress}%`}
                    </p>
                    {selected === row.version && (
                        <HistoryDetail
                            key={row.version}
                            path={path}
                            version={row.version}
                        />
                    )}
                </article>
            ))}
            <nav
                aria-label="Halaman histori rencana"
                className="flex flex-wrap items-center gap-2"
            >
                <Button
                    variant="outline"
                    disabled={page <= 1}
                    onClick={() => changePage(page - 1)}
                >
                    Sebelumnya
                </Button>
                <span className="text-sm">
                    Halaman {page} dari {result.meta?.last_page ?? 1}
                </span>
                <Button
                    variant="outline"
                    disabled={page >= (result.meta?.last_page ?? 1)}
                    onClick={() => changePage(page + 1)}
                >
                    Berikutnya
                </Button>
            </nav>
        </div>
    );
}
