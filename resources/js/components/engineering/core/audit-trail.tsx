import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me, Meta } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { formatDateTime, noticeEventName, Panel, states } from './ui';
import { useWorkspaceQuery, queryPage } from './workspace-query';

type Event = {
    id: string;
    action: string;
    actor: { id: string; name: string | null };
    subject_type: string;
    subject_id: string;
    version: number | null;
    created_at: string;
    request_id: string | null;
    account?: { id: string; name: string | null } | null;
    related_type?: string | null;
    category?: 'workflow' | 'bast';
    reason?: string | null;
    status_change?: { from: string; to: string } | null;
    work_status_change?: { from: string; to: string } | null;
    role_change?: { from: string[]; to: string[] } | null;
    assignment?: {
        from: number | null;
        to: number | null;
        from_name?: string | null;
        to_name?: string | null;
    } | null;
    member_id?: number | null;
    detail?: {
        before?: Record<string, string | number | boolean | null> | null;
        after?: Record<string, string | number | boolean | null>;
        definition?: Record<string, string | number | boolean | null>;
        kind?: string;
        effective_at?: string;
        key?: string;
    } | null;
};

const detailLabels: Record<string, string> = {
    code: 'Kode',
    name: 'Nama',
    active: 'Aktif',
    budget_prefix: 'Kode Budget',
    plant_id: 'Plant',
    division_id: 'Divisi',
    format: 'Format nomor',
    scope: 'Cakupan urutan',
    digits: 'Digit',
    start: 'Nomor awal',
};
const detailValue = (value: string | number | boolean | null | undefined) =>
    typeof value === 'boolean' ? (value ? 'Ya' : 'Tidak') : (value ?? '—');

const subjects: Record<string, string> = {
    user: 'Akun',
    plants: 'Plant',
    divisions: 'Divisi',
    departments: 'Departemen',
    number_config: 'Penomoran',
    settings: 'Konfigurasi',
    ope: 'OPE',
    project: 'Project',
    client_request: 'Permintaan (historis)',
};

export default function AuditTrail({ me }: { me: Me }) {
    const canSystem =
        me.roles.includes('administrator') &&
        me.permissions.includes('audit.system.view');
    const canBusiness =
        !!me.business_monitor || me.permissions.includes('audit.business.view');
    const { params, change } = useWorkspaceQuery();
    const mode =
        params.get('mode') === 'business' && canBusiness
            ? 'business'
            : canSystem
              ? 'system'
              : 'business';
    const choices =
        mode === 'system'
            ? [
                  'user',
                  'plants',
                  'divisions',
                  'departments',
                  'number_config',
                  'settings',
              ]
            : ['ope', 'project', 'client_request'];
    const requestedSubject = params.get('subject') ?? 'all';
    const subject = choices.includes(requestedSubject)
        ? requestedSubject
        : 'all';
    const requestedCategory = params.get('category') ?? 'all';
    const category = ['workflow', 'bast'].includes(requestedCategory)
        ? requestedCategory
        : 'all';
    const page = queryPage(params);
    const selection = params.get('event');
    const [retry, setRetry] = useState(0);
    const key = `${mode}:${subject}:${category}:${page}:${retry}`;
    const [loadedKey, setLoadedKey] = useState('');
    const [events, setEvents] = useState<Event[]>([]);
    const [meta, setMeta] = useState<Meta>();
    const [busy, setLoading] = useState(true);
    const loading = busy || loadedKey !== key;
    const [error, setError] = useState('');
    useEffect(() => {
        let live = true;
        setLoading(true);
        setError('');
        const query = new URLSearchParams({ page: String(page) });
        if (mode === 'system' || subject !== 'all')
            query.set('subject_type', subject);
        if (mode === 'business' && category !== 'all')
            query.set('category', category);
        api<Event[]>(`audit/${mode}?${query}`)
            .then((result) => {
                if (live) {
                    setEvents(result.data);
                    setMeta(result.meta);
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            })
            .finally(() => {
                if (live) {
                    setLoading(false);
                    setLoadedKey(key);
                }
            });
        return () => {
            live = false;
        };
    }, [mode, subject, category, page, key]);
    const selectClass =
        'min-h-11 rounded-md border border-input bg-background px-3';
    return (
        <Panel title={mode === 'system' ? 'Audit sistem' : 'Audit bisnis'}>
            <div className="flex flex-wrap gap-3 text-sm">
                {canSystem && canBusiness && (
                    <label className="flex flex-col gap-1">
                        Jenis audit
                        <select
                            className={selectClass}
                            value={mode}
                            onChange={(e) => {
                                change({
                                    mode: e.target.value,
                                    subject: null,
                                    category: null,
                                    page: 1,
                                    event: null,
                                });
                            }}
                        >
                            <option value="system">Sistem</option>
                            <option value="business">Bisnis</option>
                        </select>
                    </label>
                )}
                <label className="flex flex-col gap-1">
                    Objek
                    <select
                        className={selectClass}
                        value={subject}
                        onChange={(e) => {
                            change({
                                subject: e.target.value,
                                page: 1,
                                event: null,
                            });
                        }}
                    >
                        <option value="all">Semua objek</option>
                        {choices.map((key) => (
                            <option key={key} value={key}>
                                {subjects[key]}
                            </option>
                        ))}
                    </select>
                </label>
                {mode === 'business' && (
                    <label className="flex flex-col gap-1">
                        Riwayat
                        <select
                            className={selectClass}
                            value={category}
                            onChange={(e) => {
                                change({
                                    category: e.target.value,
                                    page: 1,
                                    event: null,
                                });
                            }}
                        >
                            <option value="all">Semua riwayat</option>
                            <option value="workflow">
                                Pekerjaan dan keputusan
                            </option>
                            <option value="bast">BAST</option>
                        </select>
                    </label>
                )}
            </div>
            {loading && <LoadingNotice>Memuat jejak audit…</LoadingNotice>}
            {error && !loading && (
                <div className="space-y-2">
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => setRetry((n) => n + 1)}
                    >
                        Coba lagi
                    </Button>
                </div>
            )}
            {!loading && !error && !events.length && (
                <EmptyNotice>Belum ada riwayat pada filter ini.</EmptyNotice>
            )}
            {!loading && !error && events.length > 0 && (
                <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <div
                        className="min-w-0 overflow-x-auto rounded-md border"
                        tabIndex={0}
                        aria-label="Daftar jejak audit"
                    >
                        <table className="w-full min-w-[440px] text-sm">
                            <thead>
                                <tr>
                                    {['Tindakan / Objek', 'Aktor', 'Waktu'].map(
                                        (title) => (
                                            <th scope="col" key={title}>
                                                {title}
                                            </th>
                                        ),
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {events.map((event) => (
                                    <tr
                                        key={event.id}
                                        className={
                                            String(event.id) === selection
                                                ? 'bg-muted'
                                                : ''
                                        }
                                    >
                                        <td>
                                            <Button
                                                type="button"
                                                variant="link"
                                                className="h-auto p-0 text-left whitespace-normal"
                                                aria-expanded={
                                                    String(event.id) ===
                                                    selection
                                                }
                                                onClick={() =>
                                                    change({ event: event.id })
                                                }
                                            >
                                                {noticeEventName(
                                                    event.action,
                                                    event.related_type,
                                                )}
                                            </Button>
                                            <p className="text-xs">
                                                {subjects[event.subject_type] ??
                                                    event.subject_type}
                                                {event.subject_id !== '0'
                                                    ? ' #' + event.subject_id
                                                    : ''}
                                                {event.account?.name
                                                    ? ' · ' + event.account.name
                                                    : ''}
                                            </p>
                                        </td>
                                        <td>
                                            {event.actor.name ??
                                                `Akun #${event.actor.id}`}
                                        </td>
                                        <td>
                                            {formatDateTime(event.created_at)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {events
                        .filter((event) => String(event.id) === selection)
                        .map((event) => (
                            <article
                                key={event.id}
                                className="min-w-0 space-y-3 text-sm"
                                aria-label="Detail jejak audit"
                            >
                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                    <h3 className="font-medium">
                                        {noticeEventName(
                                            event.action,
                                            event.related_type,
                                        )}
                                    </h3>
                                    <time
                                        className="text-xs text-muted-foreground"
                                        dateTime={event.created_at}
                                    >
                                        {formatDateTime(event.created_at)}
                                    </time>
                                </div>
                                <p className="text-muted-foreground">
                                    {subjects[event.subject_type] ??
                                        event.subject_type}
                                    {event.subject_id !== '0' &&
                                        ` #${event.subject_id}`}
                                    {event.account?.name &&
                                        ` · ${event.account.name}`}{' '}
                                    ·{' '}
                                    {event.actor.name ??
                                        `Akun #${event.actor.id}`}
                                    {event.version !== null &&
                                        ` · Versi ${event.version}`}
                                    {event.category === 'bast' && ' · BAST'}
                                </p>
                                {event.status_change && (
                                    <p>
                                        {states[event.status_change.from] ??
                                            event.status_change.from}{' '}
                                        →{' '}
                                        {states[event.status_change.to] ??
                                            event.status_change.to}
                                    </p>
                                )}
                                {event.work_status_change && (
                                    <p>
                                        Pelaksanaan{' '}
                                        {states[
                                            event.work_status_change.from
                                        ] ?? event.work_status_change.from}{' '}
                                        →{' '}
                                        {states[event.work_status_change.to] ??
                                            event.work_status_change.to}
                                    </p>
                                )}
                                {event.role_change && (
                                    <p>
                                        Peran{' '}
                                        {event.role_change.from.join(', ') ||
                                            '—'}{' '}
                                        →{' '}
                                        {event.role_change.to.join(', ') || '—'}
                                    </p>
                                )}
                                {event.assignment && (
                                    <p>
                                        PIC{' '}
                                        {event.assignment.from_name ??
                                            event.assignment.from ??
                                            '—'}{' '}
                                        →{' '}
                                        {event.assignment.to_name ??
                                            event.assignment.to ??
                                            '—'}
                                    </p>
                                )}
                                {event.member_id && (
                                    <p>Anggota #{event.member_id}</p>
                                )}
                                {event.reason && (
                                    <p className="break-words">
                                        {event.reason}
                                    </p>
                                )}
                                {event.detail && (
                                    <details className="rounded-md border p-3">
                                        <summary className="cursor-pointer font-medium">
                                            Rincian perubahan
                                        </summary>
                                        <dl className="mt-3 space-y-2">
                                            {event.detail.key && (
                                                <div>
                                                    <dt className="text-muted-foreground">
                                                        Konfigurasi
                                                    </dt>
                                                    <dd>{event.detail.key}</dd>
                                                </div>
                                            )}
                                            {event.detail.kind && (
                                                <div>
                                                    <dt className="text-muted-foreground">
                                                        Jenis nomor
                                                    </dt>
                                                    <dd>
                                                        {event.detail.kind.toUpperCase()}
                                                    </dd>
                                                </div>
                                            )}
                                            {event.detail.effective_at && (
                                                <div>
                                                    <dt className="text-muted-foreground">
                                                        Mulai berlaku
                                                    </dt>
                                                    <dd>
                                                        {formatDateTime(
                                                            event.detail
                                                                .effective_at +
                                                                'Z',
                                                        )}
                                                    </dd>
                                                </div>
                                            )}
                                        </dl>{' '}
                                        <div className="overflow-x-auto">
                                            <table className="w-full text-sm">
                                                <thead>
                                                    <tr>
                                                        <th scope="col">
                                                            Field
                                                        </th>
                                                        {event.detail
                                                            .before && (
                                                            <th scope="col">
                                                                Sebelum
                                                            </th>
                                                        )}
                                                        <th scope="col">
                                                            Nilai
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {Object.entries(
                                                        event.detail
                                                            .definition ??
                                                            event.detail
                                                                .after ??
                                                            {},
                                                    ).map(([key, value]) => (
                                                        <tr key={key}>
                                                            <td>
                                                                {detailLabels[
                                                                    key
                                                                ] ?? key}
                                                            </td>
                                                            {event.detail
                                                                ?.before && (
                                                                <td className="break-words">
                                                                    {detailValue(
                                                                        event
                                                                            .detail
                                                                            .before[
                                                                            key
                                                                        ],
                                                                    )}
                                                                </td>
                                                            )}
                                                            <td className="break-words">
                                                                {detailValue(
                                                                    value,
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                )}
                                {event.request_id && (
                                    <p className="text-xs break-all text-muted-foreground">
                                        Referensi request {event.request_id}
                                    </p>
                                )}
                            </article>
                        ))}
                    {!events.some(
                        (event) => String(event.id) === selection,
                    ) && (
                        <EmptyNotice>
                            Pilih riwayat untuk melihat perubahan dan alasan.
                        </EmptyNotice>
                    )}
                </div>
            )}
            {meta && meta.last_page > 1 && (
                <nav
                    aria-label="Halaman jejak audit"
                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                >
                    <Button
                        variant="outline"
                        disabled={loading || page === 1}
                        onClick={() => change({ page: page - 1, event: null })}
                    >
                        Sebelumnya
                    </Button>
                    <span className="text-sm">
                        Halaman {page} dari {meta.last_page}
                    </span>
                    <Button
                        variant="outline"
                        disabled={loading || page >= meta.last_page}
                        onClick={() => change({ page: page + 1, event: null })}
                    >
                        Berikutnya
                    </Button>
                </nav>
            )}
        </Panel>
    );
}
