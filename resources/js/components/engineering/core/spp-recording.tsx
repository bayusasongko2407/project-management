import { quantityInputValue, useQuantityFormat } from './currency-format';
import { focusApprovalTarget } from './approval-inbox';
import { useEffect, useRef, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { api, engineeringRequestKey } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/engineering/workspace/form';
import { Input } from '@/components/ui/input';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import {
    ActionForm,
    Field,
    Panel,
    formatDate,
    formatDateTime,
    states,
} from './ui';
import type { Work } from './types';

type SourceVersion = {
    budget_code?: string | null;
    id: number;
    number: number;
    status: string;
    unit: string;
    vendor: string | null;
    description: string;
    is_current: boolean;
    quantity: string;
};
export type SourceItem = {
    project_id?: number;
    project_name?: string;
    id: string;
    code: string;
    active: SourceVersion | null;
    remaining: string | null;
    versions: SourceVersion[];
};
export type SppSummary = {
    project_id?: number;
    id: number;
    number: string;
    document_date: string;
    status: string;
    version: number;
    created_by: number;
};
type LineInput = {
    key: number;
    item_id: string;
    item_version_id: string;
    quantity: string;
    vendor: string;
    location: string;
    notes: string;
};
type SppLine = {
    snapshot: { budget_code?: string | null };
    project_id: number;
    project_name: string;
    id: string;
    item_id: string;
    item_version_id: string;
    code: string;
    year: number;
    quantity: string;
    unit: string;
    description: string;
    version_number: number;
    vendor: string | null;
    location: string | null;
    notes: string | null;
    active: boolean;
};
type Evidence = { id: string; name: string; sha256: string };
type FileOption = { id: number; original_name: string; purpose: string };
type ContentItem = {
    code?: string;
    item_id?: string;
    quantity: string;
    unit?: string;
    description?: string;
    vendor?: string | null;
    location?: string | null;
    notes?: string | null;
    active?: boolean;
};
type Content = { number: string; document_date: string; items: ContentItem[] };
type RevisionSide = {
    header: { number: string; document_date: string; status: string };
    lines: SppLine[];
};
type Context = {
    project_name: string;
    project_code: string | null;
    leader_name: string | null;
};
type History = {
    id: number;
    event: string;
    reason: string;
    actor_name: string;
    created_at: string;
    snapshot: {
        version?: number;
        content?: Content;
        content_hash?: string;
        before?: RevisionSide;
        after?: RevisionSide;
        handoff_date?: string;
        external_reference?: string | null;
        evidence?: Evidence | null;
    };
};
type SppDetail = SppSummary & {
    context: Context | null;
    current_context: Context;
    recorded_by_name: string | null;
    created_at: string;
    lines: SppLine[];
    content_hash: string;
    approval: {
        hash: string;
        verified: boolean;
        actor_name: string;
        created_at: string;
    } | null;
    handoff: {
        handoff_date: string;
        external_reference: string;
        evidence?: Evidence | null;
        actor_name: string;
        created_at: string;
        matches_current_content: boolean;
    } | null;
    can_decide: boolean;
    can_correct: boolean;
    can_cancel: boolean;
    can_handoff: boolean;
    history: History[];
};
const blankLine = (key: number): LineInput => ({
    key,
    item_id: '',
    item_version_id: '',
    quantity: '',
    vendor: '',
    location: '',
    notes: '',
});
const eventLabels: Record<string, string> = {
    recorded: 'Dokumen dicatat',
    corrected: 'Koreksi eksternal',
    approve: 'Isi disetujui',
    return: 'Isi dikembalikan',
    reject: 'Isi ditolak',
    cancel: 'Pembatalan eksternal',
    handoff: 'Serah terima Procurement',
};

function EvidenceField({ work, files }: { work: Work; files: FileOption[] }) {
    return (
        <div className="space-y-1">
            <Field
                name="evidence_id"
                label="Bukti dokumen Project (opsional)"
                required={false}
                options={files.map((file) => ({
                    value: String(file.id),
                    label: file.original_name,
                }))}
            />
            <p className="text-sm text-muted-foreground">
                Bukti operasi dapat diunggah melalui{' '}
                <Link
                    className="underline"
                    href={`/work/project/${work.id}?tab=documents`}
                >
                    Dokumen Project
                </Link>
                .
            </p>
        </div>
    );
}
function EvidenceLink({
    work,
    evidence,
}: {
    work: Work;
    evidence?: Evidence | null;
}) {
    return evidence ? (
        <a
            className="text-sm break-words underline"
            href={`/api/v1/core/project/${work.id}/files/${evidence.id}`}
        >
            {evidence.name}
        </a>
    ) : null;
}

function SppForm({
    work,
    year,
    items: primaryItems,
    files,
    detail,
    close,
    saved,
}: {
    work: Work;
    year: number;
    items: SourceItem[];
    files: FileOption[];
    detail?: SppDetail;
    close: () => void;
    saved: (id: number) => void;
}) {
    const qty = useQuantityFormat();
    const items = primaryItems;
    const [lines, setLines] = useState<LineInput[]>(
        detail
            ? detail.lines
                  .filter((line) => line.active)
                  .map((line, key) => ({
                      key,
                      item_id: line.item_id,
                      item_version_id: line.item_version_id,
                      quantity: quantityInputValue(line.quantity),
                      vendor: line.vendor ?? '',
                      location: line.location ?? '',
                      notes: line.notes ?? '',
                  }))
            : [blankLine(0)],
    );
    const nextKey = useRef(lines.length);
    const pendingRequest = useRef<{ body: string; key: string }>(null);
    const grid = useRef<HTMLDivElement>(null);
    function patch(index: number, values: Partial<LineInput>) {
        setLines((rows) =>
            rows.map((row, i) => (i === index ? { ...row, ...values } : row)),
        );
    }
    return (
        <ActionForm
            stickyActions
            label={detail ? 'Simpan koreksi SPP' : 'Catat dokumen SPP'}
            submit={async (values) => {
                if (!lines.length)
                    throw new Error('Tambahkan minimal satu item SPP.');
                const body = {
                    ...values,
                    evidence_id: values.evidence_id || null,
                    ...(detail ? { version: detail.version } : {}),
                    items: lines.map(({ key: _key, ...line }) => ({
                        ...line,
                        project_id:
                            items.find((i) => i.id === line.item_id)
                                ?.project_id ??
                            detail?.lines.find(
                                (i) => i.item_id === line.item_id,
                            )?.project_id ??
                            work.id,
                    })),
                };
                const fingerprint = JSON.stringify(body);
                if (pendingRequest.current?.body !== fingerprint)
                    pendingRequest.current = {
                        body: fingerprint,
                        key: engineeringRequestKey(),
                    };
                const { data } = await api<{ id: string }>(
                    `core/materials/${work.id}/spp${detail ? `/${detail.id}` : ''}`,
                    detail ? 'PATCH' : 'POST',
                    body,
                    pendingRequest.current.key,
                );
                pendingRequest.current = null;
                close();
                saved(Number(data.id));
            }}
        >
            <p className="text-sm text-muted-foreground">
                Project {work.name} · Tahun Budget {year} · PIC{' '}
                {work.leader_name ?? '—'}
                {detail && <> · {states[detail.status] ?? detail.status}</>}
            </p>
            {detail && (
                <p className="text-sm">
                    Koreksi menyimpan histori dokumen sebelumnya dan mengajukan
                    kembali isi aktual untuk keputusan Manager.
                </p>
            )}
            <div className="grid gap-3 sm:grid-cols-2">
                <Field
                    name="number"
                    label="Nomor SPP aktual"
                    value={detail?.number}
                />
                <Field
                    name="document_date"
                    label="Tanggal dokumen aktual"
                    type="date"
                    value={detail?.document_date}
                />
                <Field
                    name="external_reference"
                    label="Referensi dokumen eksternal"
                    required={Boolean(detail)}
                />
                <Field
                    name="reason"
                    label={
                        detail ? 'Alasan koreksi' : 'Catatan pencatatan aktual'
                    }
                    multiline
                />
            </div>
            <EvidenceField work={work} files={files} />
            <div
                ref={grid}
                className="max-h-[60vh] overflow-auto rounded-md border"
                tabIndex={0}
                aria-label="Tabel isian SPP"
            >
                <table className="w-full min-w-[1050px] text-sm">
                    <caption className="sr-only">Item SPP aktual</caption>
                    <thead className="sticky top-0 z-10 bg-muted">
                        <tr>
                            {[
                                'Item RAB',
                                'Versi',
                                'Sisa RAB',
                                'Kuantitas aktual',
                                'Satuan',
                                'Vendor',
                                'Lokasi',
                                'Keterangan',
                                'Aksi',
                            ].map((title) => (
                                <th
                                    key={title}
                                    scope="col"
                                    className="text-left"
                                >
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {lines.map((line, index) => {
                            const item = items.find(
                                (row) => row.id === line.item_id,
                            );
                            const version = item?.versions.find(
                                (row) =>
                                    String(row.id) === line.item_version_id,
                            );
                            const name = (field: string) =>
                                `items.${index}.${field}`;
                            const label = (field: string) =>
                                `${field}, baris ${index + 1}`;
                            return (
                                <tr
                                    key={line.key}
                                    data-spp-row={line.key}
                                    className="align-top"
                                >
                                    <td className="min-w-56">
                                        <FormField
                                            label={label('Item RAB')}
                                            hideLabel
                                        >
                                            <select
                                                name={name('item_id')}
                                                required
                                                className="h-9 w-full rounded-md border bg-background px-2"
                                                value={line.item_id}
                                                onChange={(event) => {
                                                    const selected = items.find(
                                                        (row) =>
                                                            row.id ===
                                                            event.target.value,
                                                    );
                                                    patch(index, {
                                                        item_id:
                                                            event.target.value,
                                                        item_version_id: String(
                                                            selected?.active
                                                                ?.id ?? '',
                                                        ),
                                                        vendor:
                                                            selected?.active
                                                                ?.vendor ?? '',
                                                    });
                                                }}
                                            >
                                                <option value="">
                                                    Pilih item
                                                </option>
                                                {line.item_id && !item && (
                                                    <option
                                                        value={line.item_id}
                                                    >
                                                        {detail?.lines.find(
                                                            (i) =>
                                                                i.item_id ===
                                                                line.item_id,
                                                        )?.description ??
                                                            'Item tersimpan'}
                                                    </option>
                                                )}
                                                {items.map((row) => (
                                                    <option
                                                        key={row.id}
                                                        value={row.id}
                                                    >
                                                        {row.project_name ??
                                                            work.name}{' '}
                                                        · {row.code} ·{' '}
                                                        {
                                                            row.active
                                                                ?.description
                                                        }
                                                    </option>
                                                ))}
                                            </select>
                                        </FormField>
                                        {version && (
                                            <p className="mt-1 text-xs break-words">
                                                {version.description}
                                            </p>
                                        )}
                                    </td>
                                    <td className="min-w-32">
                                        <FormField
                                            label={label('Versi kebutuhan')}
                                            hideLabel
                                        >
                                            <select
                                                name={name('item_version_id')}
                                                required
                                                className="h-9 w-full rounded-md border bg-background px-2"
                                                value={line.item_version_id}
                                                onChange={(event) => {
                                                    const selected =
                                                        item?.versions.find(
                                                            (row) =>
                                                                String(
                                                                    row.id,
                                                                ) ===
                                                                event.target
                                                                    .value,
                                                        );
                                                    patch(index, {
                                                        item_version_id:
                                                            event.target.value,
                                                        vendor:
                                                            selected?.vendor ??
                                                            '',
                                                    });
                                                }}
                                            >
                                                <option value="">
                                                    Pilih versi
                                                </option>
                                                {line.item_version_id &&
                                                    !version && (
                                                        <option
                                                            value={
                                                                line.item_version_id
                                                            }
                                                        >
                                                            Versi lama, pilih
                                                            ulang
                                                        </option>
                                                    )}
                                                {item?.versions
                                                    .filter((row) =>
                                                        [
                                                            'active',
                                                            'superseded',
                                                        ].includes(row.status),
                                                    )
                                                    .map((row) => (
                                                        <option
                                                            key={row.id}
                                                            value={row.id}
                                                        >
                                                            v{row.number} ·{' '}
                                                            {row.is_current
                                                                ? 'Aktif'
                                                                : 'Historis'}
                                                        </option>
                                                    ))}
                                            </select>
                                        </FormField>
                                    </td>
                                    <td className="text-right tabular-nums">
                                        {item?.remaining === null ||
                                        item?.remaining === undefined
                                            ? '—'
                                            : `${qty(item.remaining)} ${item.active?.unit ?? ''}`}
                                    </td>
                                    <td className="min-w-28">
                                        <FormField
                                            label={label(
                                                'Kuantitas SPP aktual',
                                            )}
                                            hideLabel
                                        >
                                            <Input
                                                name={name('quantity')}
                                                required
                                                type="number"
                                                step="0.0001"
                                                min="0.0001"
                                                className="text-right tabular-nums"
                                                value={line.quantity}
                                                onChange={(e) =>
                                                    patch(index, {
                                                        quantity:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </FormField>
                                    </td>
                                    <td>{version?.unit ?? '—'}</td>
                                    {(
                                        ['vendor', 'location', 'notes'] as const
                                    ).map((field) => (
                                        <td key={field} className="min-w-32">
                                            <FormField
                                                label={label(
                                                    {
                                                        vendor: 'Vendor aktual',
                                                        location:
                                                            'Lokasi kebutuhan',
                                                        notes: 'Keterangan',
                                                    }[field],
                                                )}
                                                hideLabel
                                            >
                                                <Input
                                                    name={name(field)}
                                                    value={line[field]}
                                                    onChange={(e) =>
                                                        patch(index, {
                                                            [field]:
                                                                e.target.value,
                                                        })
                                                    }
                                                />
                                            </FormField>
                                        </td>
                                    ))}
                                    <td>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            aria-label={label('Hapus item SPP')}
                                            onClick={() =>
                                                setLines((rows) =>
                                                    rows.filter(
                                                        (_, i) => i !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            Hapus
                                        </Button>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
            <p className="text-xs text-muted-foreground">
                Sisa RAB mengikuti cakupan dokumen yang sudah tercatat, sebelum
                perubahan di tabel ini.
            </p>
            <div className="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    type="button"
                    disabled={lines.length >= 500}
                    onClick={() => {
                        const key = nextKey.current++;
                        setLines((rows) => [...rows, blankLine(key)]);
                        requestAnimationFrame(() =>
                            grid.current
                                ?.querySelector<HTMLElement>(
                                    `[data-spp-row="${key}"] select`,
                                )
                                ?.focus(),
                        );
                    }}
                >
                    Tambah item SPP
                </Button>
                <Button variant="outline" type="button" onClick={close}>
                    Batal
                </Button>
            </div>
        </ActionForm>
    );
}

function ContentRows({ content }: { content: Content }) {
    const qty = useQuantityFormat();
    return (
        <div className="space-y-1 text-sm break-words">
            <p>
                {content.number} · {formatDate(content.document_date)}
            </p>
            {content.items.map((item, index) => (
                <p key={index}>
                    {item.code ?? `Item ${item.item_id}`} · {item.description} ·{' '}
                    {qty(item.quantity)} {item.unit}{' '}
                    {item.active === false
                        ? '· Baris historis dikeluarkan'
                        : ''}
                    {item.vendor ? ` · ${item.vendor}` : ''}
                    {item.location ? ` · ${item.location}` : ''}
                    {item.notes ? ` · ${item.notes}` : ''}
                </p>
            ))}
        </div>
    );
}

function Detail({
    work,
    id,
    year,
    items,
    files,
    saved,
}: {
    work: Work;
    id: number;
    year: number;
    items: SourceItem[];
    files: FileOption[];
    saved: () => void;
}) {
    const qty = useQuantityFormat();
    const [detail, setDetail] = useState<SppDetail>();
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const [correcting, setCorrecting] = useState(false);
    const path = `core/materials/${work.id}/spp/${id}`;
    useEffect(() => {
        let live = true;
        api<SppDetail>(path)
            .then((response) => {
                if (live) {
                    setDetail(response.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, revision]);
    function updated() {
        setDetail(undefined);
        setRevision((n) => n + 1);
        saved();
    }
    if (error)
        return (
            <div className="space-y-2">
                <ErrorNotice>{error}</ErrorNotice>
                <Button
                    variant="outline"
                    onClick={() => {
                        setError('');
                        setRevision((n) => n + 1);
                    }}
                >
                    Coba lagi
                </Button>
            </div>
        );
    if (!detail) return <LoadingNotice>Memuat rincian SPP…</LoadingNotice>;
    const context = detail.context ?? detail.current_context;
    const action = async (values: Record<string, string>) => {
        await api(`${path}/action`, 'POST', {
            ...values,
            version: detail.version,
            evidence_id: values.evidence_id || null,
        });
        updated();
    };
    return (
        <div className="space-y-4 border-t pt-3 text-sm">
            <p>
                Project {context.project_name} · PIC{' '}
                {context.leader_name ?? '—'}{' '}
                {detail.context ? '' : '(data Project saat ini)'}
            </p>
            <p>
                Dicatat oleh {detail.recorded_by_name ?? '—'} ·{' '}
                {formatDateTime(
                    detail.created_at.replace(' ', 'T') +
                        (detail.created_at.includes('T') ? '' : 'Z'),
                )}{' '}
                · Versi {detail.version}
            </p>
            <h4 className="font-medium">Item dokumen aktual</h4>
            <div
                className="overflow-x-auto"
                tabIndex={0}
                aria-label="Rincian item SPP"
            >
                <table className="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr>
                            {[
                                'Kode Budget',
                                'Barang/Jasa',
                                'Versi / Tahun',
                                'Kuantitas',
                                'Satuan',
                                'Vendor / Lokasi',
                                'Keterangan',
                            ].map((title) => (
                                <th key={title} scope="col">
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {detail.lines.map((line) => (
                            <tr key={line.id}>
                                <td>{line.snapshot.budget_code ?? '—'}</td>
                                <td>
                                    {line.project_name} · {line.code} ·{' '}
                                    {line.description}
                                    {!line.active && (
                                        <p className="text-muted-foreground">
                                            Baris historis dikeluarkan
                                        </p>
                                    )}
                                </td>
                                <td>
                                    v{line.version_number} / {line.year}
                                </td>
                                <td className="text-right tabular-nums">
                                    {qty(line.quantity)}
                                </td>
                                <td>{line.unit}</td>
                                <td>
                                    {line.vendor ?? '—'} /{' '}
                                    {line.location ?? '—'}
                                </td>
                                <td>{line.notes ?? '—'}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="space-y-2 rounded-md border bg-muted/20 p-3">
                <h4 className="font-medium">Persetujuan isi Manager</h4>
                <p>
                    {detail.status === 'recorded'
                        ? 'Menunggu keputusan isi'
                        : (states[detail.status] ?? detail.status)}
                </p>
                {detail.approval ? (
                    <>
                        <p>
                            {detail.approval.actor_name} ·{' '}
                            {formatDateTime(detail.approval.created_at)}
                        </p>
                        <p className="text-xs break-all">
                            SHA-256 {detail.approval.hash}
                        </p>
                        <p>
                            {detail.approval.verified
                                ? 'Snapshot isi sesuai'
                                : 'Snapshot isi berubah'}
                        </p>
                    </>
                ) : detail.status === 'approved' ? (
                    <p>Persetujuan historis belum memiliki hash snapshot.</p>
                ) : null}
                {detail.can_decide && (
                    <ActionForm
                        label="Catat keputusan isi SPP"
                        submit={async (values) =>
                            action({
                                ...values,
                                content_hash: detail.content_hash,
                            })
                        }
                    >
                        <Field
                            name="action"
                            label="Keputusan isi"
                            options={[
                                { value: 'approve', label: 'Setujui isi' },
                                { value: 'return', label: 'Kembalikan isi' },
                                { value: 'reject', label: 'Tolak isi' },
                            ]}
                        />
                        <Field
                            name="reason"
                            label="Alasan keputusan"
                            multiline
                        />
                    </ActionForm>
                )}
            </div>
            <div className="space-y-2 rounded-md border p-3">
                <h4 className="font-medium">Serah terima Procurement</h4>
                {detail.handoff ? (
                    <>
                        <p>
                            {formatDate(detail.handoff.handoff_date)} ·{' '}
                            {detail.handoff.external_reference} ·{' '}
                            {detail.handoff.actor_name}
                        </p>
                        <p>
                            {detail.handoff.matches_current_content
                                ? 'Serah terima tercatat untuk isi saat ini'
                                : 'Serah terima tercatat untuk isi terdahulu'}
                        </p>
                        <EvidenceLink
                            work={work}
                            evidence={detail.handoff.evidence}
                        />
                    </>
                ) : (
                    <p>Belum ada catatan serah terima.</p>
                )}
                {detail.can_handoff && (
                    <ActionForm
                        label="Catat serah terima aktual"
                        submit={async (values) =>
                            action({ ...values, action: 'handoff' })
                        }
                    >
                        <Field
                            name="handoff_date"
                            label="Tanggal masuk Procurement aktual"
                            type="date"
                        />
                        <Field
                            name="external_reference"
                            label="Referensi serah terima"
                        />
                        <Field
                            name="reason"
                            label="Catatan serah terima"
                            multiline
                        />
                        <EvidenceField work={work} files={files} />
                    </ActionForm>
                )}
            </div>
            {detail.can_correct && (
                <Button
                    variant="outline"
                    onClick={() => setCorrecting((open) => !open)}
                >
                    {correcting ? 'Tutup koreksi' : 'Koreksi dokumen SPP'}
                </Button>
            )}
            {correcting && (
                <SppForm
                    key={`${detail.id}:${detail.version}`}
                    work={work}
                    year={year}
                    items={items}
                    files={files}
                    detail={detail}
                    saved={updated}
                    close={() => setCorrecting(false)}
                />
            )}
            {detail.can_cancel && (
                <details className="rounded-md border p-3">
                    <summary className="cursor-pointer font-medium">
                        Pembatalan eksternal
                    </summary>
                    <div className="pt-3">
                        <ActionForm
                            label="Catat pembatalan eksternal"
                            submit={async (values) =>
                                action({ ...values, action: 'cancel' })
                            }
                        >
                            <Field
                                name="external_reference"
                                label="Referensi pembatalan"
                                required={false}
                            />
                            <Field
                                name="reason"
                                label="Alasan pembatalan"
                                multiline
                            />
                            <EvidenceField work={work} files={files} />
                        </ActionForm>
                    </div>
                </details>
            )}
            <details className="rounded-md border p-3">
                <summary className="cursor-pointer font-medium">
                    Histori SPP
                </summary>
                <div className="space-y-3 pt-3">
                    {detail.history.map((event) => (
                        <article
                            key={event.id}
                            className="space-y-2 rounded-md border p-3 break-words"
                        >
                            <h5 className="font-medium">
                                {eventLabels[event.event] ?? event.event}
                                {event.snapshot.version
                                    ? ` · Versi ${event.snapshot.version}`
                                    : ''}
                            </h5>
                            <p className="text-muted-foreground">
                                {event.actor_name} ·{' '}
                                {formatDateTime(event.created_at)}
                            </p>
                            <p>{event.reason}</p>
                            {event.snapshot.before?.header &&
                            event.snapshot.after?.header ? (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <h6 className="font-medium">Sebelum</h6>
                                        <ContentRows
                                            content={{
                                                ...event.snapshot.before.header,
                                                items: event.snapshot.before
                                                    .lines,
                                            }}
                                        />
                                    </div>
                                    <div>
                                        <h6 className="font-medium">Sesudah</h6>
                                        <ContentRows
                                            content={{
                                                ...event.snapshot.after.header,
                                                items: event.snapshot.after
                                                    .lines,
                                            }}
                                        />
                                    </div>
                                </div>
                            ) : (
                                event.snapshot.content && (
                                    <ContentRows
                                        content={event.snapshot.content}
                                    />
                                )
                            )}
                            {event.snapshot.handoff_date && (
                                <p>
                                    Tanggal serah terima{' '}
                                    {formatDate(event.snapshot.handoff_date)}
                                </p>
                            )}
                            {event.snapshot.external_reference && (
                                <p>
                                    Referensi{' '}
                                    {event.snapshot.external_reference}
                                </p>
                            )}
                            {event.snapshot.content_hash && (
                                <p className="text-xs break-all">
                                    Hash {event.snapshot.content_hash}
                                </p>
                            )}
                            <EvidenceLink
                                work={work}
                                evidence={event.snapshot.evidence}
                            />
                        </article>
                    ))}
                </div>
            </details>
        </div>
    );
}

export default function SppRecording({
    work,
    me,
    year,
    items,
    spps,
    requestedSpp,
    standalone = false,
    editable,
    saved,
}: {
    work: Work;
    me: Me;
    year: number;
    items: SourceItem[];
    spps: SppSummary[];
    requestedSpp?: number;
    standalone?: boolean;
    editable: boolean;
    saved: () => void;
}) {
    const [recording, setRecording] = useState(false);
    const { url } = usePage();
    const expanded = requestedSpp;
    function setSelected(id: number) {
        const owner = spps.find((s) => Number(s.id) === id)?.project_id;
        if (owner && String(owner) !== String(work.id)) {
            router.visit(`/work/spp?project=${owner}&year=${year}&spp=${id}`);
            return;
        }
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('year', String(year));
        next.searchParams.set('spp', String(id));
        next.hash = '';
        router.replace({
            url: next.pathname + next.search,
            preserveState: true,
            preserveScroll: true,
        });
    }
    const [files, setFiles] = useState<FileOption[]>([]);
    const [fileError, setFileError] = useState('');
    const canWrite =
        work.can_operate !== false &&
        ['spp.record', 'spp.revise', 'spp.submit_external'].some((permission) =>
            me.permissions.includes(permission),
        );
    useEffect(() => {
        if (!canWrite) return;
        let live = true;
        api<FileOption[]>(`core/project/${work.id}/files`)
            .then((response) => {
                if (live)
                    setFiles(
                        response.data.filter(
                            (file) => file.purpose === 'operation',
                        ),
                    );
            })
            .catch((e) => {
                if (live) setFileError(e.message);
            });
        return () => {
            live = false;
        };
    }, [work.id, canWrite]);
    if (!me.business_monitor && !me.permissions.includes('spp.view'))
        return null;
    return (
        <Panel title="SPP aktual eksternal">
            <p className="text-sm text-muted-foreground">
                Catat dokumen yang sudah diterbitkan sistem eksternal, termasuk
                nomor, tanggal dan kuantitas aktual. Keputusan isi dan serah
                terima tercatat terpisah.
            </p>
            {fileError && <ErrorNotice>{fileError}</ErrorNotice>}
            {editable &&
                work.can_operate !== false &&
                me.permissions.includes('spp.record') &&
                !me.roles.includes('project_leader') && (
                    <Button
                        variant="outline"
                        onClick={() => setRecording((open) => !open)}
                    >
                        {recording
                            ? 'Tutup pencatatan'
                            : 'Tambah pencatatan SPP'}
                    </Button>
                )}
            {recording && (
                <SppForm
                    work={work}
                    year={year}
                    items={items}
                    files={files}
                    close={() => setRecording(false)}
                    saved={(id) => {
                        saved();
                        setSelected(id);
                    }}
                />
            )}
            {!standalone && !spps.length && (
                <EmptyNotice>Belum ada SPP terkait RAB tahun ini.</EmptyNotice>
            )}
            {spps.length > 0 && (!standalone || expanded) && (
                <div
                    className={
                        standalone
                            ? 'min-w-0'
                            : 'grid min-w-0 gap-4 xl:grid-cols-[minmax(230px,1fr)_minmax(0,3fr)]'
                    }
                >
                    {!standalone && (
                        <div className="min-w-0 overflow-x-auto">
                            <table className="w-full text-sm">
                                <caption className="sr-only">
                                    Daftar SPP
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col">SPP / Tanggal</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {spps.map((spp) => (
                                        <tr
                                            key={spp.id}
                                            className={
                                                expanded === Number(spp.id)
                                                    ? 'bg-muted'
                                                    : ''
                                            }
                                        >
                                            <td>
                                                <Button
                                                    variant="link"
                                                    className="h-auto p-0 text-left whitespace-normal"
                                                    aria-expanded={
                                                        expanded ===
                                                        Number(spp.id)
                                                    }
                                                    onClick={() =>
                                                        setSelected(
                                                            Number(spp.id),
                                                        )
                                                    }
                                                >
                                                    {spp.number}
                                                </Button>
                                                <p className="text-xs">
                                                    {formatDate(
                                                        spp.document_date,
                                                    )}
                                                </p>
                                            </td>
                                            <td>
                                                {states[spp.status] ??
                                                    spp.status}{' '}
                                                · v{spp.version}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    {spps.some((spp) => Number(spp.id) === expanded) ? (
                        <article
                            id={`spp-${expanded}`}
                            tabIndex={-1}
                            ref={focusApprovalTarget}
                            className="min-w-0 space-y-3"
                        >
                            <h3 className="font-semibold">
                                SPP{' '}
                                {
                                    spps.find(
                                        (spp) => Number(spp.id) === expanded,
                                    )?.number
                                }
                            </h3>
                            <Detail
                                key={expanded}
                                work={work}
                                id={expanded!}
                                year={year}
                                items={items}
                                files={files}
                                saved={saved}
                            />
                        </article>
                    ) : (
                        <EmptyNotice>
                            Pilih SPP untuk melihat item, keputusan dan histori.
                        </EmptyNotice>
                    )}
                </div>
            )}
        </Panel>
    );
}
