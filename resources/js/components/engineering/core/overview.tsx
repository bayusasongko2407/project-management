import { Link } from '@inertiajs/react';
import { ArrowUpRight, ClipboardList, FolderKanban } from 'lucide-react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { formatDate, states } from './ui';

type SummaryTask = {
    id: number;
    title: string;
    due_date: string;
    subject_id: number;
};
type Summary = Record<
    string,
    {
        total: number;
        approval: { approval_status: string; total: number }[];
        execution: { work_status: string; total: number }[];
        work_progress?: {
            available: boolean;
            tracked_work_items: number | null;
            without_active_plan: number | null;
            average_verified_percent: number | null;
        };
        material_procurement?: {
            available: boolean;
            recorded_spps: number | null;
            awaiting_decision: number | null;
            approved_spps: number | null;
            integration_enabled: false;
        };
        assigned_tasks?: SummaryTask[];
        review_tasks?: SummaryTask[];
    }
>;
export default function Overview() {
    const [summary, setSummary] = useState<Summary>();
    const [error, setError] = useState('');
    useEffect(() => {
        let live = true;
        api<Summary>('core/dashboard')
            .then((r) => {
                if (live) setSummary(r.data);
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, []);
    return (
        <div className="space-y-6">
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {!summary && !error && (
                <LoadingNotice>Memuat ringkasan…</LoadingNotice>
            )}
            {summary && Object.keys(summary).length === 0 && (
                <EmptyNotice className="py-8">
                    Belum ada ringkasan pekerjaan untuk akun ini.
                </EmptyNotice>
            )}
            {summary && Object.keys(summary).length > 0 && (
                <div className="grid gap-5 xl:grid-cols-2">
                    {Object.entries(summary).map(([kind, totals]) => {
                        const isOpe = kind === 'ope';
                        const Icon = isOpe ? ClipboardList : FolderKanban;
                        const label = isOpe ? 'OPE' : 'Project';
                        return (
                            <section
                                key={kind}
                                className="min-w-0 overflow-hidden rounded-xl border bg-card shadow-xs"
                            >
                                <div className="flex items-start gap-3 border-b bg-muted/30 p-5">
                                    <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground">
                                        <Icon
                                            className="size-5"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <h2 className="text-base font-semibold">
                                            {label}
                                        </h2>
                                        <p className="mt-2 text-3xl font-semibold tracking-tight tabular-nums">
                                            {totals.total}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {isOpe
                                                ? 'Total permintaan'
                                                : 'Total project'}
                                        </p>
                                    </div>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={`/work/${kind}`}
                                            aria-label={`Buka daftar ${label}`}
                                        >
                                            Buka daftar{' '}
                                            <ArrowUpRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                </div>
                                <div className="grid gap-5 p-5 sm:grid-cols-2">
                                    {[
                                        {
                                            title: 'Persetujuan',
                                            rows: totals.approval.map(
                                                (row) => ({
                                                    state: row.approval_status,
                                                    total: row.total,
                                                }),
                                            ),
                                        },
                                        {
                                            title: 'Pelaksanaan',
                                            rows: totals.execution.map(
                                                (row) => ({
                                                    state: row.work_status,
                                                    total: row.total,
                                                }),
                                            ),
                                        },
                                    ].map(({ title, rows }) => (
                                        <div key={title}>
                                            <h3 className="mb-2 text-sm font-semibold">
                                                {title}
                                            </h3>
                                            {rows.length === 0 ? (
                                                <p className="text-sm text-muted-foreground">
                                                    Belum ada data
                                                </p>
                                            ) : (
                                                <dl className="divide-y">
                                                    {rows.map(
                                                        ({ state, total }) => (
                                                            <div
                                                                key={state}
                                                                className="flex justify-between gap-3 py-1.5 text-sm"
                                                            >
                                                                <dt className="text-muted-foreground">
                                                                    {states[
                                                                        state
                                                                    ] ?? state}
                                                                </dt>
                                                                <dd className="font-medium tabular-nums">
                                                                    {total}
                                                                </dd>
                                                            </div>
                                                        ),
                                                    )}
                                                </dl>
                                            )}
                                        </div>
                                    ))}
                                </div>
                                {totals.work_progress && (
                                    <section className="border-t px-5 py-4">
                                        <h3 className="text-sm font-semibold">
                                            Progres pekerjaan terverifikasi
                                        </h3>
                                        {!totals.work_progress.available ? (
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                Data rencana belum tersedia pada
                                                skema saat ini.
                                            </p>
                                        ) : (
                                            <dl className="mt-3 grid gap-3 sm:grid-cols-3">
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        Rata-rata record dengan
                                                        baseline aktif
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {totals.work_progress
                                                            .average_verified_percent ===
                                                        null
                                                            ? 'Belum ada baseline'
                                                            : `${totals.work_progress.average_verified_percent}%`}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        Record dengan progres
                                                        terukur
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {
                                                            totals.work_progress
                                                                .tracked_work_items
                                                        }
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        Tanpa baseline rencana
                                                        aktif
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {
                                                            totals.work_progress
                                                                .without_active_plan
                                                        }
                                                    </dd>
                                                </div>
                                            </dl>
                                        )}
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            Hanya pekerjaan disetujui.
                                            Persentase berasal dari progres
                                            tugas yang telah diverifikasi dan
                                            tidak dicampur dengan pengadaan
                                            material.
                                        </p>
                                    </section>
                                )}
                                {totals.material_procurement && (
                                    <section className="border-t bg-muted/15 px-5 py-4">
                                        <h3 className="text-sm font-semibold">
                                            SPP material Project
                                        </h3>
                                        {!totals.material_procurement
                                            .available ? (
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                Data SPP belum tersedia pada
                                                skema saat ini.
                                            </p>
                                        ) : (
                                            <dl className="mt-3 grid gap-3 sm:grid-cols-3">
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        SPP aktif tercatat
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {
                                                            totals
                                                                .material_procurement
                                                                .recorded_spps
                                                        }
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        Menunggu keputusan isi
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {
                                                            totals
                                                                .material_procurement
                                                                .awaiting_decision
                                                        }
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-xs text-muted-foreground">
                                                        Disetujui Manager
                                                    </dt>
                                                    <dd className="mt-1 font-semibold tabular-nums">
                                                        {
                                                            totals
                                                                .material_procurement
                                                                .approved_spps
                                                        }
                                                    </dd>
                                                </div>
                                            </dl>
                                        )}
                                        <p className="mt-2 text-xs text-muted-foreground">
                                            Indikator SPP eksternal berdiri
                                            terpisah dari progres kerja.
                                            Integrasi PO/Receipt tetap
                                            dinonaktifkan.
                                        </p>
                                    </section>
                                )}
                                {[
                                    {
                                        title: 'Tugas saya',
                                        tasks: totals.assigned_tasks,
                                    },
                                    {
                                        title: 'Menunggu verifikasi saya',
                                        tasks: totals.review_tasks,
                                    },
                                ].map(
                                    ({ title, tasks }) =>
                                        tasks && (
                                            <section
                                                key={title}
                                                className="border-t px-5 py-4"
                                            >
                                                <h3 className="mb-2 text-sm font-semibold">
                                                    {title}
                                                </h3>
                                                {tasks.length === 0 ? (
                                                    <p className="text-sm text-muted-foreground">
                                                        Tidak ada tugas.
                                                    </p>
                                                ) : (
                                                    <ul className="divide-y">
                                                        {tasks.map((task) => (
                                                            <li
                                                                key={task.id}
                                                                className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 py-2 text-sm"
                                                            >
                                                                <Link
                                                                    className="font-medium text-primary underline-offset-4 hover:underline focus-visible:underline"
                                                                    href={`/work/${kind}/${task.subject_id}?tab=planning`}
                                                                >
                                                                    {task.title}
                                                                </Link>
                                                                {task.due_date && (
                                                                    <span className="text-xs text-muted-foreground">
                                                                        {formatDate(
                                                                            task.due_date,
                                                                        )}
                                                                    </span>
                                                                )}
                                                            </li>
                                                        ))}
                                                    </ul>
                                                )}
                                            </section>
                                        ),
                                )}
                            </section>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
