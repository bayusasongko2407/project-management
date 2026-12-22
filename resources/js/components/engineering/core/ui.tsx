import { useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { ErrorNotice } from '@/components/ui/feedback';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    FormField,
    ValidatedForm,
} from '@/components/engineering/workspace/form';

export function ActionForm({
    children,
    submit,
    preview,
    label = 'Simpan',
    className = '',
    stickyActions = false,
    canSubmit = true,
    hideActions = false,
}: {
    children: ReactNode;
    submit: (
        values: Record<string, string>,
        form: HTMLFormElement,
    ) => Promise<void | string>;
    preview?: {
        label: string;
        run: (values: Record<string, string>) => Promise<string>;
    };
    label?: string;
    className?: string;
    stickyActions?: boolean;
    canSubmit?: boolean;
    hideActions?: boolean;
}) {
    const lock = useRef(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [message, setMessage] = useState('');
    async function send(e: FormEvent<HTMLFormElement>) {
        e.preventDefault();
        if (lock.current || hideActions) return;
        const form = e.currentTarget;
        const isPreview =
            (e.nativeEvent as SubmitEvent).submitter?.getAttribute('value') ===
            'preview';
        lock.current = true;
        setBusy(true);
        setError('');
        setMessage('');
        try {
            const values = Object.fromEntries(
                Array.from(new FormData(form).entries()).map(([key, value]) => [
                    key,
                    typeof value === 'string' ? value : '',
                ]),
            );
            const result =
                isPreview && preview
                    ? await preview.run(values)
                    : await submit(values, form);
            setMessage(result ?? 'Perubahan tersimpan.');
        } catch (cause) {
            setError(
                cause instanceof Error ? cause.message : 'Permintaan gagal.',
            );
        } finally {
            lock.current = false;
            setBusy(false);
        }
    }
    return (
        <ValidatedForm
            onSubmit={send}
            onChange={preview ? () => setMessage('') : undefined}
            aria-busy={busy}
            className={`space-y-3 ${className}`}
        >
            <fieldset disabled={busy} className="min-w-0 space-y-4">
                {children}
                {!hideActions && (
                    <div
                        className={`flex flex-wrap gap-2 ${stickyActions ? 'sticky bottom-0 z-10 border-t bg-background py-2' : ''}`}
                    >
                        <Button type="submit" disabled={!canSubmit}>
                            {busy
                                ? preview
                                    ? 'Memproses…'
                                    : 'Menyimpan…'
                                : label}
                        </Button>
                        {preview && (
                            <Button
                                type="submit"
                                value="preview"
                                formNoValidate
                                variant="outline"
                            >
                                {preview.label}
                            </Button>
                        )}
                    </div>
                )}
            </fieldset>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {message && (
                <p role="status" className="status-pill status-good">
                    {message}
                </p>
            )}
        </ValidatedForm>
    );
}
export function Field({
    label,
    name,
    value,
    type = 'text',
    required = true,
    options,
    onOptionChange,
    multiline = false,
    min,
    max,
    step,
    hideLabel = false,
    readOnly = false,
    inputClassName,
}: {
    label: string;
    hideLabel?: boolean;
    readOnly?: boolean;
    inputClassName?: string;
    name: string;
    value?: string | number | null;
    type?: string;
    required?: boolean;
    options?: { value: string; label: string }[];
    onOptionChange?: (value: string) => void;
    multiline?: boolean;
    min?: string | number;
    max?: string | number;
    step?: string;
}) {
    return (
        <FormField
            label={`${label}${required ? ' *' : ''}`}
            hideLabel={hideLabel}
        >
            {options ? (
                <select
                    name={name}
                    required={required}
                    defaultValue={value ?? ''}
                    onChange={
                        onOptionChange
                            ? (event) => onOptionChange(event.target.value)
                            : undefined
                    }
                    className={`min-h-11 w-full min-w-0 rounded-md border border-input bg-background px-2 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0 ${inputClassName ?? ''}`}
                >
                    <option value="">Pilih…</option>
                    {options.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            ) : multiline ? (
                <textarea
                    name={name}
                    required={required}
                    defaultValue={value ?? ''}
                    rows={3}
                    className={`min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none ${inputClassName ?? ''}`}
                />
            ) : (
                <Input
                    className={`w-full font-normal ${inputClassName ?? ''}`}
                    name={name}
                    type={type}
                    readOnly={readOnly}
                    required={required}
                    defaultValue={value ?? ''}
                    min={min}
                    max={max}
                    step={step}
                />
            )}
        </FormField>
    );
}
export function Panel({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="min-w-0 overflow-hidden rounded-lg border bg-card text-card-foreground shadow-xs">
            <header className="border-b border-border bg-muted/45 px-4 py-4 sm:px-6">
                <h2 className="text-base font-semibold tracking-tight sm:text-lg">
                    {title}
                </h2>
                {description && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </header>
            <div className="min-w-0 space-y-5 p-4 sm:p-6">{children}</div>
        </section>
    );
}
export function PanelSection({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="min-w-0 space-y-3 border-t border-border pt-5 first:border-t-0 first:pt-0">
            <header className="space-y-1">
                <h3 className="text-sm font-semibold">{title}</h3>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </header>
            {children}
        </section>
    );
}
export const roles: Record<string, string> = {
    administrator: 'Administrator',
    engineering_manager: 'Engineering Manager',
    project_leader: 'Project Leader',
    project_member: 'Project Member',
    engineering_administration: 'Engineering Administration',
    engineering_fixed_asset: 'Engineering Fixed Asset',
    engineering_analyst: 'Engineering Analyst',
    client: 'Client',
};
export const workEventNames: Record<string, string> = {
    'draft-ready': 'Draft siap ditinjau',
    postpone: 'Project ditunda',
    resume: 'Project dilanjutkan',
    'cancel-draft': 'Draft Project dibatalkan',
    created: 'Dibuat',
    updated: 'Diubah',
    submit: 'Diajukan',
    review: 'Diperiksa',
    approve: 'Disetujui',
    return: 'Dikembalikan',
    reject: 'Ditolak',
    assign: 'Leader diganti',
    'work-status': 'Status kerja diubah',
    'cancel-own': 'Permintaan dibatalkan oleh Client',
    'request-return': 'Client meminta pengembalian',
    'request-cancellation': 'Pembatalan diajukan Leader',
    'approve-cancellation': 'Pembatalan disetujui Manager',
    'reject-cancellation': 'Pembatalan ditolak Manager',
    'set-target': 'Target Engineering ditetapkan',
    'revision-propose': 'Revisi diajukan Leader',
    'revision-manager-approve': 'Revisi disetujui Manager',
    'revision-client-approve': 'Revisi disetujui Client dan berlaku',
    'revision-reject': 'Revisi ditolak',
    'carry-over': 'Pekerjaan dilanjutkan',
    'progress-update': 'Pembaruan untuk Client',
    member_assigned: 'Anggota ditambahkan',
    member_revoked: 'Akses anggota dicabut',
    project_team_add: 'Anggota Project ditambahkan',
    project_team_category: 'Kategori KPI anggota diperbarui',
    project_team_activate: 'Keanggotaan Project diaktifkan',
    project_team_deactivate: 'Keanggotaan Project dinonaktifkan',
    project_team_remove: 'Anggota dikeluarkan dari tim Project',
    revision_proposed: 'Revisi mayor diajukan',
    revision_decided: 'Keputusan revisi mayor dicatat',
};
export function noticeEventName(event: string, relatedType?: string | null) {
    const labels: Record<string, string> = {
        budget_proposed: 'Alokasi Budget diajukan',
        budget_recommend: 'Alokasi direkomendasikan',
        budget_approve: 'Alokasi disetujui',
        budget_return: 'Alokasi dikembalikan',
        recorded: 'Dokumen SPP dicatat',
        corrected: 'Dokumen SPP dikoreksi',
        handoff: 'Handoff SPP tercatat',
        cancel: 'Pembatalan SPP tercatat',
        plan_saved: 'Rencana disimpan',
        task_report: 'Progres tugas dilaporkan',
        task_verified: 'Progres tugas diverifikasi',
        task_returned: 'Progres tugas dikembalikan',
        item_saved: 'Kebutuhan material disimpan',
        impact_resolved: 'Dampak revisi diselesaikan',
        revision_returned: 'Revisi kebutuhan dikembalikan',
        process_start: 'Proses SPP dimulai',
        process_cancel: 'Proses SPP dibatalkan',
        work_file_uploaded: 'Lampiran diunggah',
        work_file_downloaded: 'Lampiran diunduh',
        configure_numbering: 'Konfigurasi penomoran diperbarui',
        configure_organization: 'Master organisasi diperbarui',
        master_import_applied: 'Impor master diterapkan',
        configure_material_units: 'Master satuan material diperbarui',
        configure_project_summary_template:
            'Versi template PDF Project diterbitkan',
        settings_reason: 'Alasan perubahan konfigurasi',
    };
    if (
        relatedType === 'external_spp' &&
        ['approve', 'return', 'reject'].includes(event)
    )
        return `SPP · ${workEventNames[event]}`;
    return labels[event] ?? workEventNames[event] ?? event.replaceAll('_', ' ');
}
export const states: Record<string, string> = {
    draft: 'Draf',
    submitted: 'Diajukan',
    resubmitted: 'Diajukan kembali',
    under_review: 'Dalam pemeriksaan',
    revision_required: 'Perlu perbaikan',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    planning: 'Perencanaan',
    not_started: 'Belum dimulai',
    in_progress: 'Dalam pengerjaan',
    on_hold: 'Ditunda',
    finishing: 'Dalam penyelesaian',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
    recommended: 'Direkomendasikan',
    returned: 'Dikembalikan',
    recorded: 'Tercatat',
    awaiting_impact: 'Menunggu pemeriksaan dampak',
    active: 'Aktif',
    awaiting_review: 'Menunggu verifikasi',
    todo: 'Belum dikerjakan',
    done: 'Selesai terverifikasi',
};
export const projectStates = {
    draft: 'Draft',
    approved: 'Disetujui',
    postponed: 'Ditunda',
    cancelled: 'Batal',
};
export const priorities = [
    { value: 'low', label: 'Rendah' },
    { value: 'normal', label: 'Normal' },
    { value: 'high', label: 'Tinggi' },
    { value: 'urgent', label: 'Mendesak' },
];
export const day = () =>
    new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());

export function formatDate(value?: string | null) {
    if (!value) return '—';
    const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? new Date(`${value}T12:00:00+07:00`)
        : new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

export function formatDateTime(value?: string | null) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}
