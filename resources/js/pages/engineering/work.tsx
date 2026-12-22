import ProjectModule, {
    moduleTitles,
    RelatedProject,
} from '@/components/engineering/core/project-module';
import type { ProjectOption } from '@/components/engineering/core/project-module';
import SppWorkspace from '@/components/engineering/core/spp-workspace';
import type { Register } from '@/components/engineering/core/spp-workspace';
import ProjectDocuments from '@/components/engineering/core/project-documents';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { Badge } from '@/components/ui/badge';
import Accounts from '@/components/engineering/core/accounts';
import Configuration from '@/components/engineering/core/configuration';
import Planning from '@/components/engineering/core/planning';
import ProjectPlanning from '@/components/engineering/core/project-planning';
import ProjectTeam from '@/components/engineering/core/project-team';
import ManualProcurement from '@/components/engineering/core/manual-procurement';
import Materials from '@/components/engineering/core/materials';
import Budgets from '@/components/engineering/core/budgets';
import BudgetWorkspace from '@/components/engineering/core/budget-workspace';
import OpeClientProgress from '@/components/engineering/core/ope-client-progress';
import OpeRevision, {
    isOpeLeader,
} from '@/components/engineering/core/ope-revision';
import OpeCreate from '@/components/engineering/core/ope-create';
import ProjectAreaFields from '@/components/engineering/core/project-area-fields';
import ProjectCancellation from '@/components/engineering/core/project-cancellation';
import ProjectRevisions from '@/components/engineering/core/project-revisions';
import WorkList from '@/components/engineering/core/work-list';
import WorkShell from '@/components/engineering/core/work-shell';
import Overview from '@/components/engineering/core/overview';
import Notices from '@/components/engineering/core/notices';
import ApprovalInbox, {
    focusApprovalTarget,
} from '@/components/engineering/core/approval-inbox';
import AuditTrail from '@/components/engineering/core/audit-trail';
import Reports from '@/components/engineering/core/reports';
import {
    ActionForm,
    Field,
    formatDate,
    formatDateTime,
    Panel,
    PanelSection,
    priorities,
    projectStates,
    states,
    workEventNames,
} from '@/components/engineering/core/ui';
import type { Kind, Options, Work } from '@/components/engineering/core/types';

export default function WorkPage({
    sppProjects = [],
    sppRegister,
    module = 'overview',
    record = null,
}: {
    sppProjects?: ProjectOption[];
    sppRegister?: Register;
    module?: string;
    record?: string | null;
}) {
    const [me, setMe] = useState<Me>();
    const [options, setOptions] = useState<Options>();
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const [work, setWork] = useState<Work>();
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const requestedTab = params.get('tab') ?? 'overview';
    const tab = [
        'overview',
        'planning',
        'budget',
        'rab',
        'materials',
        'documents',
    ].includes(requestedTab)
        ? requestedTab
        : 'overview';
    const [editing, setEditing] = useState(false);
    const [managerAction, setManagerAction] = useState('');
    const isWork = module === 'ope' || module === 'project';
    const kind = module as Kind;
    const fresh = () => setRevision((n) => n + 1);
    useEffect(() => {
        setWork(undefined);
        setEditing(false);
        setManagerAction('');
    }, [module, record]);
    useEffect(() => {
        setManagerAction('');
    }, [work?.approval_status]);
    useEffect(() => {
        let live = true;
        setError('');
        Promise.all([api<Me>('me'), api<Options>('core/options')])
            .then(([m, o]) => {
                if (live) {
                    setMe(m.data);
                    setOptions(o.data);
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [revision]);
    useEffect(() => {
        if (!isWork || !me || !record || record === 'create') return;
        let live = true;
        api<Work>(`core/${kind}/${record}`)
            .then((r) => {
                if (live) {
                    setWork(r.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [kind, record, revision, me, isWork]);
    const client = me?.roles.includes('client');
    const manager =
        work?.can_operate !== false &&
        me?.roles.includes('engineering_manager') &&
        me.permissions.includes(
            module === 'ope' ? 'ope.review' : 'projects.approve',
        );
    const title =
        moduleTitles[module] ??
        (module === 'spp'
            ? 'SPP'
            : module === 'ope'
              ? 'Order Permintaan Engineering'
              : module === 'project'
                ? 'Project Engineering'
                : module === 'budget'
                  ? 'Budget'
                  : module === 'reports'
                    ? 'Laporan dan monitoring'
                    : module === 'configuration'
                      ? 'Konfigurasi dan master data'
                      : module === 'accounts'
                        ? 'Pengguna'
                        : module === 'notices'
                          ? 'Notifikasi'
                          : module === 'approvals'
                            ? 'Persetujuan Saya'
                            : module === 'audit'
                              ? 'Jejak audit'
                              : 'Ringkasan');
    const activeWork = work?.approval_status === 'approved';
    const canOperateRecord = work?.can_operate !== false;
    const editableDraft =
        work && ['draft', 'revision_required'].includes(work.approval_status);
    const canEditWork =
        work &&
        me &&
        work.can_operate !== false &&
        (kind === 'ope'
            ? me.permissions.includes('ope.update_own') &&
              String(work.requester_id) === me.id &&
              editableDraft
            : work.can_edit_project);
    const projectPaused = work?.project_status === 'postponed';
    const directDraft = kind === 'project' && work?.direct_draft;
    const assignedLeader =
        me?.roles.includes('project_leader') &&
        String(work?.leader_id) === me.id;
    const projectLeaders = (options?.people ?? [])
        .filter((person) => person.roles.includes('project_leader'))
        .map((person) => ({ value: person.id, label: person.name }));
    const form = (current?: Work) => (
        <ActionForm
            key={
                current && kind === 'project'
                    ? `${current.id}-${current.version}`
                    : (current?.id ?? 'new')
            }
            label={
                kind === 'project'
                    ? current?.approval_status === 'approved'
                        ? 'Ajukan revisi'
                        : 'Simpan draf'
                    : 'Simpan perubahan'
            }
            submit={async (v) => {
                const payload =
                    kind === 'project' && directDraft
                        ? Object.fromEntries(
                              Object.entries(v).filter(
                                  ([key, value]) =>
                                      value !== '' ||
                                      ['scope', 'acceptance_criteria'].includes(
                                          key,
                                      ),
                              ),
                          )
                        : v;
                const result = await api<{ id: string }>(
                    `core/${kind}${current ? `/${current.id}` : ''}`,
                    current ? 'PATCH' : 'POST',
                    {
                        ...payload,
                        ...(current ? { version: current.version } : {}),
                    },
                );
                if (current) {
                    setEditing(false);
                    fresh();
                } else router.get(`/work/${kind}/${result.data.id}`);
            }}
        >
            <p className="text-sm text-muted-foreground">
                {kind === 'project' && current?.approval_status === 'approved'
                    ? 'Manager meninjau perubahan yang diajukan. Detail aktif tetap berlaku sampai usulan disetujui.'
                    : kind === 'project'
                      ? 'Lengkapi area, lokasi, tahun budget, klasifikasi dan target sebelum persetujuan.'
                      : 'Nomor sementara dan tanggal dibuat oleh sistem.'}
            </p>
            <div className="grid gap-3 md:grid-cols-2">
                <div className="md:col-span-2">
                    <PanelSection
                        title={
                            kind === 'ope'
                                ? 'Identitas dan lokasi permintaan'
                                : 'Identitas dan lokasi project'
                        }
                    >
                        <div className="grid gap-3 md:grid-cols-2">
                            <Field
                                name={kind === 'ope' ? 'title' : 'name'}
                                label={
                                    kind === 'ope'
                                        ? 'Judul pekerjaan'
                                        : 'Nama Project'
                                }
                                value={current?.title ?? current?.name}
                            />
                            <Field
                                name="location"
                                label="Lokasi pelaksanaan"
                                value={current?.location}
                                required={!directDraft}
                            />
                        </div>
                    </PanelSection>
                </div>
                {kind === 'ope' ? (
                    <>
                        <PanelSection
                            title="Informasi permintaan"
                            description="Lokasi pelaksanaan dipisahkan dari organisasi pemohon."
                        >
                            <div className="grid gap-3 md:grid-cols-2">
                                {options?.ope_types_ready &&
                                    (Boolean(current?.ope_type_key) ||
                                        options.ope_types.some(
                                            (type) => type.active,
                                        )) && (
                                        <Field
                                            name="ope_type_key"
                                            label="Jenis OPE"
                                            value={current?.ope_type_key}
                                            required={options.ope_types.some(
                                                (type) => type.active,
                                            )}
                                            options={options.ope_types
                                                .filter((type) => type.active)
                                                .map((type) => ({
                                                    value: type.key,
                                                    label: type.name,
                                                }))}
                                        />
                                    )}
                                <Field
                                    name="priority"
                                    label="Prioritas"
                                    value={current?.priority ?? 'normal'}
                                    options={priorities}
                                />
                                <Field
                                    name="required_date"
                                    label="Tanggal kebutuhan"
                                    type="date"
                                    value={current?.required_date}
                                />
                            </div>
                        </PanelSection>
                        <PanelSection
                            title="Kondisi dan hasil yang dibutuhkan"
                            description="Jelaskan kondisi saat ini dan hasil yang diharapkan agar Engineering dapat menilai kebutuhan dengan jelas."
                        >
                            <div className="grid gap-3 md:grid-cols-2">
                                <Field
                                    name="background"
                                    label="Latar belakang"
                                    multiline
                                    value={current?.background}
                                />
                                <Field
                                    name="current_condition"
                                    label="Kondisi saat ini"
                                    multiline
                                    value={current?.current_condition}
                                />
                                <div className="md:col-span-2">
                                    <Field
                                        name="expected_condition"
                                        label="Kondisi yang diharapkan"
                                        multiline
                                        value={current?.expected_condition}
                                    />
                                </div>
                            </div>
                        </PanelSection>
                    </>
                ) : (
                    <>
                        {directDraft && manager && (
                            <Field
                                name="leader_id"
                                label="Project Leader"
                                value={current?.leader_id}
                                options={projectLeaders}
                            />
                        )}
                        <ProjectAreaFields
                            current={current?.organization}
                            available={options?.project_areas ?? []}
                            required={!directDraft}
                        />
                        <Field
                            name="budget_year"
                            label="Tahun Budget"
                            type="number"
                            min="2000"
                            max="2200"
                            value={current?.budget_year}
                            required={!directDraft}
                        />
                        <Field
                            name="classification"
                            label="Klasifikasi"
                            value={current?.classification}
                            required={!directDraft}
                            options={[
                                { value: 'capex', label: 'CAPEX' },
                                { value: 'opex', label: 'OPEX' },
                            ]}
                        />
                        <Field
                            name="target_date"
                            label="Target selesai"
                            type="date"
                            value={current?.target_date}
                            required={!directDraft}
                        />
                        <Field
                            name="scope"
                            label="Ruang lingkup Project"
                            multiline
                            required={false}
                            value={current?.scope}
                        />
                        <Field
                            name="acceptance_criteria"
                            label="Kriteria penerimaan Project"
                            multiline
                            required={false}
                            value={current?.acceptance_criteria}
                        />
                    </>
                )}
                {current && (
                    <Field
                        name="reason"
                        label={
                            kind === 'project'
                                ? 'Alasan revisi'
                                : 'Alasan perubahan'
                        }
                        required={kind === 'ope' || activeWork}
                        multiline
                    />
                )}
            </div>
        </ActionForm>
    );
    return (
        <>
            <Head title={title} />
            <WorkShell module={module} title={title} me={me}>
                {error && (
                    <ErrorNotice className="items-center justify-between gap-4 p-4">
                        {error}
                        <Button variant="outline" onClick={fresh}>
                            Coba lagi
                        </Button>
                    </ErrorNotice>
                )}
                {(!me || !options) && !error && (
                    <LoadingNotice>Memuat workspace…</LoadingNotice>
                )}
                {me &&
                    options &&
                    isWork &&
                    record &&
                    record !== 'create' &&
                    !work &&
                    !error && (
                        <LoadingNotice>Memuat detail pekerjaan…</LoadingNotice>
                    )}
                {me && options && module === 'configuration' && (
                    <Configuration me={me} onCurrencySaved={fresh} />
                )}
                {me && ['rab', 'po', 'receipts', 'assets'].includes(module) && (
                    <ProjectModule
                        key={module}
                        module={module}
                        projects={sppProjects}
                        me={me}
                    />
                )}
                {me && module === 'spp' && sppRegister && (
                    <SppWorkspace
                        me={me}
                        register={sppRegister}
                        projects={sppProjects}
                    />
                )}
                {me && options && module === 'budget' && (
                    <BudgetWorkspace
                        key={record ?? 'budget'}
                        me={me}
                        record={record}
                    />
                )}
                {me && options && module === 'accounts' && <Accounts me={me} />}
                {me && options && module === 'overview' && <Overview />}
                {me && module === 'reports' && <Reports me={me} />}
                {me && options && module === 'notices' && <Notices />}
                {me && module === 'approvals' && (
                    <ApprovalInbox monitor={me.business_monitor} url={url} />
                )}
                {me && module === 'audit' && <AuditTrail me={me} />}
                {me &&
                    options &&
                    isWork &&
                    record === 'create' &&
                    (kind === 'ope' ? (
                        options.organization ? (
                            <OpeCreate me={me} options={options} />
                        ) : (
                            <ErrorNotice>
                                Minta Administrator menetapkan Plant, Divisi,
                                dan Departemen aktif untuk akun Anda sebelum
                                membuat OPE.
                            </ErrorNotice>
                        )
                    ) : (
                        <Panel title="Buat Project">
                            {!options.project_drafts?.ready ? (
                                <ErrorNotice>
                                    Pembuatan Draft Project menunggu penerapan
                                    skema terbaru.
                                </ErrorNotice>
                            ) : projectLeaders.length === 0 ? (
                                <ErrorNotice>
                                    Belum ada akun Project Leader aktif. Hubungi
                                    Administrator untuk menyiapkan akun.
                                </ErrorNotice>
                            ) : (
                                <ActionForm
                                    label="Buat draf"
                                    submit={async (values) => {
                                        const result = await api<{
                                            id: string;
                                        }>('core/project', 'POST', values);
                                        router.get(
                                            `/work/project/${result.data.id}`,
                                        );
                                    }}
                                >
                                    <Field name="name" label="Nama Project" />
                                    <Field
                                        name="leader_id"
                                        label="Project Leader"
                                        options={projectLeaders}
                                    />
                                </ActionForm>
                            )}
                        </Panel>
                    ))}
                {me && options && isWork && !record && (
                    <WorkList
                        key={kind}
                        kind={kind}
                        url={url}
                        canCreate={
                            kind === 'ope'
                                ? me.permissions.includes('ope.create')
                                : options.project_drafts?.can_create === true
                        }
                    />
                )}
                {me && options && work && record !== 'create' && (
                    <>
                        <Panel
                            title={
                                work.title ?? work.name ?? 'Detail pekerjaan'
                            }
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div className="min-w-0">
                                    <p className="text-xs text-muted-foreground">
                                        {kind === 'ope'
                                            ? 'Nomor permintaan'
                                            : 'Kode project'}
                                    </p>
                                    <p className="font-semibold break-all text-primary tabular-nums">
                                        {work.number ??
                                            work.code ??
                                            work.temporary_number}
                                    </p>
                                </div>
                                <Button size="sm" variant="ghost" asChild>
                                    <Link href={`/work/${kind}`}>
                                        <ArrowLeft aria-hidden="true" /> Kembali
                                        ke daftar
                                    </Link>
                                </Button>
                            </div>
                            <dl className="grid gap-3 rounded-lg border bg-muted/25 p-3 text-sm sm:grid-cols-3">
                                <div>
                                    <dt className="text-xs font-medium text-muted-foreground">
                                        {kind === 'project'
                                            ? 'Status Project'
                                            : 'Status permintaan'}
                                    </dt>
                                    <dd className="mt-2">
                                        <Badge>
                                            {kind === 'project'
                                                ? projectStates[
                                                      work.project_status ??
                                                          'draft'
                                                  ]
                                                : (states[
                                                      work.approval_status
                                                  ] ?? work.approval_status)}
                                        </Badge>
                                        {kind === 'project' &&
                                            work.draft_ready &&
                                            !projectPaused &&
                                            work.project_status === 'draft' && (
                                                <Badge
                                                    variant="secondary"
                                                    className="ml-2"
                                                >
                                                    Siap ditinjau
                                                </Badge>
                                            )}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium text-muted-foreground">
                                        Status pelaksanaan
                                    </dt>
                                    <dd className="mt-2">
                                        <Badge variant="secondary">
                                            {states[work.work_status] ??
                                                work.work_status}
                                        </Badge>
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium text-muted-foreground">
                                        Leader / PIC
                                    </dt>
                                    <dd className="mt-1 font-semibold">
                                        {work.leader_name ?? 'Belum ditetapkan'}
                                    </dd>
                                </div>
                            </dl>
                            {work.project_initiative && (
                                <dl className="grid gap-3 border-t pt-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Sumber inisiatif
                                        </dt>
                                        <dd>
                                            {
                                                work.project_initiative
                                                    .manager_name
                                            }
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Pembuat draf
                                        </dt>
                                        <dd>{work.requester_name}</dd>
                                    </div>
                                </dl>
                            )}
                            <p className="text-xs text-muted-foreground">
                                Nomor sementara: {work.temporary_number} ·
                                Dibuat:{' '}
                                {formatDate(
                                    work.request_date ?? work.created_at,
                                )}{' '}
                                {kind === 'project'
                                    ? work.active_revision &&
                                      ` · Rev.${work.active_revision} aktif`
                                    : ` · Versi ${work.version}`}
                            </p>
                            {!client && !canOperateRecord && (
                                <p className="text-sm text-muted-foreground">
                                    Akses lihat saja · Tindakan mengikuti role
                                    dan penugasan.
                                </p>
                            )}
                            {kind === 'project' &&
                                tab === 'overview' &&
                                work.revisions?.some(
                                    (r) => r.status === 'pending',
                                ) && (
                                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-md border bg-muted/30 p-3 text-sm">
                                        <span className="status-pill status-wait">
                                            Revisi menunggu keputusan
                                        </span>
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <a href="#project-revisions">
                                                Lihat usulan revisi
                                            </a>
                                        </Button>
                                    </div>
                                )}
                            {kind === 'ope' && (
                                <div className="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2">
                                    <div>
                                        <p className="text-xs font-medium text-muted-foreground">
                                            Tanggal kebutuhan Client
                                        </p>
                                        <p className="mt-1 font-semibold tabular-nums">
                                            {formatDate(work.required_date)}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-xs font-medium text-muted-foreground">
                                            Tahap berikutnya
                                        </p>
                                        <p className="mt-1">
                                            {work.work_status === 'cancelled'
                                                ? 'Pekerjaan dibatalkan. Tinjau keputusan pada histori.'
                                                : work.work_status ===
                                                    'completed'
                                                  ? 'Pekerjaan telah selesai.'
                                                  : work.approval_status ===
                                                      'draft'
                                                    ? String(
                                                          work.requester_id,
                                                      ) === me.id
                                                        ? 'Lengkapi permintaan, lalu ajukan kepada Manager.'
                                                        : 'Menunggu pemohon melengkapi dan mengajukan permintaan.'
                                                    : work.approval_status ===
                                                        'revision_required'
                                                      ? 'Pemohon meninjau alasan pengembalian dan memperbaiki permintaan.'
                                                      : [
                                                              'submitted',
                                                              'resubmitted',
                                                              'under_review',
                                                          ].includes(
                                                              work.approval_status,
                                                          )
                                                        ? 'Menunggu pemeriksaan atau keputusan Manager Engineering.'
                                                        : work.approval_status ===
                                                            'approved'
                                                          ? 'Pekerjaan ditindaklanjuti oleh PIC yang ditetapkan.'
                                                          : work.approval_status ===
                                                              'rejected'
                                                            ? 'Permintaan ditolak. Tinjau alasan pada histori keputusan.'
                                                            : work.approval_status ===
                                                                'cancelled'
                                                              ? 'Permintaan dibatalkan. Tinjau histori keputusan.'
                                                              : 'Tinjau status dan histori permintaan.'}
                                        </p>
                                    </div>
                                </div>
                            )}
                            {work.target_overdue && (
                                <p className="status-pill status-wait">
                                    Target Engineering terlewati ·{' '}
                                    {formatDate(work.target_date)}
                                </p>
                            )}
                            <nav
                                aria-label="Bagian pekerjaan"
                                className="flex gap-1 overflow-x-auto border-t pt-3"
                            >
                                {[
                                    {
                                        key: 'overview',
                                        label: 'Ringkasan',
                                    },
                                    ...(!client
                                        ? [
                                              {
                                                  key: 'planning',
                                                  label: 'Perencanaan dan Tugas',
                                              },
                                          ]
                                        : []),
                                    ...(kind === 'project'
                                        ? [
                                              {
                                                  key: 'budget',
                                                  label: 'Alokasi Budget',
                                              },
                                          ]
                                        : []),
                                    {
                                        key: 'documents',
                                        label: 'Dokumen dan Bukti',
                                    },
                                ].map((t) => (
                                    <Button
                                        key={t.key}
                                        variant="ghost"
                                        className={
                                            tab === t.key
                                                ? 'shrink-0 bg-primary text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground'
                                                : 'shrink-0'
                                        }
                                        asChild
                                    >
                                        <Link
                                            href={`/work/${kind}/${work.id}?tab=${t.key}`}
                                            preserveState
                                            preserveScroll
                                            aria-current={
                                                tab === t.key
                                                    ? 'page'
                                                    : undefined
                                            }
                                        >
                                            {t.label}
                                        </Link>
                                    </Button>
                                ))}
                            </nav>
                        </Panel>
                        {tab === 'overview' && (
                            <>
                                {kind === 'project' && (
                                    <RelatedProject
                                        key={work.id}
                                        work={work}
                                        me={me}
                                    />
                                )}
                                {client && kind === 'ope' && activeWork && (
                                    <OpeClientProgress work={work} />
                                )}
                                <Panel
                                    title={
                                        kind === 'ope'
                                            ? 'Detail permintaan OPE'
                                            : 'Ringkasan Project'
                                    }
                                >
                                    {kind === 'ope' ? (
                                        <>
                                            <PanelSection title="Pemohon dan organisasi">
                                                <dl className="grid gap-4 rounded-lg border bg-muted/20 p-4 text-sm sm:grid-cols-2 xl:grid-cols-3">
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Pemohon
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {work.requester_name ||
                                                                '—'}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Organisasi pemohon
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {
                                                                work
                                                                    .organization
                                                                    ?.plant_code
                                                            }{' '}
                                                            →{' '}
                                                            {
                                                                work
                                                                    .organization
                                                                    ?.division_name
                                                            }{' '}
                                                            →{' '}
                                                            {
                                                                work
                                                                    .organization
                                                                    ?.department_name
                                                            }
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Jenis OPE
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {work.ope_type_name ||
                                                                'Belum ditetapkan'}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Lokasi pekerjaan
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {work.location ||
                                                                '—'}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Tanggal permintaan
                                                        </dt>
                                                        <dd className="mt-1 font-medium tabular-nums">
                                                            {formatDate(
                                                                work.request_date,
                                                            )}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Tanggal kebutuhan
                                                        </dt>
                                                        <dd className="mt-1 font-medium tabular-nums">
                                                            {formatDate(
                                                                work.required_date,
                                                            )}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Prioritas
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {priorities.find(
                                                                ({ value }) =>
                                                                    value ===
                                                                    work.priority,
                                                            )?.label ??
                                                                work.priority ??
                                                                '—'}
                                                        </dd>
                                                    </div>
                                                </dl>
                                            </PanelSection>
                                            <PanelSection title="Uraian kebutuhan">
                                                <dl className="grid gap-3 md:grid-cols-2">
                                                    {[
                                                        [
                                                            'Latar belakang',
                                                            work.background,
                                                        ],
                                                        [
                                                            'Kondisi saat ini',
                                                            work.current_condition,
                                                        ],
                                                        [
                                                            'Kondisi yang diharapkan',
                                                            work.expected_condition,
                                                        ],
                                                    ].map(([label, value]) => (
                                                        <div
                                                            key={label}
                                                            className="min-w-0 rounded-lg border bg-background p-4 last:md:col-span-2"
                                                        >
                                                            <dt className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                                                {label}
                                                            </dt>
                                                            <dd className="mt-2 text-sm leading-6 break-words whitespace-pre-wrap">
                                                                {value ||
                                                                    'Belum diisi'}
                                                            </dd>
                                                        </div>
                                                    ))}
                                                </dl>
                                            </PanelSection>
                                        </>
                                    ) : (
                                        <>
                                            <p>
                                                Project Area:{' '}
                                                {work.organization
                                                    ? [
                                                          work.organization
                                                              ?.plant_code,
                                                          work.organization
                                                              .division_code,
                                                          work.organization
                                                              ?.department_name,
                                                      ].join(' → ')
                                                    : 'Belum diisi'}
                                            </p>
                                            <p>
                                                Lokasi:{' '}
                                                {work.location ?? 'Belum diisi'}
                                            </p>
                                            <p>
                                                Tahun Budget:{' '}
                                                {work.budget_year ??
                                                    'Belum diisi'}
                                            </p>
                                            <p>
                                                Klasifikasi:{' '}
                                                {work.classification?.toUpperCase() ??
                                                    'Belum diisi'}
                                            </p>
                                            <p>
                                                Target selesai:{' '}
                                                {formatDate(work.target_date)}
                                            </p>
                                            {work.background && (
                                                <p>
                                                    Latar belakang:{' '}
                                                    {work.background}
                                                </p>
                                            )}
                                            {work.current_condition && (
                                                <p>
                                                    Kondisi saat ini:{' '}
                                                    {work.current_condition}
                                                </p>
                                            )}
                                            {work.expected_condition && (
                                                <p>
                                                    Hasil diharapkan:{' '}
                                                    {work.expected_condition}
                                                </p>
                                            )}
                                            {work.scope && (
                                                <p>
                                                    Ruang lingkup: {work.scope}
                                                </p>
                                            )}
                                            {work.acceptance_criteria && (
                                                <p>
                                                    Kriteria penerimaan:{' '}
                                                    {work.acceptance_criteria}
                                                </p>
                                            )}
                                        </>
                                    )}
                                    <div id="tindakan-ope">
                                        <PanelSection
                                            title="Tindakan sesuai status dan akses"
                                            description="Tindakan yang tersedia mengikuti status permintaan dan kewenangan akun. Setiap perubahan status dicatat pada histori."
                                        >
                                            {kind === 'ope' &&
                                                client &&
                                                me.permissions.includes(
                                                    'ope.update_own',
                                                ) &&
                                                String(work.requester_id) ===
                                                    me.id &&
                                                ['draft', 'rejected'].includes(
                                                    work.approval_status,
                                                ) && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Batalkan permintaan"
                                                        submit={async (v) => {
                                                            if (
                                                                !window.confirm(
                                                                    'Batalkan OPE ini? Riwayat akan tetap tersimpan.',
                                                                )
                                                            )
                                                                throw new Error(
                                                                    'Pembatalan tidak dilanjutkan.',
                                                                );
                                                            await api(
                                                                `core/ope/${work.id}/actions/cancel-own`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                    reason: v.reason,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <Field
                                                            name="reason"
                                                            label="Alasan pembatalan"
                                                            multiline
                                                        />
                                                    </ActionForm>
                                                )}
                                            {work.return_request && (
                                                <div className="space-y-1 rounded-md border bg-muted/30 p-4 text-sm">
                                                    <p
                                                        role="status"
                                                        className="font-semibold"
                                                    >
                                                        Permintaan pengembalian
                                                        menunggu keputusan
                                                        Manager
                                                    </p>
                                                    <p className="wrap-anywhere">
                                                        {
                                                            work.return_request
                                                                .reason
                                                        }
                                                    </p>
                                                    <p className="text-muted-foreground">
                                                        {formatDateTime(
                                                            work.return_request
                                                                .created_at,
                                                        )}
                                                    </p>
                                                </div>
                                            )}
                                            {kind === 'ope' &&
                                                client &&
                                                !work.return_request &&
                                                me.permissions.includes(
                                                    'ope.view_own',
                                                ) &&
                                                String(work.requester_id) ===
                                                    me.id &&
                                                [
                                                    'submitted',
                                                    'resubmitted',
                                                    'under_review',
                                                ].includes(
                                                    work.approval_status,
                                                ) && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Minta pengembalian kepada Manager"
                                                        submit={async (v) => {
                                                            await api(
                                                                `core/ope/${work.id}/actions/request-return`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                    reason: v.reason,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <p className="text-sm text-muted-foreground">
                                                            Manager akan
                                                            meninjau permintaan
                                                            ini; status tidak
                                                            berubah otomatis.
                                                        </p>
                                                        <Field
                                                            name="reason"
                                                            label="Alasan meminta pengembalian"
                                                            multiline
                                                        />
                                                    </ActionForm>
                                                )}
                                            {kind === 'ope' &&
                                                !client &&
                                                activeWork &&
                                                ![
                                                    'completed',
                                                    'cancelled',
                                                ].includes(work.work_status) &&
                                                work.cancellation_request && (
                                                    <div
                                                        id="ope-cancellation"
                                                        tabIndex={-1}
                                                        ref={
                                                            focusApprovalTarget
                                                        }
                                                        className="space-y-3 rounded-md border bg-muted/30 p-4 text-sm"
                                                    >
                                                        <p className="font-semibold">
                                                            Pembatalan menunggu
                                                            keputusan Manager
                                                        </p>
                                                        <p>
                                                            Diajukan oleh{' '}
                                                            {work
                                                                .cancellation_request
                                                                .actor_name ||
                                                                `Pengguna #${work.cancellation_request.actor_id}`}{' '}
                                                            ·{' '}
                                                            {formatDateTime(
                                                                work
                                                                    .cancellation_request
                                                                    .created_at,
                                                            )}
                                                        </p>
                                                        <p className="whitespace-pre-wrap">
                                                            {
                                                                work
                                                                    .cancellation_request
                                                                    .reason
                                                            }
                                                        </p>
                                                        {manager &&
                                                            String(
                                                                work
                                                                    .cancellation_request
                                                                    .actor_id,
                                                            ) !== me.id && (
                                                                <ActionForm
                                                                    label="Catat keputusan pembatalan"
                                                                    submit={async (
                                                                        v,
                                                                    ) => {
                                                                        if (
                                                                            !window.confirm(
                                                                                `Lanjutkan keputusan: ${v.decision === 'approve-cancellation' ? 'setujui pembatalan' : 'tolak pembatalan'}?`,
                                                                            )
                                                                        )
                                                                            throw new Error(
                                                                                'Keputusan tidak dilanjutkan.',
                                                                            );
                                                                        await api(
                                                                            `core/ope/${work.id}/actions/${v.decision}`,
                                                                            'POST',
                                                                            {
                                                                                version:
                                                                                    work.version,
                                                                                reason: v.reason,
                                                                            },
                                                                        );
                                                                        fresh();
                                                                    }}
                                                                >
                                                                    <Field
                                                                        name="decision"
                                                                        label="Keputusan Manager"
                                                                        options={[
                                                                            {
                                                                                value: 'approve-cancellation',
                                                                                label: 'Setujui pembatalan',
                                                                            },
                                                                            {
                                                                                value: 'reject-cancellation',
                                                                                label: 'Tolak pembatalan',
                                                                            },
                                                                        ]}
                                                                    />
                                                                    <Field
                                                                        name="reason"
                                                                        label="Alasan keputusan resmi"
                                                                        multiline
                                                                    />
                                                                </ActionForm>
                                                            )}
                                                    </div>
                                                )}
                                            {kind === 'ope' &&
                                                !client &&
                                                activeWork &&
                                                ![
                                                    'completed',
                                                    'cancelled',
                                                ].includes(work.work_status) &&
                                                !work.cancellation_request &&
                                                !work.ope_revision &&
                                                isOpeLeader(me, work) && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Ajukan pembatalan kepada Manager"
                                                        submit={async (v) => {
                                                            if (
                                                                !window.confirm(
                                                                    'Ajukan pembatalan OPE kepada Manager? Pekerjaan tidak langsung dibatalkan.',
                                                                )
                                                            )
                                                                throw new Error(
                                                                    'Pengajuan tidak dilanjutkan.',
                                                                );
                                                            await api(
                                                                `core/ope/${work.id}/actions/request-cancellation`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                    reason: v.reason,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <p className="text-sm text-muted-foreground">
                                                            Pembatalan berlaku
                                                            setelah disetujui
                                                            Manager. Untuk akhir
                                                            tahun, pekerjaan
                                                            dapat dilanjutkan
                                                            pada tahun
                                                            berikutnya.
                                                        </p>
                                                        <Field
                                                            name="reason"
                                                            label="Alasan pengajuan pembatalan"
                                                            multiline
                                                        />
                                                    </ActionForm>
                                                )}
                                            {canEditWork && (
                                                <Button
                                                    variant="outline"
                                                    className="border-t"
                                                    onClick={() =>
                                                        setEditing(!editing)
                                                    }
                                                >
                                                    {editing
                                                        ? 'Tutup editor'
                                                        : kind === 'project'
                                                          ? activeWork
                                                              ? 'Usulkan revisi'
                                                              : 'Lengkapi detail Project'
                                                          : 'Ubah permintaan'}
                                                </Button>
                                            )}
                                            {editing &&
                                                canEditWork &&
                                                form(work)}
                                            {directDraft &&
                                                !projectPaused &&
                                                !work.draft_ready &&
                                                assignedLeader && (
                                                    <ActionForm
                                                        label="Siap ditinjau"
                                                        submit={async () => {
                                                            await api(
                                                                `core/project/${work.id}/actions/submit`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <p>
                                                            Kirim pemberitahuan
                                                            ke Manager setelah
                                                            detail lengkap.
                                                        </p>
                                                    </ActionForm>
                                                )}
                                            {directDraft &&
                                                !projectPaused &&
                                                manager &&
                                                !client && (
                                                    <ActionForm
                                                        label="Setujui Project"
                                                        submit={async () => {
                                                            await api(
                                                                `core/project/${work.id}/actions/approve`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <p>
                                                            Persetujuan
                                                            menerbitkan nomor
                                                            resmi dan menetapkan
                                                            Rev.1.
                                                        </p>
                                                    </ActionForm>
                                                )}
                                            {kind === 'project' &&
                                                manager &&
                                                !client &&
                                                options.project_drafts?.ready &&
                                                work.project_status !==
                                                    'cancelled' &&
                                                work.work_status !==
                                                    'completed' &&
                                                work.status !== 'closed' && (
                                                    <ActionForm
                                                        label="Simpan keputusan Project"
                                                        submit={async (
                                                            values,
                                                        ) => {
                                                            await api(
                                                                `core/project/${work.id}/actions/${values.action}`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                    reason: values.reason,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <Field
                                                            name="action"
                                                            label="Keputusan Project"
                                                            options={[
                                                                projectPaused
                                                                    ? {
                                                                          value: 'resume',
                                                                          label: 'Lanjutkan Project',
                                                                      }
                                                                    : {
                                                                          value: 'postpone',
                                                                          label: 'Tunda Project',
                                                                      },
                                                                ...(!activeWork
                                                                    ? [
                                                                          {
                                                                              value: 'cancel-draft',
                                                                              label: 'Batalkan Draft',
                                                                          },
                                                                      ]
                                                                    : []),
                                                            ]}
                                                        />
                                                        <Field
                                                            name="reason"
                                                            label="Alasan keputusan"
                                                            multiline
                                                        />
                                                    </ActionForm>
                                                )}
                                            {!directDraft &&
                                                !projectPaused &&
                                                [
                                                    'draft',
                                                    'revision_required',
                                                ].includes(
                                                    work.approval_status,
                                                ) &&
                                                me.permissions.includes(
                                                    kind === 'ope'
                                                        ? 'ope.submit'
                                                        : 'projects.create_draft',
                                                ) &&
                                                String(
                                                    work.requester_id ??
                                                        work.created_by,
                                                ) === me.id && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Ajukan kepada Manager"
                                                        submit={async () => {
                                                            await api(
                                                                `core/${kind}/${work.id}/actions/submit`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <p>
                                                            Pengajuan memerlukan
                                                            keputusan Manager
                                                            yang berbeda dari
                                                            pembuat/pengaju.
                                                        </p>
                                                    </ActionForm>
                                                )}
                                            {manager &&
                                                !client &&
                                                !projectPaused &&
                                                ![
                                                    'completed',
                                                    'cancelled',
                                                ].includes(work.work_status) &&
                                                (!activeWork ||
                                                    kind !== 'ope' ||
                                                    (!work.cancellation_request &&
                                                        !work.ope_revision &&
                                                        ![
                                                            'completed',
                                                            'cancelled',
                                                        ].includes(
                                                            work.work_status,
                                                        ))) &&
                                                [
                                                    'submitted',
                                                    'resubmitted',
                                                    'under_review',
                                                    'approved',
                                                ].includes(
                                                    work.approval_status,
                                                ) &&
                                                ((kind === 'project' &&
                                                    activeWork) ||
                                                    String(
                                                        work.requester_id ??
                                                            work.created_by,
                                                    ) !== me.id) && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Catat keputusan/penugasan"
                                                        submit={async (v) => {
                                                            await api(
                                                                `core/${kind}/${work.id}/actions/${v.action}`,
                                                                'POST',
                                                                {
                                                                    version:
                                                                        work.version,
                                                                    reason: v.reason,
                                                                    leader_id:
                                                                        v.leader_id ||
                                                                        null,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <label className="grid gap-1.5 text-sm font-medium">
                                                            Tindakan Manager *
                                                            <select
                                                                name="action"
                                                                required
                                                                value={
                                                                    managerAction
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setManagerAction(
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className="min-h-11 rounded-md border border-input bg-background px-3 font-normal sm:min-h-9"
                                                            >
                                                                <option value="">
                                                                    Pilih
                                                                    tindakan…
                                                                </option>
                                                                {activeWork ? (
                                                                    <option value="assign">
                                                                        Ganti
                                                                        Project
                                                                        Leader
                                                                    </option>
                                                                ) : (
                                                                    <>
                                                                        <option value="review">
                                                                            Mulai
                                                                            pemeriksaan
                                                                        </option>
                                                                        <option value="approve">
                                                                            Setujui
                                                                            dan
                                                                            tetapkan
                                                                            Leader
                                                                        </option>
                                                                        <option value="return">
                                                                            Kembalikan
                                                                            untuk
                                                                            perbaikan
                                                                        </option>
                                                                        <option value="reject">
                                                                            Tolak
                                                                            permintaan
                                                                        </option>
                                                                    </>
                                                                )}
                                                            </select>
                                                        </label>
                                                        {[
                                                            'approve',
                                                            'assign',
                                                        ].includes(
                                                            managerAction,
                                                        ) && (
                                                            <Field
                                                                name="leader_id"
                                                                label="Leader/PIC"
                                                                value={
                                                                    work.leader_id
                                                                }
                                                                options={options.people
                                                                    .filter(
                                                                        (p) =>
                                                                            p.roles.some(
                                                                                (
                                                                                    r,
                                                                                ) =>
                                                                                    [
                                                                                        'project_leader',
                                                                                        'engineering_manager',
                                                                                    ].includes(
                                                                                        r,
                                                                                    ),
                                                                            ),
                                                                    )
                                                                    .map(
                                                                        (
                                                                            p,
                                                                        ) => ({
                                                                            value: p.id,
                                                                            label: p.name,
                                                                        }),
                                                                    )}
                                                            />
                                                        )}
                                                        <Field
                                                            name="reason"
                                                            label="Alasan/catatan"
                                                            multiline
                                                            required={[
                                                                'return',
                                                                'reject',
                                                                'assign',
                                                            ].includes(
                                                                managerAction,
                                                            )}
                                                        />
                                                    </ActionForm>
                                                )}
                                            {!client &&
                                                !projectPaused &&
                                                activeWork &&
                                                ![
                                                    'cancelled',
                                                    'completed',
                                                ].includes(work.work_status) &&
                                                (manager ||
                                                    String(work.leader_id) ===
                                                        me.id) && (
                                                    <ActionForm
                                                        className="border-t pt-4"
                                                        label="Simpan status pelaksanaan"
                                                        submit={async (v) => {
                                                            await api(
                                                                `core/${kind}/${work.id}/actions/work-status`,
                                                                'POST',
                                                                {
                                                                    ...v,
                                                                    version:
                                                                        work.version,
                                                                },
                                                            );
                                                            fresh();
                                                        }}
                                                    >
                                                        <Field
                                                            name="work_status"
                                                            label="Status kerja"
                                                            value={
                                                                work.work_status
                                                            }
                                                            options={[
                                                                'planning',
                                                                'not_started',
                                                                'in_progress',
                                                                'on_hold',
                                                                'finishing',
                                                                'completed',
                                                            ].map((s) => ({
                                                                value: s,
                                                                label: states[
                                                                    s
                                                                ],
                                                            }))}
                                                        />
                                                        <Field
                                                            name="reason"
                                                            label="Alasan perubahan status"
                                                        />
                                                    </ActionForm>
                                                )}
                                        </PanelSection>
                                    </div>
                                </Panel>
                                {kind === 'project' && manager && !client && (
                                    <ProjectCancellation
                                        work={work}
                                        refresh={fresh}
                                    />
                                )}
                                {kind === 'ope' && (
                                    <div
                                        id="ope-revision"
                                        tabIndex={-1}
                                        ref={focusApprovalTarget}
                                    >
                                        <OpeRevision
                                            work={work}
                                            me={me}
                                            refresh={fresh}
                                        />
                                    </div>
                                )}
                                {kind === 'ope' &&
                                    canOperateRecord &&
                                    !client &&
                                    activeWork && (
                                        <Panel title="Penanggung jawab dan tim OPE">
                                            <PanelSection title="Akses tim">
                                                <dl className="grid gap-3 rounded-lg border bg-muted/20 p-4 text-sm sm:grid-cols-2">
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Leader / PIC
                                                        </dt>
                                                        <dd className="mt-1 font-medium">
                                                            {work.leader_name ||
                                                                'Belum ditetapkan'}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            Anggota aktif
                                                        </dt>
                                                        <dd className="mt-1 font-medium tabular-nums">
                                                            {
                                                                work.members.filter(
                                                                    (member) =>
                                                                        member.active,
                                                                ).length
                                                            }
                                                        </dd>
                                                    </div>
                                                </dl>
                                                {work.members.length === 0 ? (
                                                    <p className="mt-3 rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                                                        Belum ada anggota
                                                        tambahan.
                                                    </p>
                                                ) : (
                                                    <ul className="mt-3 divide-y rounded-md border">
                                                        {work.members.map(
                                                            (member) => (
                                                                <li
                                                                    key={
                                                                        member.id
                                                                    }
                                                                    className="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm"
                                                                >
                                                                    <span className="font-medium">
                                                                        {
                                                                            member.name
                                                                        }
                                                                    </span>
                                                                    <Badge
                                                                        variant={
                                                                            member.active
                                                                                ? 'secondary'
                                                                                : 'outline'
                                                                        }
                                                                    >
                                                                        {member.active
                                                                            ? 'Anggota aktif'
                                                                            : 'Akun nonaktif'}
                                                                    </Badge>
                                                                </li>
                                                            ),
                                                        )}
                                                    </ul>
                                                )}
                                            </PanelSection>
                                            {canOperateRecord &&
                                                String(work.leader_id) ===
                                                    me.id && (
                                                    <PanelSection
                                                        title="Ubah keanggotaan"
                                                        description="Perubahan penugasan dicatat dengan alasan. Akses fungsional Engineering Administration dan Engineering Analyst mengikuti role."
                                                    >
                                                        <ActionForm
                                                            label="Simpan penugasan anggota"
                                                            submit={async (
                                                                v,
                                                            ) => {
                                                                await api(
                                                                    `core/${kind}/${work.id}/members`,
                                                                    'POST',
                                                                    {
                                                                        ...v,
                                                                        active:
                                                                            v.active ===
                                                                            'true',
                                                                        version:
                                                                            work.version,
                                                                    },
                                                                );
                                                                fresh();
                                                            }}
                                                        >
                                                            <Field
                                                                name="user_id"
                                                                label="Anggota/Leader lain/petugas Engineering"
                                                                options={options.people.map(
                                                                    (p) => ({
                                                                        value: p.id,
                                                                        label: p.name,
                                                                    }),
                                                                )}
                                                            />
                                                            <Field
                                                                name="active"
                                                                label="Penugasan"
                                                                options={[
                                                                    {
                                                                        value: 'true',
                                                                        label: 'Tambahkan akses pekerjaan',
                                                                    },
                                                                    {
                                                                        value: 'false',
                                                                        label: 'Cabut akses pekerjaan',
                                                                    },
                                                                ]}
                                                            />
                                                            <Field
                                                                name="reason"
                                                                label="Alasan penugasan/perubahan"
                                                            />
                                                        </ActionForm>
                                                    </PanelSection>
                                                )}
                                        </Panel>
                                    )}
                                {kind === 'project' &&
                                    work.revisions?.length > 0 && (
                                        <div
                                            id="project-revisions"
                                            tabIndex={-1}
                                            ref={focusApprovalTarget}
                                            className="scroll-mt-24"
                                        >
                                            <ProjectRevisions
                                                work={work}
                                                me={me}
                                                refresh={fresh}
                                            />
                                        </div>
                                    )}
                                <Panel title="Histori status dan keputusan">
                                    <PanelSection
                                        title="Jejak perubahan"
                                        description={`Status saat ini: ${kind === 'project' ? projectStates[work.project_status ?? 'draft'] : (states[work.approval_status] ?? work.approval_status)} · Pelaksanaan: ${states[work.work_status] ?? work.work_status}`}
                                    >
                                        {work.history.length === 0 ? (
                                            <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                                Belum ada histori perubahan.
                                            </p>
                                        ) : (
                                            <ol className="ms-2 border-s">
                                                {work.history.map(
                                                    (event, index) => (
                                                        <li
                                                            key={`${event.version}-${event.event}-${event.created_at}`}
                                                            className="relative ms-5 border-b py-4 last:border-b-0"
                                                        >
                                                            <span
                                                                className={`absolute -start-[1.58rem] top-5 size-2.5 rounded-full ring-4 ring-card ${index === 0 ? 'bg-primary' : 'bg-muted-foreground/50'}`}
                                                                aria-hidden="true"
                                                            />
                                                            <article className="space-y-2">
                                                                <div className="flex flex-wrap items-center gap-2">
                                                                    <Badge
                                                                        variant={
                                                                            index ===
                                                                            0
                                                                                ? 'default'
                                                                                : 'secondary'
                                                                        }
                                                                    >
                                                                        {workEventNames[
                                                                            event
                                                                                .event
                                                                        ] ??
                                                                            event.event}
                                                                    </Badge>
                                                                    <span className="text-xs text-muted-foreground tabular-nums">
                                                                        Versi{' '}
                                                                        {
                                                                            event.version
                                                                        }
                                                                    </span>
                                                                    <time
                                                                        className="text-xs text-muted-foreground tabular-nums"
                                                                        dateTime={
                                                                            event.created_at
                                                                        }
                                                                    >
                                                                        {formatDateTime(
                                                                            event.created_at,
                                                                        )}
                                                                    </time>
                                                                </div>
                                                                <p className="text-sm">
                                                                    <span className="text-muted-foreground">
                                                                        Dilakukan
                                                                        oleh{' '}
                                                                    </span>
                                                                    <span className="font-medium">
                                                                        {event.actor_name ||
                                                                            `Pengguna #${event.actor_id}`}
                                                                    </span>
                                                                </p>
                                                                {event.approval_from &&
                                                                    event.approval_to && (
                                                                        <p className="text-sm">
                                                                            Persetujuan:{' '}
                                                                            {states[
                                                                                event
                                                                                    .approval_from
                                                                            ] ??
                                                                                event.approval_from}{' '}
                                                                            →{' '}
                                                                            {states[
                                                                                event
                                                                                    .approval_to
                                                                            ] ??
                                                                                event.approval_to}
                                                                        </p>
                                                                    )}
                                                                {event.work_from &&
                                                                    event.work_to && (
                                                                        <p className="text-sm">
                                                                            Pelaksanaan:{' '}
                                                                            {states[
                                                                                event
                                                                                    .work_from
                                                                            ] ??
                                                                                event.work_from}{' '}
                                                                            →{' '}
                                                                            {states[
                                                                                event
                                                                                    .work_to
                                                                            ] ??
                                                                                event.work_to}
                                                                        </p>
                                                                    )}
                                                                <p className="text-sm leading-6 break-words whitespace-pre-wrap">
                                                                    {event.reason ||
                                                                        'Tidak ada alasan atau catatan yang dicatat untuk perubahan ini.'}
                                                                </p>
                                                            </article>
                                                        </li>
                                                    ),
                                                )}
                                            </ol>
                                        )}
                                    </PanelSection>
                                </Panel>
                            </>
                        )}
                        {tab === 'planning' &&
                            !client &&
                            (work.kind === 'project' ? (
                                <>
                                    <ProjectTeam
                                        key={work.id}
                                        work={work}
                                        people={options.people}
                                        refresh={fresh}
                                        editable={
                                            !!work.team_ready &&
                                            canOperateRecord &&
                                            activeWork &&
                                            !projectPaused &&
                                            ![
                                                'completed',
                                                'cancelled',
                                            ].includes(work.work_status) &&
                                            String(work.leader_id) === me.id
                                        }
                                    />
                                    <ProjectPlanning
                                        key={work.id}
                                        work={work}
                                        options={options}
                                        refresh={fresh}
                                    />
                                </>
                            ) : (
                                <Planning
                                    key={work.id}
                                    work={work}
                                    options={options}
                                    refresh={fresh}
                                    me={me}
                                />
                            ))}
                        {tab === 'budget' && kind === 'project' && (
                            <Budgets
                                key={work.id}
                                work={work}
                                me={me}
                                refresh={fresh}
                            />
                        )}
                        {['rab', 'materials'].includes(tab) &&
                            kind === 'project' && (
                                <Materials
                                    key={`${work.id}:${tab}:${params.get('year') ?? ''}:${params.get('spp') ?? ''}`}
                                    requestedYear={params.get('year')}
                                    requestedSpp={params.get('spp')}
                                    section={
                                        tab === 'rab' ? 'rab' : 'materials'
                                    }
                                    work={work}
                                    me={me}
                                    refresh={fresh}
                                />
                            )}
                        {tab === 'materials' &&
                            kind === 'project' &&
                            !client && (
                                <ManualProcurement
                                    key={work.id}
                                    work={work}
                                    me={me}
                                />
                            )}
                        {tab === 'documents' && (
                            <ProjectDocuments
                                key={work.id}
                                work={work}
                                me={me}
                                options={options}
                                refresh={fresh}
                                url={url}
                            />
                        )}
                    </>
                )}
            </WorkShell>
        </>
    );
}
