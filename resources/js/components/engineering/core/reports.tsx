import { useCurrencyFormat } from './currency-format';
import { Link } from '@inertiajs/react';
import { useWorkspaceQuery } from './workspace-query';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me, Result } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    ErrorNotice,
    EmptyNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import { Panel, PanelSection, formatDate, states } from './ui';

type ReportCatalog = { key: string; name: string; formats: string[] }[];
type Integration = { enabled: boolean; state: string; data_complete: boolean };
type FinancialValues = {
    budget_idr: string;
    recorded_spp_known_idr: string;
    recorded_spp_unknown_items: number;
    actual_idr: string | null;
    available_idr: string | null;
    pending_known_idr: string | null;
    forecast_idr: string | null;
    integration: Integration;
};
type FinancialSummary = FinancialValues & {
    fiscal_year: number;
    scope: 'company' | 'assigned_projects';
    projects: number;
    cap_idr: string | null;
    cap_allocated_idr: string | null;
    unallocated_cap_idr: string | null;
};
type FinancialProject = FinancialValues & {
    project_id: string;
    code: string;
    name: string;
    status: string;
};
type AgingRow = {
    id: string;
    number: string;
    project_id: string;
    project_name: string;
    received_date: string;
    age_days: number;
    spp_status: string;
    outstanding_item_count: number | null;
    integration: Integration;
};
type PageResult<T> = Result<T[]> & {
    meta: {
        current_page: number;
        last_page: number;
        total: number;
        as_of?: string;
    };
};
type Load<T> = { key: string; data?: T; error?: string };

function formValue(form: FormData, name: string) {
    const value = form.get(name);
    return typeof value === 'string' ? value : '';
}
function queryString(
    values: Record<string, string | number | null | undefined>,
) {
    const params = new URLSearchParams();
    Object.entries(values).forEach(([key, value]) => {
        if (value != null && value !== '') params.set(key, String(value));
    });
    return params.toString();
}
function Metric({
    label,
    value,
    detail,
}: {
    label: string;
    value: string;
    detail?: string;
}) {
    return (
        <div className="min-w-0 border-l-2 border-primary/50 pl-3">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-1 text-lg font-semibold break-words tabular-nums">
                {value}
            </dd>
            {detail && (
                <p className="mt-1 text-xs text-muted-foreground">{detail}</p>
            )}
        </div>
    );
}
function Paging({
    meta,
    onPage,
}: {
    meta: PageResult<unknown>['meta'];
    onPage: (page: number) => void;
}) {
    if (meta.last_page <= 1) return null;
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-muted-foreground">
                Halaman {meta.current_page} dari {meta.last_page} · {meta.total}{' '}
                record
            </p>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    disabled={meta.current_page <= 1}
                    onClick={() => onPage(meta.current_page - 1)}
                >
                    Sebelumnya
                </Button>
                <Button
                    variant="outline"
                    disabled={meta.current_page >= meta.last_page}
                    onClick={() => onPage(meta.current_page + 1)}
                >
                    Berikutnya
                </Button>
            </div>
        </div>
    );
}

export default function Reports({ me }: { me: Me }) {
    const money = useCurrencyFormat();
    const idr = (value: string | null | undefined) =>
        money(value, 'IDR', 'Belum dapat dihitung');
    const { params, change: updateUrl } = useWorkspaceQuery();
    const year = params.get('year') || String(new Date().getFullYear());
    const financialPage = params.get('financial_page') || '1';
    const agingPage = params.get('aging_page') || '1';
    const finance =
        !!me.business_monitor ||
        (!me.roles.includes('client') &&
            me.roles.some((role) =>
                [
                    'engineering_manager',
                    'engineering_analyst',
                    'project_leader',
                ].includes(role),
            ) &&
            [
                'reports.view',
                'costs.view',
                'budget.view',
                'projects.view',
            ].every((permission) => me.permissions.includes(permission)));
    const financialFilters = queryString({
        year,
        q: params.get('q'),
        overbudget_only: params.get('overbudget_only'),
        page: financialPage,
    });
    const exportFilters = queryString({
        year,
        q: params.get('q'),
        overbudget_only: params.get('overbudget_only'),
    });
    const agingFilters = queryString({
        project_id: params.get('project_id'),
        received_from: params.get('received_from'),
        received_through: params.get('received_through'),
        follow_up: params.get('follow_up'),
        page: agingPage,
    });
    const agingExport = queryString({
        project_id: params.get('project_id'),
        received_from: params.get('received_from'),
        received_through: params.get('received_through'),
        follow_up: params.get('follow_up'),
    });
    const [catalog, setCatalog] = useState<Load<ReportCatalog>>();
    const [financialLoad, setFinancialLoad] = useState<
        Load<{
            summary: FinancialSummary;
            projects: PageResult<FinancialProject>;
        }>
    >();
    const [agingLoad, setAgingLoad] = useState<Load<PageResult<AgingRow>>>();
    const financial =
        financialLoad?.key === financialFilters ? financialLoad : undefined;
    const aging = agingLoad?.key === agingFilters ? agingLoad : undefined;
    const hasAging =
        catalog?.data?.some((report) => report.key === 'procurement_aging') ??
        false;
    const section =
        params.get('report') === 'aging' && hasAging
            ? 'aging'
            : finance
              ? 'financial'
              : 'aging';
    const selectedProject = params.get('financial_record');
    const selectedSpp = params.get('aging_record');
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        let live = true;
        api<ReportCatalog>('reports')
            .then((r) => {
                if (live) setCatalog({ key: 'catalog', data: r.data });
            })
            .catch((e) => {
                if (live) setCatalog({ key: 'catalog', error: e.message });
            });
        return () => {
            live = false;
        };
    }, [retry]);
    useEffect(() => {
        if (!finance) return;
        let live = true;
        Promise.all([
            api<FinancialSummary>(
                `dashboard/financial?${queryString({ year })}`,
            ),
            api<FinancialProject[]>(
                `dashboard/financial/projects?${financialFilters}`,
            ),
        ])
            .then(([s, p]) => {
                if (live)
                    setFinancialLoad({
                        key: financialFilters,
                        data: {
                            summary: s.data,
                            projects: p as PageResult<FinancialProject>,
                        },
                    });
            })
            .catch((e) => {
                if (live)
                    setFinancialLoad({
                        key: financialFilters,
                        error: e.message,
                    });
            });
        return () => {
            live = false;
        };
    }, [finance, financialFilters, year, retry]);
    useEffect(() => {
        if (!hasAging) return;
        let live = true;
        api<AgingRow[]>(`reports/procurement-aging?${agingFilters}`)
            .then((r) => {
                if (live)
                    setAgingLoad({
                        key: agingFilters,
                        data: r as PageResult<AgingRow>,
                    });
            })
            .catch((e) => {
                if (live) setAgingLoad({ key: agingFilters, error: e.message });
            });
        return () => {
            live = false;
        };
    }, [hasAging, agingFilters, retry]);
    const summary = financial?.data?.summary;
    const projects = financial?.data?.projects;

    return (
        <div className="space-y-6">
            <Panel
                title="Laporan posisi terkini"
                description="Budget resmi, estimasi SPP dan biaya PO mandiri dalam cakupan akses akun."
            >
                {catalog?.error && (
                    <>
                        <ErrorNotice>{catalog.error}</ErrorNotice>
                        <Button
                            variant="outline"
                            onClick={() => setRetry((n) => n + 1)}
                        >
                            Coba lagi
                        </Button>
                    </>
                )}
                {!catalog && (
                    <LoadingNotice>Memuat laporan yang tersedia…</LoadingNotice>
                )}
                {catalog?.data && (
                    <nav
                        aria-label="Jenis laporan"
                        className="flex flex-wrap gap-2"
                    >
                        {finance && (
                            <Button
                                variant={
                                    section === 'financial'
                                        ? 'default'
                                        : 'outline'
                                }
                                aria-pressed={section === 'financial'}
                                onClick={() =>
                                    updateUrl({ report: 'financial' })
                                }
                            >
                                Budget dan biaya Project
                            </Button>
                        )}
                        {hasAging && (
                            <Button
                                variant={
                                    section === 'aging' ? 'default' : 'outline'
                                }
                                aria-pressed={section === 'aging'}
                                onClick={() => updateUrl({ report: 'aging' })}
                            >
                                Umur SPP
                            </Button>
                        )}
                        {!finance && !hasAging && (
                            <EmptyNotice>
                                Belum ada laporan yang tersedia untuk akun ini.
                            </EmptyNotice>
                        )}
                    </nav>
                )}
            </Panel>
            {finance && section === 'financial' && (
                <Panel
                    title="Dashboard biaya Project"
                    description="Posisi menurut tahun pendanaan. Manager melihat seluruh Project Engineering, Analyst menurut cakupan akses, Leader menurut penugasan sebagai PIC."
                >
                    <form
                        key={exportFilters}
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const form = new FormData(event.currentTarget);
                            updateUrl({
                                year: formValue(form, 'year'),
                                q: formValue(form, 'q').trim(),
                                overbudget_only: null,
                                financial_page: 1,
                                financial_record: null,
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm font-medium">
                            Tahun pendanaan
                            <Input
                                name="year"
                                type="number"
                                min="2000"
                                max="2199"
                                required
                                defaultValue={year}
                                className="w-36"
                            />
                        </label>
                        <label className="grid min-w-52 flex-1 gap-1 text-sm font-medium">
                            Cari kode/nama Project
                            <Input
                                name="q"
                                defaultValue={params.get('q') ?? ''}
                                maxLength={100}
                            />
                        </label>
                        <Button type="submit" variant="outline">
                            Terapkan filter
                        </Button>
                        {projects ? (
                            <Button asChild variant="outline">
                                <a
                                    href={`/api/v1/dashboard/financial/projects/export?${exportFilters}`}
                                >
                                    Ekspor CSV
                                </a>
                            </Button>
                        ) : (
                            <Button disabled variant="outline">
                                Ekspor CSV
                            </Button>
                        )}
                    </form>
                    <p className="rounded-md border bg-muted/40 p-3 text-sm text-muted-foreground">
                        Actual Cost mencakup PO mandiri yang sudah disetujui.
                        Integrasi eksternal masih nonaktif. Saldo tersedia,
                        exposure, forecast dan filter overbudget menunggu data
                        lengkap. Estimasi SPP memakai harga versi RAB terkait.
                    </p>
                    {financial?.error && (
                        <div className="space-y-2">
                            <ErrorNotice>{financial.error}</ErrorNotice>
                            <Button
                                variant="outline"
                                onClick={() => setRetry((n) => n + 1)}
                            >
                                Coba lagi biaya
                            </Button>
                        </div>
                    )}
                    {!financial && (
                        <LoadingNotice>Memuat ringkasan biaya…</LoadingNotice>
                    )}
                    {summary && (
                        <>
                            <p className="text-xs text-muted-foreground">
                                Tahun {summary.fiscal_year} ·{' '}
                                {summary.scope === 'company'
                                    ? 'seluruh Project Engineering'
                                    : 'Project dalam cakupan akun'}{' '}
                                · {summary.projects} Project. Ringkasan mencakup
                                semua Project dalam cakupan tahun ini.
                            </p>
                            <dl className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                <Metric
                                    label="Alokasi Budget resmi (B)"
                                    value={idr(summary.budget_idr)}
                                />
                                <Metric
                                    label="Estimasi SPP tercatat"
                                    value={idr(summary.recorded_spp_known_idr)}
                                    detail={`${summary.recorded_spp_unknown_items} item tanpa estimasi`}
                                />
                                <Metric
                                    label="Actual Cost PO mandiri tercatat"
                                    value={idr(summary.actual_idr)}
                                />
                                <Metric
                                    label="Available (B−A)"
                                    value={idr(summary.available_idr)}
                                />
                                <Metric
                                    label="Exposure SPP belum tercakup PO (P)"
                                    value={idr(summary.pending_known_idr)}
                                />
                                <Metric
                                    label="Forecast A+P"
                                    value={idr(summary.forecast_idr)}
                                />
                                {summary.cap_idr !== null && (
                                    <Metric
                                        label="Cap tahunan"
                                        value={idr(summary.cap_idr)}
                                        detail={
                                            summary.cap_allocated_idr !== null
                                                ? `Alokasi resmi dan historis: ${idr(summary.cap_allocated_idr)}; belum dialokasikan: ${idr(summary.unallocated_cap_idr)}`
                                                : 'Sisa cap global hanya untuk Manager.'
                                        }
                                    />
                                )}
                            </dl>
                        </>
                    )}
                    <PanelSection
                        title="Biaya per Project"
                        description="Daftar dan ekspor memakai filter Project yang sama."
                    >
                        {projects &&
                            (projects.data.length === 0 ? (
                                <EmptyNotice className="py-5">
                                    Tidak ada Project pada filter ini.
                                </EmptyNotice>
                            ) : (
                                <div className="grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                                    <div className="overflow-x-auto rounded-md border">
                                        <table className="w-full min-w-[850px] text-sm">
                                            <thead className="bg-muted/50 text-left">
                                                <tr>
                                                    {[
                                                        'Project',
                                                        'Status',
                                                        'Budget resmi',
                                                        'Estimasi SPP tercatat',
                                                        'Actual Cost PO mandiri',
                                                        'Available',
                                                        'Forecast',
                                                    ].map((label) => (
                                                        <th
                                                            key={label}
                                                            className="px-3 py-2 font-semibold"
                                                        >
                                                            {label}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {projects.data.map((row) => (
                                                    <tr
                                                        key={row.project_id}
                                                        className={
                                                            String(
                                                                row.project_id,
                                                            ) ===
                                                            selectedProject
                                                                ? 'bg-muted'
                                                                : undefined
                                                        }
                                                    >
                                                        <th
                                                            scope="row"
                                                            className="px-3 py-3 text-left"
                                                        >
                                                            <Button
                                                                type="button"
                                                                variant="link"
                                                                className="h-auto p-0 text-left whitespace-normal"
                                                                aria-expanded={
                                                                    String(
                                                                        row.project_id,
                                                                    ) ===
                                                                    selectedProject
                                                                }
                                                                onClick={() =>
                                                                    updateUrl({
                                                                        financial_record:
                                                                            row.project_id,
                                                                    })
                                                                }
                                                            >
                                                                {row.code} ·{' '}
                                                                {row.name}
                                                            </Button>
                                                        </th>
                                                        <td className="px-3 py-3">
                                                            {states[
                                                                row.status
                                                            ] ?? row.status}
                                                        </td>
                                                        <td className="px-3 py-3 tabular-nums">
                                                            {idr(
                                                                row.budget_idr,
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3 tabular-nums">
                                                            {idr(
                                                                row.recorded_spp_known_idr,
                                                            )}
                                                            {row.recorded_spp_unknown_items >
                                                                0 && (
                                                                <span className="block text-xs text-muted-foreground">
                                                                    {
                                                                        row.recorded_spp_unknown_items
                                                                    }{' '}
                                                                    item tanpa
                                                                    estimasi
                                                                </span>
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {idr(
                                                                row.actual_idr,
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {idr(
                                                                row.available_idr,
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {idr(
                                                                row.forecast_idr,
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    {projects.data
                                        .filter(
                                            (row) =>
                                                String(row.project_id) ===
                                                selectedProject,
                                        )
                                        .map((row) => (
                                            <section
                                                key={row.project_id}
                                                className="min-w-0 space-y-3"
                                                aria-label="Rincian biaya Project"
                                            >
                                                <h3 className="font-semibold break-words">
                                                    {row.code} · {row.name}
                                                </h3>
                                                <p className="text-sm text-muted-foreground">
                                                    {states[row.status] ??
                                                        row.status}{' '}
                                                    · Tahun {year}
                                                </p>
                                                <dl className="grid gap-3 sm:grid-cols-2">
                                                    {[
                                                        [
                                                            'Alokasi resmi',
                                                            idr(row.budget_idr),
                                                        ],
                                                        [
                                                            'Estimasi SPP diketahui',
                                                            idr(
                                                                row.recorded_spp_known_idr,
                                                            ),
                                                        ],
                                                        [
                                                            'Item tanpa estimasi',
                                                            String(
                                                                row.recorded_spp_unknown_items,
                                                            ),
                                                        ],
                                                        [
                                                            'Actual PO disetujui',
                                                            idr(row.actual_idr),
                                                        ],
                                                        [
                                                            'Available',
                                                            idr(
                                                                row.available_idr,
                                                            ),
                                                        ],
                                                        [
                                                            'Exposure SPP',
                                                            idr(
                                                                row.pending_known_idr,
                                                            ),
                                                        ],
                                                        [
                                                            'Forecast',
                                                            idr(
                                                                row.forecast_idr,
                                                            ),
                                                        ],
                                                    ].map(([label, value]) => (
                                                        <Metric
                                                            key={label}
                                                            label={label}
                                                            value={value}
                                                        />
                                                    ))}
                                                </dl>
                                                <div className="flex flex-wrap gap-2">
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={`/work/project/${row.project_id}?tab=budget`}
                                                        >
                                                            Buka Budget Project
                                                        </Link>
                                                    </Button>
                                                    {hasAging && (
                                                        <Button
                                                            variant="outline"
                                                            onClick={() =>
                                                                updateUrl({
                                                                    report: 'aging',
                                                                    project_id:
                                                                        row.project_id,
                                                                    aging_page: 1,
                                                                    aging_record:
                                                                        null,
                                                                })
                                                            }
                                                        >
                                                            Lihat SPP Project
                                                        </Button>
                                                    )}
                                                </div>
                                            </section>
                                        ))}
                                    {!projects.data.some(
                                        (row) =>
                                            String(row.project_id) ===
                                            selectedProject,
                                    ) && (
                                        <EmptyNotice>
                                            Pilih Project untuk melihat rincian
                                            nilai.
                                        </EmptyNotice>
                                    )}
                                </div>
                            ))}
                        {projects && (
                            <Paging
                                meta={projects.meta}
                                onPage={(page) =>
                                    updateUrl({
                                        financial_page: page,
                                        financial_record: null,
                                    })
                                }
                            />
                        )}
                    </PanelSection>
                </Panel>
            )}
            {hasAging && section === 'aging' && (
                <Panel
                    title="Umur sejak serah terima SPP eksternal"
                    description="Tanggal serah terima terakhir yang dicatat Engineering. Pemenuhan pada laporan mengikuti data yang tersedia."
                >
                    <form
                        key={agingExport}
                        className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const form = new FormData(event.currentTarget);
                            updateUrl({
                                project_id:
                                    formValue(form, 'project_id') || null,
                                received_from:
                                    formValue(form, 'received_from') || null,
                                received_through:
                                    formValue(form, 'received_through') || null,
                                follow_up: null,
                                aging_page: 1,
                                aging_record: null,
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm font-medium">
                            ID Project (opsional)
                            <Input
                                name="project_id"
                                type="number"
                                min="1"
                                defaultValue={params.get('project_id') ?? ''}
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Serah terima sejak
                            <Input
                                name="received_from"
                                type="date"
                                defaultValue={params.get('received_from') ?? ''}
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Serah terima sampai
                            <Input
                                name="received_through"
                                type="date"
                                defaultValue={
                                    params.get('received_through') ?? ''
                                }
                            />
                        </label>
                        <div className="flex flex-wrap items-end gap-2">
                            <Button type="submit" variant="outline">
                                Terapkan filter
                            </Button>
                            {aging?.data ? (
                                <Button asChild variant="ghost">
                                    <a
                                        href={`/api/v1/reports/procurement-aging/export?${agingExport}`}
                                    >
                                        Ekspor CSV
                                    </a>
                                </Button>
                            ) : (
                                <Button disabled variant="ghost">
                                    Ekspor CSV
                                </Button>
                            )}
                        </div>
                    </form>
                    {aging?.error && (
                        <div className="space-y-2">
                            <ErrorNotice>{aging.error}</ErrorNotice>
                            <Button
                                variant="outline"
                                onClick={() => setRetry((n) => n + 1)}
                            >
                                Coba lagi SPP
                            </Button>
                        </div>
                    )}
                    {!aging && <LoadingNotice>Memuat umur SPP…</LoadingNotice>}
                    {aging?.data && (
                        <>
                            <p className="text-xs text-muted-foreground">
                                Per {formatDate(aging.data.meta.as_of)} ·{' '}
                                {aging.data.meta.total} SPP sesuai filter.
                            </p>
                            {aging.data.data.length === 0 ? (
                                <EmptyNotice className="py-5">
                                    Tidak ada serah terima SPP tercatat untuk
                                    filter ini.
                                </EmptyNotice>
                            ) : (
                                <div className="grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                                    <div className="overflow-x-auto rounded-md border">
                                        <table className="w-full min-w-[680px] text-sm">
                                            <thead className="bg-muted/50 text-left">
                                                <tr>
                                                    {[
                                                        'SPP',
                                                        'Project',
                                                        'Serah terima',
                                                        'Umur',
                                                        'Status isi SPP',
                                                        'Pemenuhan',
                                                    ].map((label) => (
                                                        <th
                                                            key={label}
                                                            className="px-3 py-2 font-semibold"
                                                        >
                                                            {label}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {aging.data.data.map((row) => (
                                                    <tr
                                                        key={row.id}
                                                        className={
                                                            String(row.id) ===
                                                            selectedSpp
                                                                ? 'bg-muted'
                                                                : undefined
                                                        }
                                                    >
                                                        <th
                                                            scope="row"
                                                            className="px-3 py-3 text-left"
                                                        >
                                                            <Button
                                                                variant="link"
                                                                className="h-auto p-0 text-left whitespace-normal"
                                                                aria-expanded={
                                                                    String(
                                                                        row.id,
                                                                    ) ===
                                                                    selectedSpp
                                                                }
                                                                onClick={() =>
                                                                    updateUrl({
                                                                        aging_record:
                                                                            row.id,
                                                                    })
                                                                }
                                                            >
                                                                {row.number}
                                                            </Button>
                                                        </th>
                                                        <td className="px-3 py-3">
                                                            {row.project_name}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {formatDate(
                                                                row.received_date,
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-3 tabular-nums">
                                                            {row.age_days} hari
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {states[
                                                                row.spp_status
                                                            ] ?? row.spp_status}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            {row.outstanding_item_count ??
                                                                'Belum diketahui'}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    {aging.data.data
                                        .filter(
                                            (row) =>
                                                String(row.id) === selectedSpp,
                                        )
                                        .map((row) => (
                                            <section
                                                key={row.id}
                                                className="min-w-0 space-y-3 text-sm"
                                                aria-label="Rincian umur SPP"
                                            >
                                                <h3 className="font-semibold">
                                                    {row.number}
                                                </h3>
                                                <p>{row.project_name}</p>
                                                <dl className="grid gap-3">
                                                    <div>
                                                        <dt className="text-muted-foreground">
                                                            Serah terima
                                                        </dt>
                                                        <dd>
                                                            {formatDate(
                                                                row.received_date,
                                                            )}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-muted-foreground">
                                                            Umur
                                                        </dt>
                                                        <dd>
                                                            {row.age_days} hari
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-muted-foreground">
                                                            Status isi SPP
                                                        </dt>
                                                        <dd>
                                                            {states[
                                                                row.spp_status
                                                            ] ?? row.spp_status}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-muted-foreground">
                                                            Item belum terpenuhi
                                                        </dt>
                                                        <dd>
                                                            {row.outstanding_item_count ??
                                                                'Belum tersedia'}
                                                        </dd>
                                                    </div>
                                                </dl>
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                >
                                                    <Link
                                                        href={`/work/project/${row.project_id}?tab=materials`}
                                                    >
                                                        Buka Material Project
                                                    </Link>
                                                </Button>
                                            </section>
                                        ))}
                                    {!aging.data.data.some(
                                        (row) => String(row.id) === selectedSpp,
                                    ) && (
                                        <EmptyNotice>
                                            Pilih SPP untuk melihat rincian
                                            serah terima.
                                        </EmptyNotice>
                                    )}
                                </div>
                            )}
                            <Paging
                                meta={aging.data.meta}
                                onPage={(page) =>
                                    updateUrl({
                                        aging_page: page,
                                        aging_record: null,
                                    })
                                }
                            />
                        </>
                    )}
                </Panel>
            )}
        </div>
    );
}
