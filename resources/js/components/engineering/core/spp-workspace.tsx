import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import type { Work } from './types';
import { ActionForm, Field, Panel, states, formatDate } from './ui';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import SppRecording from './spp-recording';
import type { SourceItem, SppSummary } from './spp-recording';

type Project = { id: number; name: string; budget_year?: number };
export type Register = {
    data: (SppSummary & {
        project_id: number;
        project_ids: number[];
        year: number;
        leader_name?: string;
    })[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
export default function SppWorkspace({
    projects,
    register,
    me,
}: {
    projects: Project[];
    register: Register;
    me: Me;
}) {
    const { url } = usePage();
    const query = new URL(url, 'http://localhost').searchParams;
    const project = query.get('project');
    const year = Number(
        query.get('year') ||
            projects.find((p) => String(p.id) === project)?.budget_year ||
            new Date().getFullYear(),
    );
    const [work, setWork] = useState<Work>();
    const [items, setItems] = useState<SourceItem[]>([]);
    const [docs, setDocs] = useState<SppSummary[]>([]);
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    useEffect(() => {
        let live = true;
        setWork(undefined);
        setError('');
        if (project)
            Promise.all([
                api<Work>(`core/project/${project}`),
                api<{ items: SourceItem[]; spps: SppSummary[] }>(
                    `core/materials/${project}?year=${year}`,
                ),
            ])
                .then(([w, m]) => {
                    if (live) {
                        setWork(w.data);
                        setItems(m.data.items);
                        setDocs(m.data.spps);
                    }
                })
                .catch((e) => {
                    if (live) setError(e.message);
                });
        return () => {
            live = false;
        };
    }, [project, year, revision]);
    const href = (id: number, y: number, spp: number) =>
        `/work/spp?project=${id}&year=${y}&spp=${spp}`;
    return (
        <>
            <Panel title="Daftar SPP">
                <div className="overflow-auto">
                    <table className="min-w-[32rem] text-sm">
                        <thead>
                            <tr>
                                {[
                                    'Nomor SPP',
                                    'Tanggal',
                                    'Tahun Budget',
                                    'Nama Project',
                                    'Project Leader',
                                    'Tanggal Pengajuan SPP',
                                    'Status',
                                    'Aksi',
                                ].map((x) => (
                                    <th scope="col" key={x}>
                                        {x}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {register.data.map((s) => (
                                <tr key={s.id}>
                                    <td>{s.number}</td>
                                    <td>{formatDate(s.document_date)}</td>
                                    <td>{s.year ?? '—'}</td>
                                    <td>
                                        {projects.find(
                                            (p) =>
                                                Number(p.id) ===
                                                Number(s.project_id),
                                        )?.name ?? '—'}
                                    </td>
                                    <td>{s.leader_name ?? '—'}</td>
                                    <td>—</td>
                                    <td>{states[s.status] ?? s.status}</td>
                                    <td>
                                        <Link
                                            className="underline"
                                            href={href(
                                                s.project_id,
                                                s.year,
                                                s.id,
                                            )}
                                        >
                                            Buka SPP
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {!register.data.length && (
                                <tr>
                                    <td colSpan={8}>Belum ada SPP.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <div className="flex gap-4">
                    {register.prev_page_url && (
                        <Link href={register.prev_page_url}>Sebelumnya</Link>
                    )}
                    {register.next_page_url && (
                        <Link href={register.next_page_url}>Berikutnya</Link>
                    )}
                </div>
            </Panel>
            <Panel title="Filter SPP">
                <ActionForm
                    key={project + String(year)}
                    label="Terapkan filter"
                    submit={async (v) => {
                        router.get('/work/spp', {
                            project: v.project,
                            year: v.year,
                        });
                    }}
                >
                    <div className="grid gap-3 sm:grid-cols-2">
                        <Field
                            name="project"
                            label="Project"
                            value={project}
                            options={projects.map((p) => ({
                                value: String(p.id),
                                label: p.name,
                            }))}
                        />
                        <Field
                            name="year"
                            label="Tahun Budget"
                            value={year}
                            type="number"
                            min={2000}
                            max={2200}
                        />
                    </div>
                </ActionForm>
            </Panel>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {project && !error && !work && (
                <LoadingNotice>Memuat SPP…</LoadingNotice>
            )}
            {work && (
                <SppRecording
                    key={project + String(year)}
                    work={work}
                    me={me}
                    year={year}
                    items={items}
                    spps={docs.filter(
                        (doc) => String(doc.project_id) === project,
                    )}
                    standalone
                    requestedSpp={Number(query.get('spp')) || undefined}
                    editable={
                        work.approval_status === 'approved' &&
                        !['cancelled', 'completed'].includes(work.work_status)
                    }
                    saved={() => {
                        setRevision((n) => n + 1);
                        router.reload({ only: ['sppRegister'] });
                    }}
                />
            )}
        </>
    );
}
