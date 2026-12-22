import { Link, router } from '@inertiajs/react';
import { ArrowUpRight, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Result } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import type { Kind, Work } from './types';
import { formatDate, Panel, priorities, projectStates, states } from './ui';
import WorkPreview from './work-preview';
import { queryPage, replaceWorkspaceQuery } from './workspace-query';

const approvalFilters = [
    'draft',
    'submitted',
    'resubmitted',
    'under_review',
    'revision_required',
    'approved',
    'rejected',
    'cancelled',
];
const workStatusFilters = [
    'planning',
    'not_started',
    'in_progress',
    'on_hold',
    'finishing',
    'completed',
    'cancelled',
];

export default function WorkList({
    kind,
    canCreate,
    url = `/work/${kind}`,
}: {
    kind: Kind;
    canCreate: boolean;
    url?: string;
}) {
    const queryParams = new URL(url, 'http://localhost').searchParams;
    const page = queryPage(queryParams);
    const query = queryParams.get('q') ?? '';
    const [searchDraft, setSearchDraft] = useState(query);
    const approvalFilter = queryParams.get('approval') ?? '';
    const workStatusFilter = queryParams.get('work_status') ?? '';
    const selected = queryParams.get('selected');
    function change(values: Record<string, string>) {
        replaceWorkspaceQuery(url, values, false);
    }
    useEffect(() => {
        if (searchDraft === query) return;
        const timer = window.setTimeout(() => {
            const next = new URL(window.location.href);
            if (searchDraft) next.searchParams.set('q', searchDraft);
            else next.searchParams.delete('q');
            next.searchParams.set('page', '1');
            next.searchParams.delete('selected');
            router.replace({
                url: next.pathname + next.search,
                preserveState: true,
                preserveScroll: true,
            });
        }, 250);
        return () => window.clearTimeout(timer);
    }, [searchDraft, query]);
    const [retry, setRetry] = useState(0);
    const [load, setLoad] = useState<
        { key: string; result: Result<Work[]> } | { key: string; error: string }
    >();
    const search = query.trim();
    const params = new URLSearchParams({
        page: String(page),
        q: search,
        [kind === 'project' ? 'project_status' : 'approval_status']:
            approvalFilter,
        work_status: workStatusFilter,
    });
    const path = `core/${kind}?${params}`;
    const key = `${path}:${retry}`;
    const current =
        load?.key === key && searchDraft === query ? load : undefined;
    const result = current && 'result' in current ? current.result : undefined;
    const error = current && 'error' in current ? current.error : undefined;
    const filtered = Boolean(search || approvalFilter || workStatusFilter);
    const lastPage =
        load && 'result' in load ? (load.result.meta?.last_page ?? 1) : 1;
    const label = kind === 'ope' ? 'OPE' : 'Project';

    useEffect(() => {
        let live = true;
        const timer = window.setTimeout(
            () => {
                api<Work[]>(path)
                    .then((result) => {
                        if (live) setLoad({ key, result });
                    })
                    .catch((cause) => {
                        if (live)
                            setLoad({
                                key,
                                error:
                                    cause instanceof Error
                                        ? cause.message
                                        : 'Daftar pekerjaan gagal dimuat.',
                            });
                    });
            },
            search ? 250 : 0,
        );
        return () => {
            live = false;
            window.clearTimeout(timer);
        };
    }, [key, path, search]);

    function resetFilters() {
        setSearchDraft('');
        change({
            q: '',
            approval: '',
            work_status: '',
            page: '1',
            selected: '',
        });
    }

    return (
        <Panel title={`Daftar ${label}`}>
            <div className="flex flex-wrap items-end gap-3 border-b pb-4">
                <label className="grid min-w-0 flex-1 basis-52 gap-1.5 text-sm font-medium">
                    {kind === 'ope' ? 'Cari permintaan OPE' : 'Cari project'}
                    <span className="relative">
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <Input
                            type="search"
                            placeholder={
                                kind === 'ope'
                                    ? 'Judul atau nomor'
                                    : 'Nama atau kode'
                            }
                            maxLength={120}
                            className="pl-9"
                            value={searchDraft}
                            onChange={(event) =>
                                setSearchDraft(event.target.value)
                            }
                        />
                    </span>
                </label>
                <label className="grid min-w-0 flex-1 basis-40 gap-1.5 text-sm font-medium sm:flex-none">
                    {kind === 'ope' ? 'Status permintaan' : 'Status Project'}
                    <select
                        className="min-h-11 rounded-md border border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0"
                        value={approvalFilter}
                        onChange={(event) => {
                            change({
                                approval: event.target.value,
                                page: '1',
                                selected: '',
                            });
                        }}
                    >
                        <option value="">Semua status</option>
                        {(kind === 'project'
                            ? Object.keys(projectStates)
                            : approvalFilters
                        ).map((status) => (
                            <option key={status} value={status}>
                                {kind === 'project'
                                    ? projectStates[
                                          status as keyof typeof projectStates
                                      ]
                                    : states[status]}
                            </option>
                        ))}
                    </select>
                </label>
                <label className="grid min-w-0 flex-1 basis-40 gap-1.5 text-sm font-medium sm:flex-none">
                    Status pelaksanaan
                    <select
                        className="min-h-11 rounded-md border border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0"
                        value={workStatusFilter}
                        onChange={(event) => {
                            change({
                                work_status: event.target.value,
                                page: '1',
                                selected: '',
                            });
                        }}
                    >
                        <option value="">Semua status</option>
                        {workStatusFilters.map((status) => (
                            <option key={status} value={status}>
                                {states[status]}
                            </option>
                        ))}
                    </select>
                </label>
                {filtered && (
                    <Button variant="ghost" onClick={resetFilters}>
                        Reset filter
                    </Button>
                )}
                {canCreate && (
                    <Button asChild className="sm:ml-auto">
                        <Link href={`/work/${kind}/create`}>
                            <Plus aria-hidden="true" />
                            {kind === 'ope' ? 'Ajukan OPE' : 'Buat Project'}
                        </Link>
                    </Button>
                )}
            </div>
            <div aria-busy={!current} className="space-y-3">
                {!current && (
                    <LoadingNotice className="justify-center py-8">
                        Memuat daftar pekerjaan…
                    </LoadingNotice>
                )}
                {error && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-4">
                        <ErrorNotice className="flex-1">{error}</ErrorNotice>
                        <Button
                            variant="outline"
                            onClick={() => setRetry((value) => value + 1)}
                        >
                            Coba lagi
                        </Button>
                    </div>
                )}
                {result && (
                    <>
                        {result.meta?.total !== undefined && (
                            <p
                                role="status"
                                className="text-sm text-muted-foreground"
                            >
                                {result.meta.total} {label}
                            </p>
                        )}
                        {kind === 'ope' && result.data.length > 0 ? (
                            <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                                <div
                                    className="min-w-0 overflow-auto rounded-md border"
                                    tabIndex={0}
                                    aria-label="Daftar OPE"
                                >
                                    <table className="w-full min-w-[430px] text-sm">
                                        <thead>
                                            <tr>
                                                <th scope="col">
                                                    OPE / Pemohon
                                                </th>
                                                <th scope="col">Status</th>
                                                <th scope="col">Kebutuhan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {result.data.map((item) => (
                                                <tr
                                                    key={item.id}
                                                    className={
                                                        String(item.id) ===
                                                        selected
                                                            ? 'bg-muted'
                                                            : ''
                                                    }
                                                >
                                                    <td className="max-w-64">
                                                        <Button
                                                            variant="link"
                                                            className="h-auto p-0 text-left break-words whitespace-normal"
                                                            aria-expanded={
                                                                String(
                                                                    item.id,
                                                                ) === selected
                                                            }
                                                            onClick={() =>
                                                                change({
                                                                    selected:
                                                                        String(
                                                                            item.id,
                                                                        ),
                                                                })
                                                            }
                                                        >
                                                            {item.title}
                                                        </Button>
                                                        <p className="text-xs text-muted-foreground">
                                                            {item.number ??
                                                                item.temporary_number}{' '}
                                                            ·{' '}
                                                            {
                                                                item.requester_name
                                                            }
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {
                                                                item
                                                                    .organization
                                                                    ?.plant_code
                                                            }{' '}
                                                            {
                                                                item
                                                                    .organization
                                                                    ?.department_name
                                                            }
                                                        </p>
                                                    </td>
                                                    <td>
                                                        <ApprovalStatus
                                                            status={
                                                                item.approval_status
                                                            }
                                                        />
                                                        <p className="mt-1 text-xs">
                                                            {states[
                                                                item.work_status
                                                            ] ??
                                                                item.work_status}
                                                        </p>
                                                        {item.target_overdue && (
                                                            <p className="text-xs text-destructive">
                                                                Target terlewati
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td>
                                                        {formatDate(
                                                            item.required_date,
                                                        )}
                                                        <p className="text-xs text-muted-foreground">
                                                            {
                                                                priorities.find(
                                                                    (p) =>
                                                                        p.value ===
                                                                        item.priority,
                                                                )?.label
                                                            }
                                                        </p>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                                {result.data.some(
                                    (item) => String(item.id) === selected,
                                ) ? (
                                    <OpeDetail key={selected} id={selected!} />
                                ) : (
                                    <EmptyNotice>
                                        Pilih OPE untuk melihat informasi dan
                                        riwayat permintaan.
                                    </EmptyNotice>
                                )}
                            </div>
                        ) : (
                            <WorkResults
                                kind={kind}
                                rows={result.data}
                                filtered={filtered}
                            />
                        )}
                    </>
                )}
            </div>
            <nav
                aria-label="Halaman daftar pekerjaan"
                hidden={page === 1 && lastPage <= 1}
            >
                <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-3">
                    <Button
                        variant="outline"
                        disabled={!result || page <= 1}
                        onClick={() => {
                            if (result && page > 1)
                                change({
                                    page: String(page - 1),
                                    selected: '',
                                });
                        }}
                    >
                        Sebelumnya
                    </Button>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        Halaman {page}
                        {result?.meta && ` dari ${result.meta.last_page}`}
                    </span>
                    <Button
                        variant="outline"
                        disabled={
                            !result || page >= (result.meta?.last_page ?? 1)
                        }
                        onClick={() => {
                            if (result && page < (result.meta?.last_page ?? 1))
                                change({
                                    page: String(page + 1),
                                    selected: '',
                                });
                        }}
                    >
                        Berikutnya
                    </Button>
                </div>
            </nav>
        </Panel>
    );
}

function OpeDetail({ id }: { id: string }) {
    const [work, setWork] = useState<Work>();
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let live = true;
        api<Work>(`core/ope/${id}`)
            .then(({ data }) => {
                if (live) {
                    setWork(data);
                    setError('');
                }
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [id, retry]);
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
                    Coba lagi detail
                </Button>
            </div>
        );
    if (!work) return <LoadingNotice>Memuat rincian OPE…</LoadingNotice>;
    return (
        <section className="min-w-0 space-y-3" aria-label="Detail OPE terpilih">
            <h3 className="text-lg font-semibold break-words">{work.title}</h3>
            <Button asChild>
                <Link href={`/work/ope/${id}`}>Buka detail OPE</Link>
            </Button>
            <WorkPreview work={work} />
        </section>
    );
}

export function WorkResults({
    kind,
    rows,
    filtered,
}: {
    kind: Kind;
    rows: Work[];
    filtered: boolean;
}) {
    if (rows.length === 0)
        return (
            <EmptyNotice className="py-8">
                {filtered
                    ? 'Tidak ada pekerjaan yang cocok dengan pencarian atau filter.'
                    : 'Belum ada pekerjaan yang dapat Anda lihat.'}
            </EmptyNotice>
        );

    const dateLabel = kind === 'ope' ? 'Tanggal kebutuhan' : 'Target selesai';
    return (
        <>
            <ul
                className={
                    kind === 'project'
                        ? 'hidden'
                        : 'divide-y overflow-hidden rounded-md border bg-card xl:hidden'
                }
                aria-label="Daftar pekerjaan"
            >
                {rows.map((work) => (
                    <li
                        key={work.id}
                        className="space-y-3 border-l-2 border-l-primary/40 p-4"
                    >
                        <WorkLink kind={kind} work={work} />
                        <p className="text-sm">
                            <span className="text-muted-foreground">
                                Pemohon
                            </span>{' '}
                            <span className="font-medium">
                                {work.requester_name || '—'}
                            </span>
                        </p>
                        <p className="text-xs wrap-anywhere text-muted-foreground">
                            {work.organization
                                ? [
                                      work.organization.plant_code,
                                      work.organization.division_code,
                                      work.organization.department_name,
                                  ].join(' / ')
                                : 'Area belum diisi'}
                        </p>
                        <dl className="grid grid-cols-2 gap-3 text-sm">
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    {kind === 'project'
                                        ? 'Status Project'
                                        : 'Persetujuan'}
                                </dt>
                                <dd className="mt-1">
                                    <ApprovalStatus
                                        status={
                                            kind === 'project'
                                                ? projectStates[
                                                      work.project_status ??
                                                          'draft'
                                                  ]
                                                : work.approval_status
                                        }
                                    />
                                </dd>
                            </div>
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    Pelaksanaan
                                </dt>
                                <dd className="mt-1">
                                    {states[work.work_status] ??
                                        work.work_status}
                                </dd>
                            </div>
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    {dateLabel}
                                </dt>
                                <dd className="mt-1 tabular-nums">
                                    {formatDate(
                                        work.required_date ?? work.target_date,
                                    )}
                                </dd>
                                <dd className="mt-1 text-xs text-muted-foreground">
                                    Dibuat{' '}
                                    {formatDate(
                                        work.request_date ?? work.created_at,
                                    )}
                                </dd>
                            </div>
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    Lokasi
                                </dt>
                                <dd className="mt-1 wrap-anywhere">
                                    {work.location || '—'}
                                </dd>
                            </div>
                        </dl>
                        {work.priority && (
                            <p className="text-xs text-muted-foreground">
                                Prioritas:{' '}
                                {priorities.find(
                                    ({ value }) => value === work.priority,
                                )?.label ?? work.priority}
                            </p>
                        )}
                    </li>
                ))}
            </ul>
            <div
                className={`overflow-x-auto rounded-lg border focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${kind === 'ope' ? 'hidden xl:block' : ''}`}
                tabIndex={0}
                role="region"
                aria-label="Daftar pekerjaan"
            >
                <table className="w-full min-w-[55rem] table-fixed text-left text-sm">
                    <caption className="sr-only">
                        Daftar pekerjaan sesuai akses akun
                    </caption>
                    <thead>
                        <tr className="bg-muted/70 text-muted-foreground">
                            {(kind === 'project'
                                ? [
                                      'Kode Project',
                                      'Tahun Budget',
                                      'Nama Project',
                                      'Project Leader',
                                      'Status',
                                      'Aksi',
                                  ]
                                : [
                                      'Pekerjaan',
                                      'Pemohon dan organisasi',
                                      dateLabel,
                                      'Persetujuan',
                                      'Pelaksanaan',
                                  ]
                            ).map((title, index) => (
                                <th
                                    key={title}
                                    scope="col"
                                    className={`border-b px-3 py-3 text-xs font-semibold ${index < 2 ? 'w-[27%]' : ''}`}
                                >
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.map((work) => (
                            <tr
                                key={work.id}
                                className="transition-colors hover:bg-muted/50"
                            >
                                {kind === 'project' ? (
                                    <>
                                        <td>
                                            {work.code ||
                                                work.temporary_number ||
                                                '—'}
                                        </td>
                                        <td>{work.budget_year ?? '—'}</td>
                                        <td>{work.name}</td>
                                        <td>{work.leader_name ?? '—'}</td>
                                        <td>
                                            <ApprovalStatus
                                                status={
                                                    projectStates[
                                                        work.project_status ??
                                                            'draft'
                                                    ]
                                                }
                                            />
                                        </td>
                                        <td>
                                            <Link
                                                className="underline"
                                                href={`/work/project/${work.id}`}
                                            >
                                                Buka Project
                                            </Link>
                                        </td>
                                    </>
                                ) : (
                                    <>
                                        {' '}
                                        <td className="px-3 py-3 align-top">
                                            <WorkLink kind={kind} work={work} />
                                            {work.location && (
                                                <p className="mt-1 text-xs wrap-anywhere text-muted-foreground">
                                                    {work.location}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-3 align-top wrap-anywhere">
                                            {work.requester_name || '—'}
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {work.organization
                                                    ? [
                                                          work.organization
                                                              .plant_code,
                                                          work.organization
                                                              .division_code,
                                                          work.organization
                                                              .department_name,
                                                      ].join(' / ')
                                                    : 'Area belum diisi'}
                                            </p>
                                        </td>
                                        <td className="px-3 py-3 align-top tabular-nums">
                                            {formatDate(
                                                work.required_date ??
                                                    work.target_date,
                                            )}
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                Dibuat{' '}
                                                {formatDate(
                                                    work.request_date ??
                                                        work.created_at,
                                                )}
                                            </p>
                                            {work.priority && (
                                                <p className="text-xs text-muted-foreground">
                                                    Prioritas{' '}
                                                    {priorities.find(
                                                        ({ value }) =>
                                                            value ===
                                                            work.priority,
                                                    )?.label ?? work.priority}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-3 align-top">
                                            <ApprovalStatus
                                                status={work.approval_status}
                                            />
                                        </td>
                                        <td className="px-3 py-3 align-top">
                                            {states[work.work_status] ??
                                                work.work_status}
                                            {work.leader_name && (
                                                <p className="mt-1 text-xs wrap-anywhere text-muted-foreground">
                                                    {work.leader_name}
                                                </p>
                                            )}
                                        </td>
                                    </>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}

function WorkLink({ kind, work }: { kind: Kind; work: Work }) {
    return (
        <Link
            href={`/work/${kind}/${work.id}`}
            className="group flex min-h-11 items-start justify-between gap-2 rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <span className="min-w-0">
                <span className="block font-semibold wrap-anywhere text-foreground underline-offset-4 group-hover:underline">
                    {work.title ?? work.name}
                </span>
                <span className="block text-xs wrap-anywhere text-muted-foreground">
                    {work.number || work.code || work.temporary_number}
                </span>
                {work.target_overdue && (
                    <span className="status-pill status-wait mt-1">
                        Target Engineering terlewati ·{' '}
                        {formatDate(work.target_date)}
                    </span>
                )}
            </span>
            <ArrowUpRight
                className="mt-0.5 size-4 shrink-0 text-muted-foreground group-hover:text-primary"
                aria-hidden="true"
            />
        </Link>
    );
}

function ApprovalStatus({ status }: { status: string }) {
    return (
        <Badge
            variant="secondary"
            className="max-w-full text-left whitespace-normal"
        >
            {states[status] ?? status}
        </Badge>
    );
}
