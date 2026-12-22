import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me, Result } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import Budgets, { AnnualBudgets } from './budgets';
import { StructuredList } from './structured-list';
import type { Org, Work } from './types';
import { Panel, states } from './ui';
import { queryPage, replaceWorkspaceQuery } from './workspace-query';

type Catalog = {
    plants: { id: number; code: string; name: string }[];
    years: number[];
    projects: {
        id: string;
        name: string;
        code: string;
        budget_year: number | null;
        approval_status: string;
        work_status: string;
        organization: Org | null;
    }[];
};

export default function BudgetWorkspace({
    me,
    record,
}: {
    me: Me;
    record: string | null;
}) {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const year = params.get('year') ?? '';
    const plant = params.get('plant_id') ?? '';
    const query = params.get('q') ?? '';
    const page = queryPage(params);
    const [search, setSearch] = useState(query);
    function changeFilters(values: Record<string, string>) {
        replaceWorkspaceQuery(url, values, false);
    }
    const [catalog, setCatalog] = useState<Result<Catalog>>();
    const [project, setProject] = useState<Work>();
    const [error, setError] = useState('');
    const [projectError, setProjectError] = useState('');
    const [revision, setRevision] = useState(0);
    useEffect(() => {
        let live = true;
        const qs = new URLSearchParams({ page: String(page) });
        if (plant) qs.set('plant_id', plant);
        if (query) qs.set('q', query);
        api<Catalog>(`core/budget/projects?${qs}`)
            .then((response) => {
                if (live) {
                    setCatalog(response);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [page, plant, query, revision]);
    useEffect(() => {
        if (!record) return;
        let live = true;
        api<Work>(`core/project/${record}`)
            .then((response) => {
                if (live) {
                    setProject(response.data);
                    setProjectError('');
                }
            })
            .catch((e) => {
                if (live) setProjectError(e.message);
            });
        return () => {
            live = false;
        };
    }, [record, revision]);
    const refresh = () => setRevision((n) => n + 1);
    const yearNumber = catalog?.data.years.map(Number).includes(Number(year))
        ? Number(year)
        : undefined;
    const selected =
        project &&
        String(project.id) === record &&
        (!plant || String(project.organization?.plant_id) === plant)
            ? project
            : undefined;
    function projectLink(id: string) {
        const next = new URLSearchParams(params);
        if (record !== id) next.delete('allocation');
        return `/work/budget/${id}?${next}`;
    }
    return (
        <div className="space-y-4">
            <div className="grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
                <Panel title="Pilih Tahun Budget, Plant dan Project">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <label className="grid gap-1 text-sm">
                            Tahun Budget
                            <select
                                className="min-h-11 rounded-md border bg-background px-3"
                                value={year}
                                onChange={(event) =>
                                    changeFilters({ year: event.target.value })
                                }
                            >
                                <option value="">Pilih tahun</option>
                                {year &&
                                    !catalog?.data.years
                                        .map(String)
                                        .includes(year) && (
                                        <option value={year}>{year}</option>
                                    )}
                                {catalog?.data.years.map((value) => (
                                    <option key={value} value={value}>
                                        {value}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm">
                            Plant
                            <select
                                className="min-h-11 rounded-md border bg-background px-3"
                                value={plant}
                                onChange={(event) => {
                                    changeFilters({
                                        plant_id: event.target.value,
                                        page: '1',
                                    });
                                }}
                            >
                                <option value="">Semua Plant</option>
                                {catalog?.data.plants.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.code} · {item.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            changeFilters({ page: '1', q: search.trim() });
                        }}
                    >
                        <label className="grid min-w-0 flex-1 gap-1 text-sm">
                            Cari Project
                            <Input
                                placeholder="Nama atau nomor Project"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                            />
                        </label>
                        <Button type="submit" variant="outline">
                            Cari
                        </Button>
                    </form>
                    {error && (
                        <div className="space-y-2">
                            <ErrorNotice>{error}</ErrorNotice>
                            <Button variant="outline" onClick={refresh}>
                                Coba lagi
                            </Button>
                        </div>
                    )}
                    {!catalog && !error && (
                        <LoadingNotice>Memuat pilihan Budget…</LoadingNotice>
                    )}
                    {catalog && !error && (
                        <>
                            {!catalog.data.projects.length && (
                                <EmptyNotice>
                                    Tidak ada Project dalam scope yang cocok.
                                </EmptyNotice>
                            )}
                            <StructuredList
                                caption="Project untuk Budget"
                                rows={catalog.data.projects}
                                rowKey={(row) => row.id}
                                columns={[
                                    {
                                        key: 'project',
                                        label: 'Project',
                                        render: (row) => (
                                            <>
                                                <span className="font-medium">
                                                    {row.name}
                                                </span>
                                                <br />
                                                <span className="text-muted-foreground">
                                                    {row.code}
                                                </span>
                                            </>
                                        ),
                                    },
                                    {
                                        key: 'plant',
                                        label: 'Plant',
                                        render: (row) =>
                                            row.organization?.plant_code ?? '—',
                                    },
                                    {
                                        key: 'status',
                                        label: 'Status',
                                        render: (row) =>
                                            states[row.approval_status] ??
                                            row.approval_status,
                                    },
                                    {
                                        key: 'action',
                                        label: 'Aksi',
                                        render: (row) => (
                                            <Button
                                                variant={
                                                    record === row.id
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                asChild
                                            >
                                                <Link
                                                    href={projectLink(row.id)}
                                                >
                                                    {record === row.id
                                                        ? 'Project terpilih'
                                                        : 'Pilih Project'}
                                                </Link>
                                            </Button>
                                        ),
                                    },
                                ]}
                            />
                            <nav
                                className="flex flex-wrap items-center gap-2"
                                aria-label="Halaman Project Budget"
                            >
                                <Button
                                    variant="outline"
                                    disabled={page <= 1}
                                    onClick={() =>
                                        changeFilters({
                                            page: String(page - 1),
                                        })
                                    }
                                >
                                    Sebelumnya
                                </Button>
                                <span className="text-sm">
                                    Halaman {page} dari{' '}
                                    {catalog.meta?.last_page ?? 1}
                                </span>
                                <Button
                                    variant="outline"
                                    disabled={
                                        page >= (catalog.meta?.last_page ?? 1)
                                    }
                                    onClick={() =>
                                        changeFilters({
                                            page: String(page + 1),
                                        })
                                    }
                                >
                                    Berikutnya
                                </Button>
                            </nav>
                        </>
                    )}
                    {projectError && <ErrorNotice>{projectError}</ErrorNotice>}
                    {record && !project && !projectError && (
                        <LoadingNotice>Memuat Project terpilih…</LoadingNotice>
                    )}
                </Panel>
                {selected && yearNumber ? (
                    <div className="space-y-2">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="font-semibold">
                                {selected.name} · {yearNumber}
                            </h2>
                            <Button variant="outline" asChild>
                                <Link
                                    href={`/work/project/${selected.id}?tab=budget`}
                                >
                                    Detail Project
                                </Link>
                            </Button>
                        </div>
                        <Budgets
                            key={`${selected.id}:${yearNumber}`}
                            work={selected}
                            me={me}
                            year={yearNumber}
                            managing
                            refresh={refresh}
                        />
                    </div>
                ) : (
                    <EmptyNotice>
                        Pilih tahun Budget terdaftar dan Project untuk meninjau
                        atau mengelola alokasi.
                    </EmptyNotice>
                )}
            </div>
            <AnnualBudgets
                key={`${yearNumber ?? 'all'}:${revision}`}
                me={me}
                year={yearNumber}
                refresh={refresh}
            />
        </div>
    );
}
