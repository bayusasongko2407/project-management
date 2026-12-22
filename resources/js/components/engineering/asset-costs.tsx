import { useCurrencyFormat } from './core/currency-format';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { api, downloadDocument } from '@/api/engineering';
import type { EngineeringDocument } from '@/api/engineering';
import {
    ValidatedForm,
    FormField,
} from '@/components/engineering/workspace/form';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';

type Source = {
    allocation_id: string;
    purchase_order_id: string;
    po_number: string;
    budget_code: string;
    actual_idr: string;
    allocated_idr: string;
    available_idr: string;
    eligible: boolean;
    reconciled: boolean;
    overallocated: boolean;
    source_event_id: string | null;
};
type Review = {
    available: boolean;
    cost_version: number;
    asset_version: number;
    status: string;
    total_idr: string;
    basis_hash: string;
    can_allocate: boolean;
    can_verify: boolean;
    allocations: {
        allocation_id: string;
        amount_idr: string;
        source: Source | null;
    }[];
    last_verification: {
        id: string;
        actor_id: string;
        created_at: string;
        basis_hash: string;
    } | null;
};
type Summary = {
    eligible_idr: string;
    allocated_idr: string;
    available_idr: string;
    invalid_sources: number;
    asset_statuses: { status: string; count: number }[];
};
type Entry = {
    id: string;
    kind: string;
    actor_id: string;
    cost_version: number;
    reason: string;
    document_id: string | null;
    snapshot_hash: string;
    created_at: string;
};
type Row = {
    allocation_id: string;
    amount_idr: string;
    source_event_id: string | null;
    label: string;
};
const assetCostLabels: Record<string, string> = {
    unallocated: 'Belum dialokasikan',
    pending_verification: 'Menunggu verifikasi nilai',
    verified: 'Nilai terverifikasi',
    source_changed: 'Sumber PO berubah — perlu verifikasi ulang',
    overallocated: 'Alokasi melebihi nilai PO — perlu koreksi',
    invalid_source: 'Sumber PO tidak dapat direkonsiliasi',
};
const errorText = (e: unknown) =>
    e instanceof Error ? e.message : 'Permintaan gagal.';
const textField = (data: FormData, key: string) => {
    const value = data.get(key);
    return typeof value === 'string' ? value : '';
};
function SourcePicker({
    projectId,
    rows,
    add,
}: {
    projectId: string;
    rows: Row[];
    add: (s: Source) => void;
}) {
    const money = useCurrencyFormat();
    const [sources, setSources] = useState<Source[]>([]);
    const [q, setQ] = useState('');
    const [page, setPage] = useState(1);
    const [last, setLast] = useState(1);
    const [busy, setBusy] = useState(true);
    const [error, setError] = useState('');
    useEffect(() => {
        let active = true;
        const timer = setTimeout(() => {
            setBusy(true);
            api<Source[]>(
                `projects/${projectId}/asset-cost-sources?page=${page}&q=${encodeURIComponent(q)}`,
            )
                .then((r) => {
                    if (active) {
                        setSources(r.data);
                        setLast(r.meta?.last_page ?? 1);
                        setError('');
                    }
                })
                .catch((e) => {
                    if (active) setError(errorText(e));
                })
                .finally(() => {
                    if (active) setBusy(false);
                });
        }, 250);
        return () => {
            active = false;
            clearTimeout(timer);
        };
    }, [projectId, page, q]);
    return (
        <fieldset className="space-y-3 rounded border p-3">
            <legend>Pilih sumber PO proyek ini</legend>
            <FormField label="Cari nomor PO atau kode anggaran">
                <Input
                    value={q}
                    onChange={(e) => {
                        setQ(e.target.value);
                        setPage(1);
                    }}
                />
            </FormField>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {busy ? (
                <LoadingNotice>Memuat sumber…</LoadingNotice>
            ) : (
                <ul className="divide-y">
                    {sources.map((s) => (
                        <li
                            key={s.allocation_id}
                            className="flex flex-wrap items-center justify-between gap-2 py-2"
                        >
                            <div>
                                <p>
                                    {s.po_number} · {s.budget_code} · alokasi{' '}
                                    {s.allocation_id}
                                </p>
                                <p className="text-muted-foreground">
                                    Actual {money(s.actual_idr)} · sisa untuk
                                    alokasi aset {money(s.available_idr)}
                                </p>
                                {!s.eligible && (
                                    <p className="status-pill status-wait mt-2 whitespace-normal">
                                        Sumber tidak memenuhi syarat.
                                    </p>
                                )}
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    !s.eligible ||
                                    BigInt(s.available_idr) <= 0n ||
                                    rows.some(
                                        (r) =>
                                            r.allocation_id === s.allocation_id,
                                    )
                                }
                                onClick={() => add(s)}
                            >
                                Tambahkan
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            {!busy && !sources.length && (
                <p>Belum ada sumber PO approved pada proyek ini.</p>
            )}
            <div className="flex items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    disabled={busy || page <= 1}
                    onClick={() => setPage((n) => n - 1)}
                >
                    Sebelumnya
                </Button>
                <span>
                    {page}/{last}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    disabled={busy || page >= last}
                    onClick={() => setPage((n) => n + 1)}
                >
                    Berikutnya
                </Button>
            </div>
        </fieldset>
    );
}

export default function AssetCosts({
    assetId,
    projectId,
    assetVersion,
    available,
    files,
}: {
    assetId: string;
    projectId: string;
    assetVersion: number;
    available: boolean;
    files: EngineeringDocument[];
}) {
    const money = useCurrencyFormat();
    const [review, setReview] = useState<Review>();
    const [summary, setSummary] = useState<Summary>();
    const [revision, setRevision] = useState(0);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [mode, setMode] = useState<'allocate' | 'verify' | 'history'>();
    const [rows, setRows] = useState<Row[]>([]);
    const [history, setHistory] = useState<Entry[]>([]);
    const [historyPage, setHistoryPage] = useState(1);
    const [historyLast, setHistoryLast] = useState(1);
    useEffect(() => {
        if (!available) return;
        let active = true;
        Promise.all([
            api<Review>(`assets/${assetId}/costs`),
            api<Summary>(`projects/${projectId}/asset-cost-summary`),
        ])
            .then(([r, s]) => {
                if (active) {
                    setReview(r.data);
                    setSummary(s.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (active) {
                    setReview(undefined);
                    setError(errorText(e));
                }
            });
        return () => {
            active = false;
        };
    }, [assetId, projectId, assetVersion, available, revision]);
    useEffect(() => {
        if (mode !== 'history') return;
        let active = true;
        api<Entry[]>(`assets/${assetId}/costs/history?page=${historyPage}`)
            .then((r) => {
                if (active) {
                    setHistory(r.data);
                    setHistoryLast(r.meta?.last_page ?? 1);
                }
            })
            .catch((e) => {
                if (active) setError(errorText(e));
            });
        return () => {
            active = false;
        };
    }, [assetId, mode, historyPage, revision]);
    if (!available)
        return (
            <p role="status">
                Alokasi nilai aset menunggu penerapan migrasi oleh operator.
            </p>
        );
    function openAllocation() {
        if (!review) return;
        setRows(
            review.allocations.map((a) => ({
                allocation_id: a.allocation_id,
                amount_idr: a.amount_idr,
                source_event_id: a.source?.source_event_id ?? null,
                label: `${a.source?.po_number ?? 'Sumber tidak tersedia'} · ${a.source?.budget_code ?? ''} · alokasi ${a.allocation_id}`,
            })),
        );
        setError('');
        setMode('allocate');
    }
    async function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!review) return;
        setBusy(true);
        setError('');
        const data = new FormData(event.currentTarget);
        try {
            const common = {
                asset_version: review.asset_version,
                cost_version: review.cost_version,
                reason: textField(data, 'reason'),
            };
            if (mode === 'allocate') {
                await api(`assets/${assetId}/costs`, 'POST', {
                    ...common,
                    allocations: rows.map((r) => ({
                        allocation_id: r.allocation_id,
                        amount_idr: r.amount_idr,
                        source_event_id: r.source_event_id,
                    })),
                });
            } else {
                await api(`assets/${assetId}/costs/verify`, 'POST', {
                    ...common,
                    basis_hash: review.basis_hash,
                    document_id: textField(data, 'document_id'),
                });
            }
            setMode(undefined);
            setRevision((n) => n + 1);
        } catch (e) {
            setError(errorText(e));
        } finally {
            setBusy(false);
        }
    }
    return (
        <section className="space-y-3 rounded-lg border bg-muted/20 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h4 className="font-semibold">
                    Nilai aset dan rekonsiliasi PO
                </h4>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={busy}
                    onClick={() => setRevision((n) => n + 1)}
                >
                    Muat ulang nilai
                </Button>
            </div>
            <p className="text-sm text-muted-foreground">
                Alokasi memakai actual PO approved dari proyek aset ini. Nilai
                ini tidak menambah actual, melakukan depresiasi, atau
                mem-posting kapitalisasi akuntansi.
            </p>
            {error && !mode && <ErrorNotice>{error}</ErrorNotice>}
            {!review && !error && (
                <LoadingNotice>Memuat nilai aset…</LoadingNotice>
            )}
            {review && (
                <>
                    <p role="status" className="font-medium">
                        {assetCostLabels[review.status] ?? review.status} ·
                        versi nilai {review.cost_version} ·{' '}
                        {money(review.total_idr)}
                    </p>
                    {summary && (
                        <div className="grid gap-2 text-sm sm:grid-cols-3">
                            {[
                                [
                                    'Sumber PO proyek yang direkonsiliasi',
                                    summary.eligible_idr,
                                ],
                                [
                                    'Dialokasikan ke seluruh aset proyek',
                                    summary.allocated_idr,
                                ],
                                [
                                    'Sisa sumber untuk alokasi',
                                    summary.available_idr,
                                ],
                            ].map(([label, value]) => (
                                <p key={label} className="rounded border p-2">
                                    {label}
                                    <br />
                                    <strong>{money(value)}</strong>
                                </p>
                            ))}
                        </div>
                    )}
                    {summary && summary.invalid_sources > 0 && (
                        <p
                            role="alert"
                            className="status-pill status-wait whitespace-normal"
                        >
                            {summary.invalid_sources} sumber PO memerlukan
                            pemeriksaan ledger.
                        </p>
                    )}
                    <ul className="divide-y">
                        {review.allocations.map((a) => (
                            <li
                                key={a.allocation_id}
                                className="space-y-1 py-2"
                            >
                                <p>
                                    {a.source?.po_number ??
                                        'Sumber tidak tersedia'}{' '}
                                    · {a.source?.budget_code} · alokasi{' '}
                                    {a.allocation_id}:{' '}
                                    <strong>{money(a.amount_idr)}</strong>
                                </p>
                                {a.source && (
                                    <p className="text-sm text-muted-foreground">
                                        Nilai sumber{' '}
                                        {money(a.source.actual_idr)} · total
                                        seluruh aset{' '}
                                        {money(a.source.allocated_idr)} · event
                                        sumber {a.source.source_event_id}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                    {review.last_verification && (
                        <p className="text-xs text-muted-foreground">
                            Verifikasi nilai terakhir:{' '}
                            {review.last_verification.created_at}. Status di
                            atas mengikuti dasar sumber PO saat ini.
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        {review.can_allocate && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={openAllocation}
                            >
                                Atur alokasi nilai
                            </Button>
                        )}
                        {review.can_verify && (
                            <Button
                                type="button"
                                onClick={() => {
                                    setError('');
                                    setMode('verify');
                                }}
                            >
                                Verifikasi nilai aset
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setError('');
                                setHistoryPage(1);
                                setMode('history');
                            }}
                        >
                            Riwayat nilai
                        </Button>
                    </div>
                </>
            )}
            <Dialog
                open={!!mode}
                onOpenChange={(v) => {
                    if (!v && !busy) setMode(undefined);
                }}
            >
                <DialogContent className="workspace-content max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            {mode === 'allocate'
                                ? 'Atur alokasi nilai aset'
                                : mode === 'verify'
                                  ? 'Verifikasi nilai aset'
                                  : 'Riwayat nilai aset'}
                        </DialogTitle>
                        <DialogDescription>
                            {mode === 'verify'
                                ? 'Verifikasi teknis harus selesai. Verifikator berbeda dari pencatat/pengoreksi teknis dan pengalokasi nilai.'
                                : 'Alokasi dibatasi nilai sumber bersama seluruh aset. Perubahan sumber PO memerlukan peninjauan ulang.'}
                        </DialogDescription>
                    </DialogHeader>
                    {error && <ErrorNotice>{error}</ErrorNotice>}
                    {mode === 'history' ? (
                        <>
                            <ul className="divide-y">
                                {history.map((h) => (
                                    <li
                                        key={`${h.kind}-${h.id}`}
                                        className="space-y-1 py-3"
                                    >
                                        <p>
                                            {h.kind === 'allocation'
                                                ? 'Perubahan alokasi'
                                                : h.kind === 'source_change'
                                                  ? 'Perubahan sumber PO'
                                                  : 'Verifikasi nilai'}{' '}
                                            · versi {h.cost_version} ·{' '}
                                            {h.created_at}
                                        </p>
                                        <p>
                                            {h.kind === 'source_change'
                                                ? (assetCostLabels[h.reason] ??
                                                  h.reason)
                                                : h.reason}
                                        </p>
                                        <p className="text-xs break-all text-muted-foreground">
                                            SHA-256: {h.snapshot_hash}
                                        </p>
                                        {h.document_id && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() =>
                                                    void downloadDocument({
                                                        id: h.document_id!,
                                                    }).catch((e) =>
                                                        setError(errorText(e)),
                                                    )
                                                }
                                            >
                                                Unduh bukti verifikasi
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                            {!history.length && <p>Belum ada riwayat nilai.</p>}
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={historyPage <= 1}
                                    onClick={() => setHistoryPage((n) => n - 1)}
                                >
                                    Sebelumnya
                                </Button>
                                <span>
                                    {historyPage}/{historyLast}
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={historyPage >= historyLast}
                                    onClick={() => setHistoryPage((n) => n + 1)}
                                >
                                    Berikutnya
                                </Button>
                            </div>
                        </>
                    ) : (
                        <ValidatedForm className="space-y-4" onSubmit={save}>
                            <fieldset disabled={busy} className="space-y-4">
                                {mode === 'allocate' ? (
                                    <>
                                        <SourcePicker
                                            projectId={projectId}
                                            rows={rows}
                                            add={(s) =>
                                                setRows((r) => [
                                                    ...r,
                                                    {
                                                        allocation_id:
                                                            s.allocation_id,
                                                        source_event_id:
                                                            s.source_event_id,
                                                        amount_idr: '',
                                                        label: `${s.po_number} · ${s.budget_code} · alokasi ${s.allocation_id}`,
                                                    },
                                                ])
                                            }
                                        />
                                        {rows.length > 0 && (
                                            <div
                                                className="overflow-x-auto rounded-md border"
                                                role="region"
                                                aria-label="Isian alokasi biaya aset"
                                                tabIndex={0}
                                            >
                                                <table className="min-w-[36rem] text-sm">
                                                    <caption className="sr-only">
                                                        Alokasi biaya aset
                                                    </caption>
                                                    <thead>
                                                        <tr>
                                                            <th scope="col">
                                                                Sumber alokasi
                                                            </th>
                                                            <th scope="col">
                                                                Nilai (IDR)
                                                            </th>
                                                            <th scope="col">
                                                                Aksi
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {rows.map(
                                                            (r, index) => (
                                                                <tr
                                                                    key={
                                                                        r.allocation_id
                                                                    }
                                                                >
                                                                    <td>
                                                                        {
                                                                            r.label
                                                                        }
                                                                    </td>
                                                                    <td>
                                                                        <FormField
                                                                            hideLabel
                                                                            label={`${r.label} — nilai IDR`}
                                                                        >
                                                                            <Input
                                                                                name={`allocations.${index}.amount_idr`}
                                                                                className="text-right tabular-nums"
                                                                                inputMode="numeric"
                                                                                pattern="[1-9][0-9]{0,22}"
                                                                                required
                                                                                value={
                                                                                    r.amount_idr
                                                                                }
                                                                                onChange={(
                                                                                    e,
                                                                                ) =>
                                                                                    setRows(
                                                                                        (
                                                                                            list,
                                                                                        ) =>
                                                                                            list.map(
                                                                                                (
                                                                                                    v,
                                                                                                ) =>
                                                                                                    v.allocation_id ===
                                                                                                    r.allocation_id
                                                                                                        ? {
                                                                                                              ...v,
                                                                                                              amount_idr:
                                                                                                                  e
                                                                                                                      .target
                                                                                                                      .value,
                                                                                                          }
                                                                                                        : v,
                                                                                            ),
                                                                                    )
                                                                                }
                                                                            />
                                                                        </FormField>
                                                                    </td>
                                                                    <td>
                                                                        <Button
                                                                            type="button"
                                                                            variant="outline"
                                                                            onClick={() =>
                                                                                setRows(
                                                                                    (
                                                                                        list,
                                                                                    ) =>
                                                                                        list.filter(
                                                                                            (
                                                                                                v,
                                                                                            ) =>
                                                                                                v.allocation_id !==
                                                                                                r.allocation_id,
                                                                                        ),
                                                                                )
                                                                            }
                                                                        >
                                                                            Lepas
                                                                            alokasi
                                                                        </Button>
                                                                    </td>
                                                                </tr>
                                                            ),
                                                        )}
                                                    </tbody>
                                                </table>
                                            </div>
                                        )}
                                        {!rows.length && (
                                            <p>
                                                Seluruh alokasi akan dilepas.
                                                Riwayat sebelumnya tetap
                                                disimpan.
                                            </p>
                                        )}
                                    </>
                                ) : (
                                    <>
                                        <FormField label="Bukti privat aset">
                                            <select
                                                name="document_id"
                                                required
                                                className="h-10 w-full rounded border bg-background px-2"
                                            >
                                                <option value="">
                                                    Pilih bukti
                                                </option>
                                                {files.map((f) => (
                                                    <option
                                                        key={f.id}
                                                        value={f.id}
                                                    >
                                                        {f.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </FormField>
                                        <p className="text-xs break-all text-muted-foreground">
                                            Dasar verifikasi SHA-256:{' '}
                                            {review?.basis_hash}
                                        </p>
                                    </>
                                )}
                                <FormField label="Alasan">
                                    <Input
                                        name="reason"
                                        required
                                        maxLength={2000}
                                    />
                                </FormField>
                                <Button
                                    type="submit"
                                    disabled={busy || !review}
                                >
                                    {busy ? 'Menyimpan…' : 'Konfirmasi'}
                                </Button>
                            </fieldset>
                        </ValidatedForm>
                    )}
                </DialogContent>
            </Dialog>
        </section>
    );
}
