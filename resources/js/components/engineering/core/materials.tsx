import { useCurrencyFormat, useQuantityFormat } from './currency-format';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { ActionForm, Field, Panel, formatDateTime, states } from './ui';
import type { MaterialUnit, Work } from './types';
import SppRecording from './spp-recording';
import type { SppSummary } from './spp-recording';
import RabGrid from './rab-grid';

type Version = {
    id: number;
    number: number;
    status: string;
    created_by: number;
    description: string;
    budget_code: string | null;
    vendor: string | null;
    specification: string | null;
    required_date: string;
    priority: string;
    quantity: string;
    unit: string;
    estimate_price: string | null;
    estimate_subtotal: string | null;
    is_current: boolean;
    can_resolve: boolean;
    external_resolution?: string | null;
    external_reference?: string | null;
    reason: string;
};
export type Item = {
    id: string;
    code: string;
    version: number;
    active: Version | null;
    used: string | null;
    used_by_unit: { unit: string; quantity: string }[];
    coverage_status:
        | 'unit_mismatch'
        | 'not_recorded'
        | 'over_recorded'
        | 'covered'
        | 'partial';
    remaining: string | null;
    versions: Version[];
    processes: {
        id: number;
        status: string;
        item_version_id: number;
        reason: string | null;
    }[];
    spps: {
        id: number;
        number: string;
        quantity: string;
        unit: string;
        item_version_number: number;
        status: string;
        active: boolean;
    }[];
};
type Material = {
    budget_codes: string[];
    material_units: MaterialUnit[];
    year: number;
    rab_years: number[];
    estimate_summary: {
        priced_items: number;
        unpriced_items: number;
        known_subtotal: string | null;
        total: string | null;
    };
    items: Item[];
    spps: SppSummary[];
    actual: null;
    integration_available: boolean;
    events: {
        id: number;
        entity: string;
        event: string;
        reason: string;
        created_at: string;
    }[];
};
const coverageLabels: Record<Item['coverage_status'], string> = {
    unit_mismatch: 'Satuan berbeda',
    not_recorded: 'Belum tercatat',
    over_recorded: 'Melebihi kebutuhan',
    covered: 'Tercakup seluruhnya',
    partial: 'Tercakup sebagian',
};
const materialEvents: Record<string, string> = {
    item_saved: 'Kebutuhan disimpan',
    revision_proposed: 'Revisi kebutuhan diajukan',
    impact_resolved: 'Dampak diselesaikan',
    revision_returned: 'Revisi dikembalikan',
    process_start: 'Proses SPP dimulai',
    process_cancel: 'Proses SPP dibatalkan',
    recorded: 'SPP dicatat',
    approve: 'SPP disetujui',
    cancel: 'SPP dibatalkan',
    budget_proposed: 'Alokasi Budget diajukan',
    budget_recommend: 'Alokasi direkomendasikan',
    budget_approve: 'Alokasi disetujui',
    budget_return: 'Alokasi dikembalikan',
    corrected: 'SPP dikoreksi',
    return: 'Isi SPP dikembalikan',
    reject: 'Isi SPP ditolak',
    handoff: 'Serah terima Procurement',
};

function ImpactChanges({
    active,
    proposed,
}: {
    active: Version;
    proposed: Version;
}) {
    const qty = useQuantityFormat();
    const fields = [
        ['description', 'Nama material/jasa'],
        ['budget_code', 'Kode Budget'],
        ['vendor', 'Vendor'],
        ['specification', 'Spesifikasi'],
        ['required_date', 'Tanggal dibutuhkan'],
        ['priority', 'Prioritas'],
        ['quantity', 'Kuantitas'],
        ['unit', 'Satuan'],
        ['estimate_price', 'Harga estimasi IDR'],
    ] as const;
    return (
        <dl className="space-y-2 break-words">
            {fields
                .filter(([field]) => active[field] !== proposed[field])
                .map(([field, label]) => (
                    <div key={field} className="grid gap-1 sm:grid-cols-3">
                        <dt className="font-medium">{label}</dt>
                        <dd>
                            <span className="text-muted-foreground">
                                Aktif:{' '}
                            </span>
                            {field === 'quantity'
                                ? qty(active[field], 'Belum diisi')
                                : (active[field] ?? 'Belum diisi')}
                        </dd>
                        <dd>
                            <span className="text-muted-foreground">
                                Usulan:{' '}
                            </span>
                            {field === 'quantity'
                                ? qty(proposed[field], 'Belum diisi')
                                : (proposed[field] ?? 'Belum diisi')}
                        </dd>
                    </div>
                ))}
        </dl>
    );
}

export default function Materials({
    work,
    me,
    refresh,
    section,
    requestedYear,
    requestedSpp,
}: {
    work: Work;
    me: Me;
    refresh: () => void;
    section: 'rab' | 'materials';
    requestedYear: string | null;
    requestedSpp: string | null;
}) {
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const [year, setYear] = useState(
        requestedYear && /^(20[0-9]{2}|21[0-9]{2}|2200)$/.test(requestedYear)
            ? requestedYear
            : String(work.budget_year ?? new Date().getFullYear()),
    );
    const [yearChoice, setYearChoice] = useState(year);
    const [data, setData] = useState<Material>();
    const [error, setError] = useState('');
    const [dirty, setDirty] = useState(false);
    const [selected, setSelected] = useState<string>();
    const [revision, setRevision] = useState(0);
    const path = `core/materials/${work.id}`;
    const can = (permission: string) =>
        work.can_operate !== false && me.permissions.includes(permission);
    const canRead =
        !!me.business_monitor || me.permissions.includes('rab.view');
    const isRab = section === 'rab';
    const units = data?.material_units ?? [];
    const editable =
        work.approval_status === 'approved' &&
        !['completed', 'cancelled'].includes(work.work_status);
    useEffect(() => {
        if (!canRead) return;
        let live = true;
        setError('');
        api<Material>(`${path}?year=${encodeURIComponent(year)}`)
            .then((r) => {
                if (live) setData(r.data);
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, year, revision, canRead]);
    if (!canRead)
        return (
            <Panel title="RAB kebutuhan">
                Rincian kebutuhan material memerlukan izin baca RAB.
            </Panel>
        );
    return (
        <div className="space-y-4">
            <Panel
                title={
                    isRab ? 'RAB kebutuhan material' : 'Material dan proses SPP'
                }
            >
                <form
                    className="flex flex-wrap items-end gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (yearChoice !== year) {
                            if (dirty) return;
                            setSelected(undefined);
                            setData(undefined);
                            setError('');
                            setYear(yearChoice);
                        }
                    }}
                >
                    <label className="grid gap-1 text-sm">
                        Tahun Budget
                        <Input
                            type="number"
                            required
                            value={yearChoice}
                            min="2000"
                            max="2200"
                            list="existing-rab-years"
                            onChange={(event) =>
                                setYearChoice(event.target.value)
                            }
                        />
                        <datalist id="existing-rab-years">
                            {data?.rab_years.map((value) => (
                                <option key={value} value={value} />
                            ))}
                        </datalist>
                    </label>
                    <Button type="submit" variant="outline" disabled={dirty}>
                        Buka RAB tahun
                    </Button>
                </form>
                <p className="text-sm text-muted-foreground">
                    Tahun {year} ·{' '}
                    {data?.rab_years.includes(Number(year))
                        ? 'RAB tersedia'
                        : 'RAB baru jika kebutuhan disimpan'}
                </p>
                {isRab && data && (
                    <dl className="grid gap-3 rounded-lg border bg-muted/20 p-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt className="text-muted-foreground">
                                Subtotal estimasi diketahui (IDR)
                            </dt>
                            <dd className="font-medium">
                                {data.estimate_summary.known_subtotal ??
                                    'Belum tersedia'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Item tanpa harga
                            </dt>
                            <dd className="font-medium">
                                {data.estimate_summary.unpriced_items}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Total estimasi (IDR)
                            </dt>
                            <dd className="font-medium">
                                {data.estimate_summary.total ?? 'Belum lengkap'}
                            </dd>
                        </div>
                    </dl>
                )}
                {error && <ErrorNotice>{error}</ErrorNotice>}
                {!data && !error && (
                    <LoadingNotice>Memuat kebutuhan…</LoadingNotice>
                )}
                {isRab &&
                    can('rab.manage') &&
                    editable &&
                    data &&
                    !error &&
                    units.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Belum ada satuan aktif. Minta Administrator menambah
                            atau mengaktifkan satuan di Konfigurasi.
                        </p>
                    )}
                {isRab && data && (
                    <RabGrid
                        key={year}
                        items={data.items}
                        budgetCodes={data.budget_codes}
                        units={units}
                        path={path}
                        year={year}
                        editable={editable && can('rab.manage')}
                        selected={selected}
                        select={setSelected}
                        editing={setDirty}
                        saved={() => {
                            setRevision((value) => value + 1);
                            refresh();
                        }}
                    />
                )}
                {!isRab && data?.items.length === 0 && (
                    <p>Belum ada kebutuhan material pada tahun ini.</p>
                )}
                {!isRab && !!data?.items.length && (
                    <div
                        className="overflow-x-auto rounded-md border"
                        tabIndex={0}
                        aria-label="Cakupan kebutuhan material"
                    >
                        <table className="w-full min-w-[660px] text-sm">
                            <caption className="sr-only">
                                Kebutuhan RAB dan cakupan SPP
                            </caption>
                            <thead>
                                <tr>
                                    {[
                                        'Item RAB',
                                        'Kebutuhan',
                                        'Dicatat di SPP',
                                        'Sisa',
                                        'Satuan',
                                        'Cakupan',
                                        'Aksi',
                                    ].map((title) => (
                                        <th key={title} scope="col">
                                            {title}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {data.items.map((item) => (
                                    <tr
                                        key={item.id}
                                        className={
                                            item.id === selected
                                                ? 'bg-muted'
                                                : ''
                                        }
                                    >
                                        <td>
                                            {item.code} ·{' '}
                                            {item.active?.description}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {qty(item.active?.quantity, '—')}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {qty(item.used, 'Beda satuan')}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {qty(item.remaining, '—')}
                                        </td>
                                        <td>{item.active?.unit ?? '—'}</td>
                                        <td>
                                            {
                                                coverageLabels[
                                                    item.coverage_status
                                                ]
                                            }
                                        </td>
                                        <td>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                aria-expanded={
                                                    item.id === selected
                                                }
                                                onClick={() =>
                                                    setSelected(
                                                        item.id === selected
                                                            ? undefined
                                                            : item.id,
                                                    )
                                                }
                                            >
                                                {item.id === selected
                                                    ? 'Tutup'
                                                    : `Detail ${item.code}`}
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {data?.items
                    .filter((item) => item.id === selected)
                    .map((item) => (
                        <article
                            key={item.id}
                            className="space-y-3 rounded-lg border p-4"
                        >
                            <h3 className="font-semibold">
                                {item.code} · {item.active?.description}
                            </h3>
                            <p>
                                Kebutuhan {qty(item.active?.quantity)}{' '}
                                {item.active?.unit} · Dicatat di SPP{' '}
                                {qty(item.used, 'Beda satuan')} · Sisa{' '}
                                {qty(item.remaining, 'Belum tersedia')}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Cakupan SPP:{' '}
                                {coverageLabels[item.coverage_status]}
                            </p>
                            {item.used === null && (
                                <p className="text-sm text-muted-foreground">
                                    Kuantitas SPP per satuan:{' '}
                                    {item.used_by_unit
                                        .map(
                                            (group) =>
                                                `${qty(group.quantity)} ${group.unit}`,
                                        )
                                        .join(' · ')}
                                    . Sisa belum dapat dihitung karena satuan
                                    berbeda.
                                </p>
                            )}
                            <p className="text-sm">
                                Harga estimasi:{' '}
                                {money(
                                    item.active?.estimate_price,
                                    'IDR',
                                    'Belum diisi',
                                )}{' '}
                                · Subtotal{' '}
                                {money(
                                    item.active?.estimate_subtotal,
                                    'IDR',
                                    'Belum tersedia',
                                )}{' '}
                                · Versi aktif {item.active?.number}
                            </p>
                            {item.spps.map((s) => (
                                <p key={s.id} className="text-sm">
                                    SPP {s.number} · {qty(s.quantity)} {s.unit}{' '}
                                    · Versi {s.item_version_number} ·{' '}
                                    {states[s.status] ?? s.status}
                                    {s.active === false
                                        ? ' · Baris historis dikeluarkan'
                                        : ''}
                                </p>
                            ))}
                            {!isRab &&
                                can('spp.record') &&
                                editable &&
                                (item.processes.some(
                                    (process) =>
                                        process.status === 'in_process',
                                ) ||
                                    !item.versions.some(
                                        (version) =>
                                            version.status ===
                                            'awaiting_impact',
                                    )) && (
                                    <ActionForm
                                        label="Catat proses SPP"
                                        submit={async (v) => {
                                            await api(
                                                `${path}/items/${item.id}/process`,
                                                'POST',
                                                { ...v, version: item.version },
                                            );
                                            setRevision((n) => n + 1);
                                            refresh();
                                        }}
                                    >
                                        <Field
                                            name="action"
                                            label="Proses"
                                            options={
                                                item.processes.some(
                                                    (process) =>
                                                        process.status ===
                                                        'in_process',
                                                )
                                                    ? [
                                                          {
                                                              value: 'cancel',
                                                              label: 'Batalkan proses dengan alasan',
                                                          },
                                                      ]
                                                    : [
                                                          {
                                                              value: 'start',
                                                              label: 'Mulai Proses SPP dan simpan snapshot',
                                                          },
                                                      ]
                                            }
                                        />
                                        <Field
                                            name="reason"
                                            label="Alasan/catatan proses"
                                        />
                                    </ActionForm>
                                )}
                            {item.processes.map((process) => (
                                <p
                                    key={process.id}
                                    className="text-sm text-muted-foreground"
                                >
                                    Proses SPP ·{' '}
                                    {states[process.status] ?? process.status} ·
                                    Versi basis{' '}
                                    {item.versions.find(
                                        (version) =>
                                            version.id ===
                                            process.item_version_id,
                                    )?.number ?? '—'}
                                    {process.reason
                                        ? ` · ${process.reason}`
                                        : ''}
                                </p>
                            ))}
                            {item.versions.some(
                                (version) =>
                                    version.status === 'awaiting_impact',
                            ) && (
                                <p className="text-sm font-medium">
                                    Menunggu pemeriksaan dampak. Versi aktif
                                    tetap berlaku.
                                </p>
                            )}
                            <details>
                                <summary>Riwayat versi kebutuhan</summary>
                                <div className="space-y-3 py-3">
                                    {item.versions.map((v) => (
                                        <div
                                            key={v.id}
                                            className="rounded border p-3"
                                        >
                                            <p>
                                                Versi {v.number} ·{' '}
                                                {v.is_current
                                                    ? 'Aktif saat ini'
                                                    : v.status === 'active' ||
                                                        v.status ===
                                                            'superseded'
                                                      ? 'Historis'
                                                      : (states[v.status] ??
                                                        v.status)}{' '}
                                                · {v.description} ·{' '}
                                                {qty(v.quantity)} {v.unit}
                                            </p>
                                            <p className="text-sm">
                                                Tanggal butuh {v.required_date}{' '}
                                                · Vendor {v.vendor ?? '—'} ·
                                                Harga{' '}
                                                {money(
                                                    v.estimate_price,
                                                    'IDR',
                                                    'Belum diisi',
                                                )}
                                            </p>
                                            <p className="text-sm">
                                                {v.reason}
                                            </p>
                                            {v.external_resolution && (
                                                <p className="text-sm">
                                                    Tindak lanjut:{' '}
                                                    {v.external_resolution} ·{' '}
                                                    {v.external_reference}
                                                </p>
                                            )}
                                            {v.status === 'awaiting_impact' &&
                                                item.active && (
                                                    <div className="space-y-1 rounded-md bg-muted/40 p-2 text-sm">
                                                        <ImpactChanges
                                                            active={item.active}
                                                            proposed={v}
                                                        />
                                                        <p>
                                                            SPP terkait:{' '}
                                                            {item.spps.length
                                                                ? item.spps
                                                                      .map(
                                                                          (
                                                                              spp,
                                                                          ) =>
                                                                              `${spp.number} (${qty(spp.quantity)} ${spp.unit}, ${states[spp.status] ?? spp.status}${spp.active === false ? ', baris historis' : ''})`,
                                                                      )
                                                                      .join(
                                                                          ' · ',
                                                                      )
                                                                : 'Belum tercatat'}
                                                        </p>
                                                    </div>
                                                )}
                                            {isRab &&
                                                editable &&
                                                v.can_resolve && (
                                                    <ActionForm
                                                        label="Selesaikan pemeriksaan dampak"
                                                        submit={async (
                                                            values,
                                                        ) => {
                                                            await api(
                                                                `${path}/revisions/${v.id}/resolve`,
                                                                'POST',
                                                                {
                                                                    ...values,
                                                                    version:
                                                                        item.version,
                                                                    accept:
                                                                        values.accept ===
                                                                        'yes',
                                                                },
                                                            );
                                                            setRevision(
                                                                (n) => n + 1,
                                                            );
                                                            refresh();
                                                        }}
                                                    >
                                                        <Field
                                                            name="accept"
                                                            label="Hasil"
                                                            options={[
                                                                {
                                                                    value: 'yes',
                                                                    label: 'Dampak selesai, aktifkan versi ini',
                                                                },
                                                                {
                                                                    value: 'no',
                                                                    label: 'Kembalikan usulan',
                                                                },
                                                            ]}
                                                        />
                                                        <Field
                                                            name="external_reference"
                                                            label="Referensi koordinasi Purchasing/proses eksternal"
                                                        />
                                                        <Field
                                                            name="resolution"
                                                            label="Tindak lanjut dan bukti penyelesaian dampak"
                                                            multiline
                                                        />
                                                    </ActionForm>
                                                )}
                                        </div>
                                    ))}
                                </div>
                            </details>
                        </article>
                    ))}
            </Panel>
            {!isRab && data && !error && (
                <SppRecording
                    key={year}
                    work={work}
                    me={me}
                    year={Number(year)}
                    items={data.items}
                    spps={data.spps}
                    requestedSpp={
                        year === requestedYear
                            ? Number(requestedSpp) || undefined
                            : undefined
                    }
                    editable={editable}
                    saved={() => {
                        setRevision((n) => n + 1);
                        refresh();
                    }}
                />
            )}
            <Panel title="Riwayat material Project">
                {data?.events.map((e) => (
                    <p className="border-b py-2 text-sm" key={e.id}>
                        {formatDateTime(
                            e.created_at.includes('T')
                                ? e.created_at
                                : e.created_at.replace(' ', 'T') + 'Z',
                        )}{' '}
                        ·{' '}
                        {materialEvents[e.event] ?? states[e.event] ?? e.event}{' '}
                        · {e.reason}
                    </p>
                ))}
            </Panel>
        </div>
    );
}
