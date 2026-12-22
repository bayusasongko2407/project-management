import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { ErrorNotice } from '@/components/ui/feedback';
import type { Org, Work } from './types';
import {
    ActionForm,
    Field,
    formatDate,
    formatDateTime,
    Panel,
    states,
} from './ui';

const fieldLabels: Record<string, string> = {
    name: 'Nama Project',
    budget_year: 'Tahun Budget',
    area_department_id: 'ID departemen tujuan',
    location: 'Lokasi pekerjaan',
    classification: 'Klasifikasi',
    target_date: 'Target selesai',
    scope: 'Ruang lingkup',
    acceptance_criteria: 'Kriteria penerimaan',
    department: 'Departemen tujuan',
    organization: 'Area tujuan Project',
};

function displayValue(field: string, value: string | number | null) {
    if (value === null || value === '') return '—';
    if (field === 'target_date') return formatDate(String(value));
    if (field === 'classification') return String(value).toUpperCase();
    if (field === 'organization') {
        try {
            const org = JSON.parse(String(value)) as Org;
            return [
                org.plant_code,
                org.division_code,
                org.department_name,
            ].join(' → ');
        } catch {
            return String(value);
        }
    }
    return String(value);
}

export default function ProjectRevisions({
    work,
    me,
    refresh,
}: {
    work: Work;
    me: Me;
    refresh: () => void;
}) {
    if (!work.revisions?.length) return null;
    const manager =
        me.roles.includes('engineering_manager') &&
        !me.roles.includes('client') &&
        me.permissions.includes('projects.approve');
    const active =
        work.approval_status === 'approved' &&
        work.project_status !== 'postponed' &&
        !['completed', 'cancelled'].includes(work.work_status);

    return (
        <Panel title="Revisi Project">
            {work.revisions.map((revision) => {
                const pending = revision.status === 'pending';
                const conflict = revision.changes.some(
                    (change) => change.conflict,
                );
                const own = String(revision.created_by) === me.id;
                return (
                    <article
                        key={revision.id}
                        className="space-y-4 border-b pb-5 last:border-b-0 last:pb-0"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h3 className="text-sm font-semibold">
                                {revision.proposed_revision
                                    ? `Rev.${revision.proposed_revision} · `
                                    : ''}
                                {revision.proposer_name ?? 'Engineering'} ·{' '}
                                {formatDateTime(revision.created_at)}
                            </h3>
                            <Badge variant="secondary">
                                {pending
                                    ? 'Menunggu keputusan'
                                    : (states[revision.status] ??
                                      revision.status)}
                            </Badge>
                        </div>
                        <p className="text-sm wrap-anywhere whitespace-pre-wrap">
                            {revision.reason}
                        </p>
                        {revision.changes.length > 0 && (
                            <dl className="divide-y rounded-md border text-sm">
                                {revision.changes.map((change) => (
                                    <div
                                        key={change.field}
                                        className="grid min-w-0 gap-2 p-3 sm:grid-cols-3"
                                    >
                                        <dt className="font-medium">
                                            {fieldLabels[change.field] ??
                                                change.field}
                                        </dt>
                                        <dd className="min-w-0 wrap-anywhere whitespace-pre-wrap">
                                            <span className="block text-xs text-muted-foreground">
                                                Sebelum usulan
                                            </span>
                                            {displayValue(
                                                change.field,
                                                change.before,
                                            )}
                                            {change.conflict && (
                                                <span className="mt-2 block text-destructive">
                                                    Header aktif:{' '}
                                                    {displayValue(
                                                        change.field,
                                                        change.current,
                                                    )}
                                                </span>
                                            )}
                                        </dd>
                                        <dd className="min-w-0 wrap-anywhere whitespace-pre-wrap">
                                            <span className="block text-xs text-muted-foreground">
                                                Diusulkan
                                            </span>
                                            {displayValue(
                                                change.field,
                                                change.after,
                                            )}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                        {pending && conflict && (
                            <ErrorNotice>
                                Nilai header aktif berubah sejak usulan dibuat.
                                Kembalikan usulan agar perubahan dapat diajukan
                                kembali berdasarkan nilai terbaru.
                            </ErrorNotice>
                        )}
                        {pending && !conflict && (
                            <p className="text-sm text-muted-foreground">
                                Perubahan usulan berlaku setelah Manager lain
                                menyetujui.
                            </p>
                        )}
                        {!pending && revision.decision_reason && (
                            <div className="space-y-1 text-sm">
                                <p className="font-medium">
                                    Keputusan{' '}
                                    {revision.reviewer_name ?? 'Manager'}
                                </p>
                                <p className="wrap-anywhere whitespace-pre-wrap">
                                    {revision.decision_reason}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {formatDateTime(revision.updated_at)}
                                </p>
                            </div>
                        )}
                        {manager && active && pending && own && (
                            <p className="text-sm text-muted-foreground">
                                Menunggu keputusan Manager lain karena Anda
                                pengaju revisi.
                            </p>
                        )}
                        {manager && active && pending && !own && (
                            <ActionForm
                                key={`${revision.id}-${revision.version}-${work.version}`}
                                label="Putuskan usulan revisi"
                                submit={async (values) => {
                                    await api(
                                        `core/project/${work.id}/revisions/${revision.id}/decision`,
                                        'POST',
                                        {
                                            accept: values.accept === 'true',
                                            reason: values.reason,
                                            version: revision.version,
                                            project_version: work.version,
                                        },
                                    );
                                    refresh();
                                }}
                            >
                                <Field
                                    name="accept"
                                    label="Keputusan revisi"
                                    options={[
                                        ...(!conflict
                                            ? [
                                                  {
                                                      value: 'true',
                                                      label: 'Setujui',
                                                  },
                                              ]
                                            : []),
                                        { value: 'false', label: 'Kembalikan' },
                                    ]}
                                />
                                <Field
                                    name="reason"
                                    label="Alasan keputusan"
                                    multiline
                                />
                            </ActionForm>
                        )}
                    </article>
                );
            })}
        </Panel>
    );
}
