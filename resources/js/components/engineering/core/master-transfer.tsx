import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import {
    api,
    downloadFile,
    EngineeringApiError,
    engineeringRequestKey,
} from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import { Panel, PanelSection } from './ui';

const masters = {
    material_units: 'Satuan Material',
    plants: 'Plant',
    divisions: 'Divisi',
    departments: 'Departemen',
};
const columns: Record<string, string> = {
    code: 'Kode',
    name: 'Nama',
    group: 'Kelompok',
    order: 'Urutan',
    active: 'Status',
    budget_prefix: 'Prefix Budget',
    address: 'Alamat',
    plant_code: 'Kode Plant',
    division_code: 'Kode Divisi',
};
const actions = {
    create: 'Baru',
    update: 'Perubahan',
    unchanged: 'Tetap',
    error: 'Kesalahan',
};

type Master = keyof typeof masters;
type Action = keyof typeof actions;
type Value = string | number | boolean | null;
type Row = {
    line: number;
    key: string;
    action: Action;
    before: Record<string, Value> | null;
    after: Record<string, Value> | null;
    errors: string[];
};
type Counts = Record<Action, number>;
type Preview = { rows: Row[]; counts: Counts; basis: string | null };
type Filter = 'changes' | 'errors' | 'all';
const sizeLimit = 1024 * 1024;
const pageSize = 25;

function cell(value: Value | undefined) {
    if (value === true) return 'Aktif';
    if (value === false) return 'Nonaktif';
    return value ?? '—';
}

function PreviewRow({ row }: { row: Row }) {
    const changed = Object.entries(row.after ?? {}).filter(
        ([key, value]) => !row.before || row.before[key] !== value,
    );
    return (
        <li className="space-y-2 py-3">
            <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm font-medium break-all">
                    Baris {row.line}
                    {row.key ? ` · ${row.key}` : ''}
                </span>
                <Badge
                    variant={row.action === 'error' ? 'destructive' : 'outline'}
                >
                    {actions[row.action]}
                </Badge>
            </div>
            {row.errors.length > 0 ? (
                <ul className="space-y-1 text-sm text-destructive">
                    {row.errors.map((error, index) => (
                        <li key={index}>{error}</li>
                    ))}
                </ul>
            ) : (
                changed.length > 0 && (
                    <dl className="grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2">
                        {changed.map(([key, value]) => (
                            <div key={key} className="min-w-0">
                                <dt className="text-muted-foreground">
                                    {columns[key] ?? key}
                                </dt>
                                <dd className="break-words whitespace-pre-wrap">
                                    {row.before && (
                                        <>{cell(row.before[key])} → </>
                                    )}
                                    {cell(value)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )
            )}
        </li>
    );
}

export default function MasterTransfer({ onSaved }: { onSaved: () => void }) {
    const [master, setMaster] = useState<Master>('material_units');
    const [file, setFile] = useState<File>();
    const [preview, setPreview] = useState<Preview>();
    const [csv, setCsv] = useState('');
    const [filter, setFilter] = useState<Filter>('changes');
    const [page, setPage] = useState(1);
    const [busy, setBusy] = useState<'preview' | 'import'>();
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [reasonDraft, setReasonDraft] = useState('');
    const attempt = useRef<{ key: string; reason: string } | undefined>(
        undefined,
    );
    const fileInput = useRef<HTMLInputElement>(null);
    const path = `core/master/${master}`;

    function resetPreview() {
        setPreview(undefined);
        setCsv('');
        setPage(1);
        setError('');
        setNotice('');
        attempt.current = undefined;
    }

    async function requestPreview(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!file || busy) return;
        resetPreview();
        setBusy('preview');
        try {
            if (file.size > sizeLimit)
                throw new Error('Ukuran CSV melebihi 1 MiB.');
            const bytes = await file.arrayBuffer();
            let content: string;
            try {
                content = new TextDecoder('utf-8', { fatal: true }).decode(
                    bytes,
                );
            } catch {
                throw new Error('Berkas harus disimpan sebagai CSV UTF-8.');
            }
            const { data } = await api<Preview>(`${path}/preview`, 'POST', {
                csv: content,
            });
            setCsv(content);
            setPreview(data);
            setFilter(
                data.counts.error ? 'errors' : data.basis ? 'changes' : 'all',
            );
        } catch (cause) {
            setError(
                cause instanceof Error
                    ? cause.message
                    : 'Pratinjau gagal dibuat.',
            );
        } finally {
            setBusy(undefined);
        }
    }

    async function apply(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (busy || !preview?.basis) return;
        const reason = reasonDraft.trim();
        if (!reason) {
            setError('Isi alasan perubahan.');
            return;
        }
        setError('');
        setBusy('import');
        attempt.current =
            attempt.current?.reason === reason
                ? attempt.current
                : { key: engineeringRequestKey(), reason };
        try {
            const { data } = await api<Counts>(
                `${path}/import`,
                'POST',
                { csv, basis: preview.basis, reason },
                attempt.current.key,
            );
            resetPreview();
            setFile(undefined);
            setReasonDraft('');
            if (fileInput.current) fileInput.current.value = '';
            setNotice(
                `Impor ${masters[master]} selesai. ${data.create} baru dan ${data.update} diperbarui.`,
            );
            onSaved();
        } catch (cause) {
            if (cause instanceof EngineeringApiError && cause.status === 409) {
                setPreview({ ...preview, basis: null });
            }
            setError(
                cause instanceof Error
                    ? cause.message
                    : 'Impor gagal diterapkan.',
            );
        } finally {
            setBusy(undefined);
        }
    }

    async function download(kind: 'template' | 'export') {
        setError('');
        try {
            await downloadFile(
                `${path}/${kind}`,
                `master-${master}-${kind}.csv`,
            );
        } catch (cause) {
            setError(cause instanceof Error ? cause.message : 'Unduhan gagal.');
        }
    }

    const rows =
        preview?.rows.filter(
            (row) =>
                filter === 'all' ||
                (filter === 'errors'
                    ? row.action === 'error'
                    : row.action === 'create' || row.action === 'update'),
        ) ?? [];
    const pages = Math.max(1, Math.ceil(rows.length / pageSize));
    return (
        <Panel title="Impor dan Ekspor Master">
            {notice && (
                <p role="status" className="status-pill status-good">
                    {notice}
                </p>
            )}
            {error && <ErrorNotice>{error}</ErrorNotice>}
            <PanelSection title="Pilih master dan berkas">
                <form onSubmit={requestPreview} className="space-y-4">
                    <fieldset disabled={Boolean(busy)} className="space-y-4">
                        <div className="grid gap-1.5 text-sm font-medium sm:max-w-md">
                            <label htmlFor="master-transfer-type">Master</label>
                            <select
                                id="master-transfer-type"
                                className="min-h-11 rounded-md border border-input bg-background px-3"
                                value={master}
                                onChange={(e) => {
                                    setMaster(e.target.value as Master);
                                    setFile(undefined);
                                    setReasonDraft('');
                                    if (fileInput.current)
                                        fileInput.current.value = '';
                                    resetPreview();
                                }}
                            >
                                {Object.entries(masters).map(([key, label]) => (
                                    <option key={key} value={key}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => download('template')}
                            >
                                Unduh template CSV
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => download('export')}
                            >
                                Ekspor master CSV
                            </Button>
                        </div>
                        <label className="grid gap-1.5 text-sm font-medium sm:max-w-md">
                            Berkas CSV
                            <Input
                                ref={fileInput}
                                type="file"
                                accept=".csv,text/csv"
                                aria-describedby="master-csv-help"
                                onChange={(e) => {
                                    setFile(e.target.files?.[0]);
                                    resetPreview();
                                }}
                            />
                        </label>
                        <p
                            id="master-csv-help"
                            className="text-sm text-muted-foreground"
                        >
                            Gunakan CSV UTF-8 hingga 1 MiB dan 1.000 baris.
                            Untuk memperbarui data, pertahankan kode, kode
                            induk, dan kolom version dari ekspor. Untuk baris
                            baru, kosongkan version. Isi active dengan 1 untuk
                            aktif atau 0 untuk nonaktif.
                        </p>
                        {master === 'divisions' || master === 'departments' ? (
                            <p className="text-sm text-muted-foreground">
                                Impor Plant sebelum Divisi, lalu gunakan kode
                                induk yang terdaftar saat mengimpor Departemen.
                            </p>
                        ) : null}
                        <Button type="submit" disabled={!file}>
                            Pratinjau impor
                        </Button>
                    </fieldset>
                </form>
            </PanelSection>
            {busy === 'preview' && (
                <LoadingNotice>Memvalidasi baris CSV…</LoadingNotice>
            )}
            {preview && (
                <PanelSection title="Hasil pratinjau">
                    <p role="status" className="mb-3 text-sm">
                        {preview.counts.create} baru · {preview.counts.update}{' '}
                        berubah · {preview.counts.unchanged} tetap ·{' '}
                        {preview.counts.error} kesalahan
                    </p>
                    <div className="mb-3 flex flex-wrap items-center gap-2 text-sm">
                        <label htmlFor="master-transfer-filter">
                            Tampilkan baris
                        </label>
                        <select
                            id="master-transfer-filter"
                            className="min-h-11 rounded-md border border-input bg-background px-3"
                            value={filter}
                            onChange={(e) => {
                                setFilter(e.target.value as Filter);
                                setPage(1);
                            }}
                        >
                            <option value="changes">Perubahan</option>
                            <option value="errors">Kesalahan</option>
                            <option value="all">Semua</option>
                        </select>
                    </div>
                    {rows.length ? (
                        <ul className="divide-y rounded-md border px-4">
                            {rows
                                .slice((page - 1) * pageSize, page * pageSize)
                                .map((row) => (
                                    <PreviewRow key={row.line} row={row} />
                                ))}
                        </ul>
                    ) : (
                        <EmptyNotice>
                            Tidak ada baris untuk filter ini.
                        </EmptyNotice>
                    )}
                    {pages > 1 && (
                        <nav
                            className="mt-3 flex flex-wrap items-center gap-2"
                            aria-label="Halaman pratinjau"
                        >
                            <Button
                                variant="outline"
                                disabled={page === 1}
                                onClick={() => setPage(page - 1)}
                            >
                                Sebelumnya
                            </Button>
                            <span className="text-sm">
                                Halaman {page} dari {pages}
                            </span>
                            <Button
                                variant="outline"
                                disabled={page === pages}
                                onClick={() => setPage(page + 1)}
                            >
                                Berikutnya
                            </Button>
                        </nav>
                    )}
                    {preview.counts.error > 0 && (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Perbaiki baris yang bermasalah di CSV, lalu unggah
                            ulang untuk membuat pratinjau baru.
                        </p>
                    )}
                    {preview.basis && (
                        <form
                            onSubmit={apply}
                            className="mt-4 space-y-3 border-t pt-4"
                        >
                            <p className="text-sm">
                                Perubahan diterapkan bersama setelah seluruh
                                baris lolos pemeriksaan ulang.
                            </p>
                            <fieldset
                                disabled={Boolean(busy)}
                                className="space-y-3"
                            >
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Alasan impor
                                    <textarea
                                        name="reason"
                                        required
                                        maxLength={2000}
                                        rows={3}
                                        value={reasonDraft}
                                        onChange={(event) =>
                                            setReasonDraft(event.target.value)
                                        }
                                        className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    />
                                </label>
                                <Button type="submit">Terapkan impor</Button>
                            </fieldset>
                            {busy === 'import' && (
                                <LoadingNotice>Menerapkan impor…</LoadingNotice>
                            )}
                        </form>
                    )}
                </PanelSection>
            )}
        </Panel>
    );
}
