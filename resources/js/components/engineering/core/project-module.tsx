import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import ProjectAssets from '@/components/engineering/project-assets';
import ManualProcurement from './manual-procurement';
import type { Procurement } from './manual-procurement';
import Materials from './materials';
import type { Work } from './types';
import { Panel, states } from './ui';

export const moduleTitles: Record<string, string> = {
    rab: 'RAB Kebutuhan',
    spp: 'SPP',
    po: 'PO',
    receipts: 'Penerimaan',
    assets: 'Aset',
};

export type ProjectOption = { id: number; name: string; budget_year?: number };

export default function ProjectModule({
    module,
    projects,
    me,
}: {
    module: string;
    projects: ProjectOption[];
    me: Me;
}) {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const selected = params.get('project');
    const project = projects.find((p) => String(p.id) === selected);
    const [result, setResult] = useState<{
        id: string;
        work?: Work;
        error?: string;
    }>();
    const noRefresh = () => {};
    useEffect(() => {
        if (!selected || module === 'assets') return;
        let active = true;
        api<Work>(`core/project/${selected}`)
            .then(({ data }) => {
                if (active) setResult({ id: selected, work: data });
            })
            .catch((error: Error) => {
                if (active) setResult({ id: selected, error: error.message });
            });
        return () => {
            active = false;
        };
    }, [selected, module]);
    const work = result?.id === selected ? result?.work : undefined;
    const error = result?.id === selected ? result?.error : undefined;
    return (
        <>
            <Panel title={moduleTitles[module]}>
                <label className="grid max-w-xl gap-1 text-sm">
                    Project
                    <select
                        className="rounded-md border bg-background p-2"
                        value={selected ?? ''}
                        onChange={(event) =>
                            router.get(
                                `/work/${module}`,
                                event.target.value
                                    ? { project: event.target.value }
                                    : {},
                            )
                        }
                    >
                        <option value="">
                            {module === 'assets'
                                ? 'Semua Project'
                                : 'Pilih Project'}
                        </option>
                        {projects.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name}
                            </option>
                        ))}
                    </select>
                </label>
                {project && (
                    <Link
                        className="text-sm underline"
                        href={`/work/project/${project.id}`}
                    >
                        Buka Ringkasan Project
                    </Link>
                )}
            </Panel>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {selected && module !== 'assets' && !work && !error && (
                <LoadingNotice>Memuat Project…</LoadingNotice>
            )}
            {module === 'assets' && (
                <ProjectAssets
                    key={selected}
                    manage={me.permissions.includes('assets.manage')}
                    project={
                        project
                            ? { id: String(project.id), name: project.name }
                            : undefined
                    }
                    fixedProject
                />
            )}
            {work && module === 'rab' && (
                <Materials
                    key={`${work.id}:${params.get('year')}`}
                    work={work}
                    me={me}
                    section="rab"
                    requestedYear={params.get('year')}
                    requestedSpp={null}
                    refresh={noRefresh}
                />
            )}
            {work && (module === 'po' || module === 'receipts') && (
                <ManualProcurement
                    key={`${module}:${work.id}`}
                    work={work}
                    me={me}
                    mode={module}
                />
            )}
        </>
    );
}

type Summary = { count: number; detail?: string };
const statusSummary = (rows: { status: string }[]) => {
    const counts = new Map<string, number>();
    for (const row of rows)
        counts.set(row.status, (counts.get(row.status) ?? 0) + 1);
    return [...counts]
        .map(([status, count]) => `${count} ${states[status] ?? status}`)
        .join(' · ');
};

export function RelatedProject({ work, me }: { work: Work; me: Me }) {
    const { id, budget_year: year } = work;
    const { permissions, business_monitor: monitor } = me;
    const canRab = monitor || permissions.includes('rab.view');
    const canSpp = monitor || permissions.includes('spp.view');
    const canPo = monitor || permissions.includes('po.view');
    const canReceipts = canPo || permissions.includes('receipts.record');
    const canAssets = monitor || permissions.includes('assets.view');
    const [counts, setCounts] = useState<Record<string, Summary | null>>({});
    useEffect(() => {
        let active = true;
        const update = (data: Record<string, Summary | null>) => {
            if (active) setCounts((current) => ({ ...current, ...data }));
        };
        if (year && (canRab || canSpp)) {
            api<{
                items: { active: unknown }[];
                spps: { project_id: number; status: string }[];
            }>(`core/materials/${id}?year=${year}`)
                .then(({ data }) => {
                    const spp = data.spps.filter(
                        (row) => String(row.project_id) === id,
                    );
                    update({
                        rab: {
                            count: data.items.length,
                            detail: `${data.items.filter((item) => item.active).length} aktif`,
                        },
                        spp: { count: spp.length, detail: statusSummary(spp) },
                    });
                })
                .catch(() => update({ rab: null, spp: null }));
        }
        if (canReceipts)
            api<Procurement>(`core/procurement/${id}`)
                .then(({ data }) => {
                    const receipts = data.orders.flatMap((o) =>
                        o.lines.flatMap((l) => l.receipts),
                    );
                    update({
                        po: {
                            count: data.orders.length,
                            detail: statusSummary(data.orders),
                        },
                        receipts: {
                            count: receipts.length,
                            detail: statusSummary(receipts),
                        },
                    });
                })
                .catch(() => update({ po: null, receipts: null }));
        if (canAssets)
            api<{ status: string }[]>(`assets?project_id=${id}`)
                .then(({ data, meta }) =>
                    update({
                        assets: {
                            count: meta?.total ?? data.length,
                            detail:
                                (meta?.total ?? data.length) === data.length
                                    ? statusSummary(data)
                                    : undefined,
                        },
                    }),
                )
                .catch(() => update({ assets: null }));
        return () => {
            active = false;
        };
    }, [id, year, canRab, canSpp, canReceipts, canAssets]);
    const modules = Object.keys(moduleTitles).filter(
        (key) =>
            ({
                rab: canRab,
                spp: canSpp,
                po: canPo,
                receipts: canReceipts,
                assets: canAssets,
            })[key],
    );
    return (
        <Panel title="Informasi Terkait">
            <div className="overflow-x-auto">
                <table className="min-w-[28rem] text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Modul</th>
                            <th scope="col">Jumlah / Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {modules.map((key) => {
                            const item = counts[key];
                            const yearly = key === 'rab' || key === 'spp';
                            return (
                                <tr key={key}>
                                    <td>
                                        {moduleTitles[key]}
                                        {yearly && year ? ` · ${year}` : ''}
                                    </td>
                                    <td>
                                        {item
                                            ? `${item.count}${item.detail ? ` · ${item.detail}` : ''}`
                                            : item === null || (yearly && !year)
                                              ? 'Belum tersedia'
                                              : 'Memuat…'}
                                    </td>
                                    <td>
                                        <Link
                                            className="underline"
                                            href={`/work/${key}?project=${id}${yearly && year ? `&year=${year}` : ''}`}
                                        >
                                            Lihat {moduleTitles[key]}
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </Panel>
    );
}
