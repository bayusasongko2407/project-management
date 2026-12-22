import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import type { Work } from './types';
import {
    ActionForm,
    Field,
    formatDate,
    Panel,
    PanelSection,
    priorities,
} from './ui';

const labels: Record<string, string> = {
    title: 'Judul',
    background: 'Latar belakang',
    current_condition: 'Kondisi saat ini',
    expected_condition: 'Kondisi yang diharapkan',
    location: 'Lokasi',
    priority: 'Prioritas',
    required_date: 'Tanggal kebutuhan Client',
    target_date: 'Target Engineering',
    scope: 'Ruang lingkup',
    specification: 'Spesifikasi',
};

export function isOpeLeader(me: Me, work: Work): boolean {
    return (
        !me.roles.includes('client') &&
        me.roles.some(
            (role) =>
                role === 'project_leader' || role === 'engineering_manager',
        ) &&
        me.permissions.includes('ope.view_assigned') &&
        String(work.leader_id) === me.id
    );
}

export default function OpeRevision({
    work,
    me,
    refresh,
}: {
    work: Work;
    me: Me;
    refresh: () => void;
}) {
    const client = me.roles.includes('client');
    const leader = isOpeLeader(me, work);
    const manager =
        !client &&
        me.roles.includes('engineering_manager') &&
        me.permissions.includes('ope.review');
    const revision = work.ope_revision;
    if (
        work.approval_status !== 'approved' ||
        ['cancelled', 'completed'].includes(work.work_status)
    )
        return null;
    if (!work.ope_revision_ready)
        return !client && (leader || manager) ? (
            <Panel title="Target dan revisi">
                <p className="text-sm text-muted-foreground">
                    Target dan revisi belum tersedia karena pembaruan database
                    belum diterapkan.
                </p>
            </Panel>
        ) : null;
    if (!revision && !leader && !work.target_date) return null;
    return (
        <Panel title="Target dan revisi OPE">
            {leader && !work.cancellation_request && (
                <PanelSection
                    title="Pembaruan untuk Client"
                    description="Tuliskan informasi ringkas yang boleh dilihat Client; catatan internal tidak boleh dimasukkan."
                >
                    <ActionForm
                        label="Kirim pembaruan"
                        submit={async (v) => {
                            await api(
                                `core/ope/${work.id}/actions/progress-update`,
                                'POST',
                                { version: work.version, reason: v.reason },
                            );
                            refresh();
                        }}
                    >
                        <Field
                            name="reason"
                            label="Pembaruan yang terlihat Client"
                            multiline
                        />
                    </ActionForm>
                </PanelSection>
            )}
            {leader && !work.cancellation_request && (
                <PanelSection
                    title="Evaluasi kelanjutan pekerjaan"
                    description="OPE tidak dibatalkan secara otomatis pada akhir tahun."
                >
                    <ActionForm
                        label="Catat carry over"
                        submit={async (v) => {
                            await api(
                                `core/ope/${work.id}/actions/carry-over`,
                                'POST',
                                { version: work.version, reason: v.reason },
                            );
                            refresh();
                        }}
                    >
                        <p className="text-sm text-muted-foreground">
                            Pekerjaan dilanjutkan pada OPE yang sama. Perubahan
                            target memerlukan revisi.
                        </p>
                        <Field
                            name="reason"
                            label="Catatan evaluasi"
                            multiline
                        />
                    </ActionForm>
                </PanelSection>
            )}
            <PanelSection
                title="Target penyelesaian Engineering"
                description="Target Engineering berbeda dari tanggal kebutuhan Client."
            >
                <p className="text-sm font-medium">
                    {work.target_date
                        ? formatDate(work.target_date)
                        : 'Belum ditetapkan'}
                </p>
                {leader &&
                    !work.target_date &&
                    !revision &&
                    !work.cancellation_request && (
                        <ActionForm
                            label="Tetapkan target awal"
                            submit={async (v) => {
                                await api(
                                    `core/ope/${work.id}/actions/set-target`,
                                    'POST',
                                    {
                                        version: work.version,
                                        target_date: v.target_date,
                                        reason: v.reason,
                                    },
                                );
                                refresh();
                            }}
                        >
                            <Field
                                name="target_date"
                                type="date"
                                label="Target penyelesaian Engineering"
                            />
                            <Field name="reason" label="Alasan target" />
                        </ActionForm>
                    )}
            </PanelSection>
            {revision && (
                <PanelSection
                    title={
                        revision.stage === 'manager'
                            ? 'Revisi menunggu Manager'
                            : 'Revisi menunggu Client'
                    }
                    description="Nilai lama tetap berlaku sampai Manager dan Client menyetujui."
                >
                    <p className="text-sm">
                        Alasan pengajuan: {revision.proposal.proposal_reason}
                    </p>
                    <dl className="divide-y rounded-md border text-sm">
                        {Object.entries(revision.proposal.after)
                            .filter(
                                ([key, value]) =>
                                    String(value ?? '') !==
                                    String(revision.proposal.before[key] ?? ''),
                            )
                            .map(([key, value]) => (
                                <div
                                    key={key}
                                    className="grid gap-2 p-3 sm:grid-cols-3"
                                >
                                    <dt className="font-medium">
                                        {labels[key] ?? key}
                                    </dt>
                                    <dd className="break-words">
                                        <span className="block text-xs text-muted-foreground">
                                            Saat ini
                                        </span>
                                        {revision.proposal.before[key] || '—'}
                                    </dd>
                                    <dd className="break-words">
                                        <span className="block text-xs text-muted-foreground">
                                            Diusulkan
                                        </span>
                                        {value || '—'}
                                    </dd>
                                </div>
                            ))}
                    </dl>
                    {((revision.stage === 'manager' &&
                        manager &&
                        String(revision.proposal.proposed_by) !== me.id) ||
                        (revision.stage === 'client' &&
                            client &&
                            String(work.requester_id) === me.id)) && (
                        <ActionForm
                            label="Catat keputusan revisi"
                            submit={async (v) => {
                                if (
                                    !window.confirm(
                                        'Simpan keputusan revisi ini?',
                                    )
                                )
                                    throw new Error(
                                        'Keputusan tidak dilanjutkan.',
                                    );
                                const action =
                                    v.decision === 'approve'
                                        ? revision.stage === 'manager'
                                            ? 'revision-manager-approve'
                                            : 'revision-client-approve'
                                        : 'revision-reject';
                                await api(
                                    `core/ope/${work.id}/actions/${action}`,
                                    'POST',
                                    { version: work.version, reason: v.reason },
                                );
                                refresh();
                            }}
                        >
                            <Field
                                name="decision"
                                label="Keputusan"
                                options={[
                                    {
                                        value: 'approve',
                                        label: 'Setujui revisi',
                                    },
                                    { value: 'reject', label: 'Tolak revisi' },
                                ]}
                            />
                            <Field
                                name="reason"
                                label="Alasan keputusan resmi"
                                multiline
                            />
                        </ActionForm>
                    )}
                </PanelSection>
            )}
            {leader && !revision && !work.cancellation_request && (
                <PanelSection
                    title="Ajukan revisi"
                    description="Manager meninjau lebih dahulu; perubahan berlaku setelah Client menyetujui."
                >
                    <ActionForm
                        label="Ajukan revisi kepada Manager"
                        submit={async (v) => {
                            const { reason, target_date, ...values } = v;
                            await api(
                                `core/ope/${work.id}/actions/revision-propose`,
                                'POST',
                                {
                                    ...values,
                                    ...(target_date ? { target_date } : {}),
                                    version: work.version,
                                    reason,
                                },
                            );
                            refresh();
                        }}
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                name="title"
                                label="Judul"
                                value={work.title}
                            />
                            <Field
                                name="location"
                                label="Lokasi"
                                value={work.location}
                            />
                            <Field
                                name="priority"
                                label="Prioritas"
                                options={priorities}
                                value={work.priority}
                            />
                            <Field
                                name="required_date"
                                type="date"
                                label="Tanggal kebutuhan Client"
                                value={work.required_date}
                            />
                            {work.target_date && (
                                <Field
                                    name="target_date"
                                    type="date"
                                    label="Target Engineering"
                                    value={work.target_date}
                                    required={false}
                                />
                            )}
                            <Field
                                name="scope"
                                label="Ruang lingkup"
                                value={work.scope}
                                multiline
                                required={false}
                            />
                            <Field
                                name="specification"
                                label="Spesifikasi"
                                value={work.specification}
                                multiline
                                required={false}
                            />
                            <Field
                                name="background"
                                label="Latar belakang"
                                value={work.background}
                                multiline
                            />
                            <Field
                                name="current_condition"
                                label="Kondisi saat ini"
                                value={work.current_condition}
                                multiline
                            />
                            <Field
                                name="expected_condition"
                                label="Kondisi yang diharapkan"
                                value={work.expected_condition}
                                multiline
                            />
                        </div>
                        <Field name="reason" label="Alasan revisi" multiline />
                    </ActionForm>
                </PanelSection>
            )}
        </Panel>
    );
}
