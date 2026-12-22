import { Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { api, engineeringRequestKey } from '@/api/engineering';
import type { ReactNode } from 'react';
import type { Me, Result } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import type { Currency, MaterialUnit, Work } from './types';
import {
    quantityInputValue,
    useCurrencyFormat,
    useQuantityFormat,
} from './currency-format';
import { ActionForm, Field, Panel, PanelSection } from './ui';

type Receipt = {
    id: number;
    kind: 'receipt' | 'return';
    reference: string;
    occurred_on: string;
    quantity: string;
    recorded_by: number;
    status: string;
    evidence_id?: number;
};
type Allocation = {
    spp_item_id: number;
    spp_number: string;
    quantity: string;
    reconciliation_required?: boolean;
};
type Line = {
    reference: string;
    description: string;
    unit: string;
    quantity: string;
    unit_price?: string;
    amount?: string;
    discount?: string;
    vat?: string;
    extra?: string;
    vat_noncreditable?: boolean;
    unlinked_reason?: string;
    allocations: Allocation[];
    received: string;
    remaining: string;
    receipts: Receipt[];
};
type Order = {
    id: number;
    evidence_id?: number;
    number: string;
    vendor: string;
    ordered_on: string;
    currency: string;
    total_idr?: string;
    promise_date?: string;
    rate?: string;
    recorded_by: number;
    updated_by: number;
    status: string;
    version: number;
    lines: Line[];
};
type Item = {
    id: number;
    status: string;
    number: string;
    description: string;
    unit: string;
    quantity: string;
    ordered: string;
    remaining: string;
    spp_id?: number;
    spp_project_id?: number;
    year?: number;
};
export type Procurement = {
    orders: Order[];
    spp_items: Item[];
    actual_idr?: string | null;
    currencies?: Currency[];
    material_units?: MaterialUnit[];
};
type Option = { value: string; label: string };
type Evidence = {
    id: number;
    purpose: string;
    original_name: string;
    can_download: boolean;
};
type Event = {
    id: number;
    actor: string;
    action: string;
    created_at: string;
    changes: {
        reason?: string;
        before?: {
            version: number;
            number: string;
            lines: string;
            currency?: string;
        };
    };
};

const status: Record<string, string> = {
    pending: 'Menunggu keputusan',
    approved: 'Disetujui',
    returned: 'Dikembalikan',
    cancelled: 'Dibatalkan',
    verified: 'Terverifikasi',
    rejected: 'Ditolak',
    voided: 'Dikoreksi',
};
const actions: Record<string, string> = {
    recorded: 'PO dicatat',
    corrected: 'PO dikoreksi',
    approved: 'PO disetujui',
    returned: 'PO dikembalikan',
    cancelled: 'PO dibatalkan',
    movement_recorded: 'Transaksi dicatat',
    movement_verified: 'Transaksi diverifikasi',
    movement_rejected: 'Transaksi ditolak',
    movement_voided: 'Transaksi dikoreksi',
};

function OrderForm({
    order,
    items,
    evidence,
    currencies,
    units,
    path,
    saved,
}: {
    order?: Order;
    items: Item[];
    evidence: Option[];
    currencies: Currency[];
    units: MaterialUnit[];
    path: string;
    saved: (id: number) => void;
}) {
    const grid = useRef<HTMLDivElement>(null);
    const pendingRequest = useRef<{ body: string; key: string }>(null);
    const next = useRef(order?.lines.length ?? 1);
    const [currency, setCurrency] = useState(order?.currency ?? 'IDR');
    const currencyOptions = currencies
        .filter((entry) => entry.active || entry.code === order?.currency)
        .map((entry) => ({
            value: entry.code,
            label: `${entry.code} · ${entry.name} (${entry.symbol})${entry.active ? '' : ' · Nonaktif'}`,
        }));
    if (
        order &&
        !currencyOptions.some((entry) => entry.value === order.currency)
    ) {
        currencyOptions.push({
            value: order.currency,
            label: `${order.currency} · Historis`,
        });
    }
    const unitOptions = units.map((unit) => ({
        value: unit.code,
        label: `${unit.code} · ${unit.name}`,
    }));
    for (const item of items) {
        if (
            item.status === 'approved' &&
            !unitOptions.some((unit) => unit.value === item.unit)
        ) {
            unitOptions.push({
                value: item.unit,
                label: `${item.unit} · Satuan SPP historis`,
            });
        }
    }
    const selectedCurrency = currencies.find(
        (entry) => entry.code === currency,
    );
    const currencyLabel = selectedCurrency
        ? `${currency} (${selectedCurrency.symbol})`
        : currency;
    const [rows, setRows] = useState(() =>
        (order?.lines ?? [undefined]).map((line, index) => ({
            id: index,
            line,
            links: (line?.allocations ?? []).map((_, i) => i),
            nextLink: line?.allocations.length ?? 0,
        })),
    );
    return (
        <ActionForm
            stickyActions
            label={order ? 'Ajukan ulang PO' : 'Ajukan PO untuk persetujuan'}
            submit={async (v, form) => {
                const lines = rows.map(({ links }, index) => {
                    const prefix = `lines.${index}`;
                    return {
                        reference: v[`${prefix}.reference`],
                        description: v[`${prefix}.description`],
                        unit: v[`${prefix}.unit`],
                        quantity: v[`${prefix}.quantity`],
                        unit_price: v[`${prefix}.unit_price`],
                        discount: v[`${prefix}.discount`] || null,
                        extra: v[`${prefix}.extra`] || null,
                        vat: v[`${prefix}.vat`] || null,
                        vat_noncreditable:
                            v[`${prefix}.vat_noncreditable`] === 'yes',
                        unlinked_reason: v[`${prefix}.unlinked_reason`] || null,
                        allocations: links.map((_, linkIndex) => ({
                            spp_item_id: Number(
                                v[
                                    `${prefix}.allocations.${linkIndex}.spp_item_id`
                                ],
                            ),
                            quantity:
                                v[
                                    `${prefix}.allocations.${linkIndex}.quantity`
                                ],
                        })),
                    };
                });
                const body = {
                    number: v.number,
                    ordered_on: v.ordered_on,
                    vendor: v.vendor,
                    currency: v.currency,
                    rate: v.rate,
                    evidence_id: v.evidence_id,
                    reason: v.reason,
                    lines,
                    version: order?.version,
                };
                const fingerprint = JSON.stringify(body);
                if (pendingRequest.current?.body !== fingerprint)
                    pendingRequest.current = {
                        body: fingerprint,
                        key: engineeringRequestKey(),
                    };
                const { data } = await api<{ id: number }>(
                    order ? `${path}/orders/${order.id}` : `${path}/orders`,
                    order ? 'PATCH' : 'POST',
                    body,
                    pendingRequest.current.key,
                );
                pendingRequest.current = null;
                form.reset();
                saved(data.id);
            }}
        >
            <div className="grid gap-3 sm:grid-cols-2">
                <Field
                    label="Nomor PO resmi"
                    name="number"
                    value={order?.number}
                />
                <Field
                    label="Tanggal PO"
                    name="ordered_on"
                    type="date"
                    value={order?.ordered_on}
                />
                <Field label="Vendor" name="vendor" value={order?.vendor} />
                <Field
                    label="Mata uang"
                    name="currency"
                    value={currency}
                    options={currencyOptions}
                    onOptionChange={setCurrency}
                />
                <Field
                    key={currency}
                    label={`Kurs ${currency || 'valas'} ke IDR`}
                    name="rate"
                    type="number"
                    readOnly={currency === 'IDR'}
                    min="0.00000001"
                    step="0.00000001"
                    value={
                        currency === 'IDR'
                            ? '1'
                            : currency === order?.currency
                              ? order?.rate
                              : undefined
                    }
                />
                <Field
                    label="Bukti PO"
                    name="evidence_id"
                    options={evidence}
                    value={order?.evidence_id}
                />
            </div>
            <h4 className="font-medium">Item PO</h4>
            <div
                ref={grid}
                className="max-h-[55vh] overflow-auto rounded-md border"
                tabIndex={0}
                aria-label="Tabel isian PO"
            >
                <table className="w-full min-w-[980px] text-sm">
                    <caption className="sr-only">Item PO</caption>
                    <thead className="sticky top-0 z-10 bg-muted">
                        <tr>
                            {[
                                'Baris / Referensi',
                                'Nama barang',
                                'Satuan',
                                'Kuantitas',
                                `Harga satuan (${currencyLabel})`,
                                'Penyesuaian biaya',
                                'Alokasi',
                                'Aksi',
                            ].map((title) => (
                                <th key={title} scope="col">
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map(({ id, line, links }, index) => {
                            const prefix = `lines.${index}`;
                            const label = (field: string) =>
                                `${field}, baris ${index + 1}`;
                            const choices =
                                line?.unit &&
                                !unitOptions.some(
                                    (unit) => unit.value === line.unit,
                                )
                                    ? [
                                          ...unitOptions,
                                          {
                                              value: line.unit,
                                              label: `${line.unit} · Tersimpan`,
                                          },
                                      ]
                                    : unitOptions;
                            return (
                                <tr
                                    key={id}
                                    data-po-row={id}
                                    className="align-top"
                                >
                                    <td className="min-w-28">
                                        <span className="text-xs text-muted-foreground">
                                            {index + 1}
                                        </span>
                                        <Field
                                            name={`${prefix}.reference`}
                                            label={label('Referensi item PO')}
                                            value={line?.reference}
                                            hideLabel
                                        />
                                    </td>
                                    <td className="min-w-48">
                                        <Field
                                            name={`${prefix}.description`}
                                            label={label('Nama barang')}
                                            value={line?.description}
                                            hideLabel
                                        />
                                    </td>
                                    <td className="min-w-24">
                                        <Field
                                            name={`${prefix}.unit`}
                                            label={label('Satuan')}
                                            value={line?.unit}
                                            options={choices}
                                            hideLabel
                                        />
                                    </td>
                                    <td className="min-w-28">
                                        <Field
                                            name={`${prefix}.quantity`}
                                            label={label('Kuantitas PO')}
                                            value={quantityInputValue(
                                                line?.quantity,
                                            )}
                                            type="number"
                                            min="0.0001"
                                            step="0.0001"
                                            hideLabel
                                            inputClassName="text-right tabular-nums"
                                        />
                                    </td>
                                    <td className="min-w-32">
                                        <Field
                                            name={`${prefix}.unit_price`}
                                            label={label(
                                                `Harga satuan (${currencyLabel})`,
                                            )}
                                            value={line?.unit_price}
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            hideLabel
                                            inputClassName="text-right tabular-nums"
                                        />
                                    </td>
                                    <td className="min-w-44">
                                        <details>
                                            <summary className="cursor-pointer">
                                                Diskon / PPN / Biaya
                                            </summary>
                                            <div className="space-y-2 pt-2">
                                                {(
                                                    [
                                                        'discount',
                                                        'extra',
                                                        'vat',
                                                    ] as const
                                                ).map((field) => (
                                                    <Field
                                                        key={field}
                                                        name={`${prefix}.${field}`}
                                                        label={label(
                                                            {
                                                                discount:
                                                                    'Diskon item',
                                                                extra: 'Biaya tambahan item',
                                                                vat: 'PPN item',
                                                            }[field],
                                                        )}
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        required={false}
                                                        value={line?.[field]}
                                                        inputClassName="text-right tabular-nums"
                                                    />
                                                ))}
                                                <Field
                                                    name={`${prefix}.vat_noncreditable`}
                                                    label={label(
                                                        'PPN masuk biaya',
                                                    )}
                                                    value={
                                                        line?.vat_noncreditable
                                                            ? 'yes'
                                                            : 'no'
                                                    }
                                                    options={[
                                                        {
                                                            value: 'no',
                                                            label: 'Tidak',
                                                        },
                                                        {
                                                            value: 'yes',
                                                            label: 'Ya, tidak dapat dikreditkan',
                                                        },
                                                    ]}
                                                />
                                            </div>
                                        </details>
                                    </td>
                                    <td className="min-w-48">
                                        <p>{links.length} alokasi SPP</p>
                                        <Field
                                            name={`${prefix}.unlinked_reason`}
                                            label={label(
                                                'Alasan kuantitas belum tertaut',
                                            )}
                                            required={false}
                                            value={line?.unlinked_reason}
                                        />
                                    </td>
                                    <td>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            disabled={rows.length === 1}
                                            aria-label={label('Hapus item PO')}
                                            onClick={() =>
                                                setRows((current) =>
                                                    current.filter(
                                                        (row) => row.id !== id,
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
            <Button
                type="button"
                variant="outline"
                disabled={rows.length >= 100}
                onClick={() => {
                    const id = next.current++;
                    setRows((current) => [
                        ...current,
                        { id, line: undefined, links: [], nextLink: 0 },
                    ]);
                    requestAnimationFrame(() =>
                        grid.current
                            ?.querySelector<HTMLElement>(
                                `[data-po-row="${id}"] input`,
                            )
                            ?.focus(),
                    );
                }}
            >
                Tambah item PO
            </Button>
            <h4 className="font-medium">Alokasi item PO ke SPP</h4>
            <div
                className="max-h-[50vh] overflow-auto rounded-md border"
                tabIndex={0}
                aria-label="Tabel alokasi SPP"
            >
                <table className="w-full min-w-[620px] text-sm">
                    <thead className="sticky top-0 z-10 bg-muted">
                        <tr>
                            {[
                                'Baris PO',
                                'Item SPP / Sisa',
                                'Kuantitas alokasi',
                                'Aksi',
                            ].map((title) => (
                                <th key={title} scope="col">
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map(({ id, line, links }, index) => (
                            <AllocationRows
                                key={id}
                                index={index}
                                links={links}
                                line={line}
                                items={items}
                                add={() =>
                                    setRows((current) =>
                                        current.map((row) =>
                                            row.id === id
                                                ? {
                                                      ...row,
                                                      links: [
                                                          ...row.links,
                                                          row.nextLink,
                                                      ],
                                                      nextLink:
                                                          row.nextLink + 1,
                                                  }
                                                : row,
                                        ),
                                    )
                                }
                                remove={(link) =>
                                    setRows((current) =>
                                        current.map((row) =>
                                            row.id === id
                                                ? {
                                                      ...row,
                                                      links: row.links.filter(
                                                          (key) => key !== link,
                                                      ),
                                                  }
                                                : row,
                                        ),
                                    )
                                }
                            />
                        ))}
                    </tbody>
                </table>
            </div>
            <Field
                label="Alasan pencatatan atau koreksi"
                name="reason"
                multiline
            />
        </ActionForm>
    );
}

function AllocationRows({
    index,
    links,
    line,
    items,
    add,
    remove,
}: {
    index: number;
    links: number[];
    line?: Line;
    items: Item[];
    add: () => void;
    remove: (link: number) => void;
}) {
    const qty = useQuantityFormat();
    const tableRow = useRef<HTMLTableRowElement>(null);
    const [focusNew, setFocusNew] = useState(false);
    useEffect(() => {
        if (focusNew) {
            tableRow.current?.previousElementSibling
                ?.querySelector<HTMLElement>('select')
                ?.focus();
            setFocusNew(false);
        }
    }, [focusNew, links.length]);
    return (
        <>
            {links.map((link, linkIndex) => {
                const prefix = `lines.${index}.allocations.${linkIndex}`;
                const existing = line?.allocations[link];
                const choices = items
                    .filter((item) => item.status === 'approved')
                    .map((item) => ({
                        value: String(item.id),
                        label: `${item.number} · ${item.description} · Sisa ${qty(item.remaining)} ${item.unit}`,
                    }));
                if (
                    existing &&
                    !choices.some(
                        (item) => item.value === String(existing.spp_item_id),
                    )
                )
                    choices.unshift({
                        value: String(existing.spp_item_id),
                        label: `${existing.spp_number} (tersimpan, perlu diperiksa)`,
                    });
                return (
                    <tr key={link} className="align-top">
                        <td>{index + 1}</td>
                        <td>
                            <Field
                                name={`${prefix}.spp_item_id`}
                                label={`Item SPP, baris PO ${index + 1}, alokasi ${linkIndex + 1}`}
                                value={existing?.spp_item_id}
                                options={choices}
                                hideLabel
                            />
                        </td>
                        <td>
                            <Field
                                name={`${prefix}.quantity`}
                                label={`Kuantitas alokasi, baris PO ${index + 1}, alokasi ${linkIndex + 1}`}
                                value={quantityInputValue(existing?.quantity)}
                                type="number"
                                min="0.0001"
                                step="0.0001"
                                hideLabel
                                inputClassName="text-right tabular-nums"
                            />
                        </td>
                        <td>
                            <Button
                                type="button"
                                variant="ghost"
                                aria-label={`Hapus alokasi ${linkIndex + 1}, baris PO ${index + 1}`}
                                onClick={() => remove(link)}
                            >
                                Hapus
                            </Button>
                        </td>
                    </tr>
                );
            })}
            <tr ref={tableRow}>
                <td>{index + 1}</td>
                <td colSpan={3}>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={links.length >= 100}
                        aria-label={`Tambah alokasi SPP, baris PO ${index + 1}`}
                        onClick={() => {
                            add();
                            setFocusNew(true);
                        }}
                    >
                        Tambah alokasi SPP
                    </Button>
                </td>
            </tr>
        </>
    );
}

function History({ path }: { path: string }) {
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const [page, setPage] = useState<Result<Event[]>>();
    const [error, setError] = useState('');
    const load = (number: number) => {
        setError('');
        api<Event[]>(`${path}/history?page=${number}`)
            .then(setPage)
            .catch((e: Error) => setError(e.message));
    };
    return (
        <details
            onToggle={(e) => {
                if (e.currentTarget.open && !page) load(1);
            }}
        >
            <summary className="cursor-pointer font-medium">
                Riwayat PO dan penerimaan
            </summary>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {page?.data.map((item) => (
                <div key={item.id} className="border-b py-2 text-sm">
                    <p>
                        {
                            actions[
                                item.action.replace('manual_procurement_', '')
                            ]
                        }{' '}
                        · {item.actor} · {item.created_at}
                    </p>
                    <p>{item.changes.reason}</p>
                    {item.changes.before && (
                        <details>
                            <summary>
                                Item sebelum koreksi · v
                                {item.changes.before.version}
                            </summary>
                            {(
                                JSON.parse(item.changes.before.lines) as Line[]
                            ).map((line) => (
                                <p key={line.reference}>
                                    {line.reference} · {line.description} ·{' '}
                                    {qty(line.quantity)} {line.unit} ·{' '}
                                    {money(
                                        line.amount,
                                        item.changes.before?.currency ?? 'IDR',
                                    )}
                                </p>
                            ))}
                        </details>
                    )}
                </div>
            ))}
            {page?.meta && page.meta.current_page < page.meta.last_page && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => load((page.meta?.current_page ?? 1) + 1)}
                >
                    Halaman berikutnya
                </Button>
            )}
            {page?.meta && page.meta.current_page > 1 && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => load((page.meta?.current_page ?? 2) - 1)}
                >
                    Halaman sebelumnya
                </Button>
            )}
        </details>
    );
}

export default function ManualProcurement({
    work,
    me,
    mode,
}: {
    work: Work;
    me: Me;
    mode?: 'po' | 'receipts';
}) {
    const path = `core/procurement/${work.id}`;
    const files = `core/project/${work.id}/files`;
    const [data, setData] = useState<Procurement>();
    const [evidence, setEvidence] = useState<Option[]>([]);
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const { url: pageUrl } = usePage();
    const pageParams = new URL(pageUrl, 'http://localhost').searchParams;
    const requestedOrder = Number(pageParams.get('po'));
    const requestedReceipt = Number(pageParams.get('receipt'));
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const activeOrder =
        data?.orders.find((order) => Number(order.id) === requestedOrder) ??
        (mode && requestedOrder ? undefined : data?.orders[0]);
    const selectedOrder = activeOrder ? Number(activeOrder.id) : undefined;
    const requestedLine = Number(pageParams.get('po_line'));
    const selectedLine =
        Number.isInteger(requestedLine) &&
        requestedLine >= 0 &&
        requestedLine < (activeOrder?.lines.length ?? 0)
            ? requestedLine
            : 0;
    function selectOrder(id: number, line = 0, receipt?: number) {
        const next = new URL(pageUrl, 'http://localhost');
        next.searchParams.set('po', String(id));
        next.searchParams.set('po_line', String(line));
        if (receipt) next.searchParams.set('receipt', String(receipt));
        else next.searchParams.delete('receipt');
        next.hash = '';
        router.replace({
            url: next.pathname + next.search,
            preserveState: true,
            preserveScroll: true,
        });
    }
    const [creating, setCreating] = useState(false);
    const saved = () => setRevision((old) => old + 1);
    const editable =
        work.can_operate !== false &&
        work.approval_status === 'approved' &&
        !['completed', 'cancelled'].includes(work.work_status);
    const read =
        me.business_monitor ||
        me.permissions.includes('po.view') ||
        me.permissions.includes('receipts.record');
    const can = (permission: string) =>
        editable &&
        me.permissions.includes(permission) &&
        !(mode === 'receipts' && permission.startsWith('po.')) &&
        !(mode === 'po' && permission.startsWith('receipts.'));
    const load = useCallback(() => api<Procurement>(path), [path]);
    useEffect(() => {
        if (!read) return;
        let live = true;
        load()
            .then(({ data }) => {
                if (live) {
                    setData(data);
                    setError('');
                }
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            });
        if (editable)
            api<Evidence[]>(files)
                .then(({ data }) => {
                    if (live)
                        setEvidence(
                            data
                                .filter(
                                    (f) =>
                                        f.purpose === 'operation' &&
                                        f.can_download,
                                )
                                .map((f) => ({
                                    value: String(f.id),
                                    label: f.original_name,
                                })),
                        );
                })
                .catch((e: Error) => {
                    if (live) setError(e.message);
                });
        return () => {
            live = false;
        };
    }, [read, editable, files, load, revision]);
    if (!read) return null;
    const evidenceLink = (id?: number) =>
        id && (
            <a className="text-sm underline" href={`/api/v1/${files}/${id}`}>
                Unduh bukti
            </a>
        );
    return (
        <Panel
            title={
                mode === 'receipts' ? 'Penerimaan dan Retur' : 'Purchase Order'
            }
        >
            <p className="text-sm text-muted-foreground">
                Pencatatan mandiri berdasarkan bukti operasi di tab Dokumen.
            </p>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {!data && !error && (
                <LoadingNotice>Memuat pencatatan PO…</LoadingNotice>
            )}
            {data && (
                <>
                    {mode !== 'receipts' && data.actual_idr !== undefined && (
                        <p>
                            Actual Cost PO disetujui, seluruh tahun:{' '}
                            {data.actual_idr === null
                                ? 'Belum tersedia'
                                : money(data.actual_idr)}
                        </p>
                    )}
                    {can('po.record') && (
                        <Button
                            variant="outline"
                            onClick={() => setCreating((open) => !open)}
                        >
                            {creating
                                ? 'Tutup pencatatan PO'
                                : 'Catat PO resmi'}
                        </Button>
                    )}
                    {creating && (
                        <OrderForm
                            path={path}
                            currencies={data.currencies ?? []}
                            units={data.material_units ?? []}
                            items={data.spp_items}
                            evidence={evidence}
                            saved={(id) => {
                                setCreating(false);
                                selectOrder(Number(id));
                                saved();
                            }}
                        />
                    )}
                    {mode !== 'receipts' && data.spp_items.length > 0 && (
                        <PanelSection title="Cakupan SPP oleh PO disetujui">
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[580px] text-sm">
                                    <thead>
                                        <tr>
                                            {[
                                                'SPP',
                                                'Item',
                                                'Satuan',
                                                'Diminta',
                                                'Dipesan',
                                                'Selisih',
                                            ].map((title) => (
                                                <th key={title} scope="col">
                                                    {title}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {data.spp_items.map((item) => (
                                            <tr key={item.id}>
                                                <td>{item.number}</td>
                                                <td>{item.description}</td>
                                                <td>{item.unit}</td>
                                                <td className="text-right tabular-nums">
                                                    {qty(item.quantity)}
                                                </td>
                                                <td className="text-right tabular-nums">
                                                    {qty(item.ordered)}
                                                </td>
                                                <td className="text-right tabular-nums">
                                                    {qty(item.remaining)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </PanelSection>
                    )}
                    {data.orders.length === 0 && (
                        <p>Belum ada PO tercatat pada Project ini.</p>
                    )}
                    {(mode || data.orders.length > 0) && (
                        <div className="grid min-w-0 gap-4">
                            <div className="overflow-x-auto rounded-md border">
                                <table className="min-w-[48rem] text-sm">
                                    <thead>
                                        <tr>
                                            {(mode === 'receipts'
                                                ? [
                                                      'No. Bukti',
                                                      'No. PO',
                                                      'Tanggal Penerimaan',
                                                      'Vendor',
                                                      'Nilai',
                                                      'Status',
                                                      'Aksi',
                                                  ]
                                                : [
                                                      'No. PO',
                                                      'Tanggal PO',
                                                      'Promise Date',
                                                      'Vendor',
                                                      'Nilai',
                                                      'Status',
                                                      'Aksi',
                                                  ]
                                            ).map((title) => (
                                                <th key={title} scope="col">
                                                    {title}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {mode === 'receipts'
                                            ? data.orders
                                                  .filter(
                                                      (order) =>
                                                          !requestedOrder ||
                                                          Number(order.id) ===
                                                              requestedOrder,
                                                  )
                                                  .flatMap((order) =>
                                                      order.lines.flatMap(
                                                          (line, index) =>
                                                              line.receipts.map(
                                                                  (item) => (
                                                                      <tr
                                                                          key={
                                                                              item.id
                                                                          }
                                                                      >
                                                                          <td>
                                                                              {
                                                                                  item.reference
                                                                              }
                                                                          </td>
                                                                          <td>
                                                                              {
                                                                                  order.number
                                                                              }
                                                                          </td>
                                                                          <td>
                                                                              {
                                                                                  item.occurred_on
                                                                              }
                                                                          </td>
                                                                          <td>
                                                                              {
                                                                                  order.vendor
                                                                              }
                                                                          </td>
                                                                          <td>
                                                                              —
                                                                          </td>
                                                                          <td>
                                                                              {status[
                                                                                  item
                                                                                      .status
                                                                              ] ??
                                                                                  item.status}
                                                                          </td>
                                                                          <td>
                                                                              <Button
                                                                                  variant="outline"
                                                                                  size="sm"
                                                                                  onClick={() =>
                                                                                      selectOrder(
                                                                                          Number(
                                                                                              order.id,
                                                                                          ),
                                                                                          index,
                                                                                          Number(
                                                                                              item.id,
                                                                                          ),
                                                                                      )
                                                                                  }
                                                                              >
                                                                                  Buka
                                                                                  transaksi
                                                                              </Button>
                                                                          </td>
                                                                      </tr>
                                                                  ),
                                                              ),
                                                      ),
                                                  )
                                            : data.orders.map((order) => (
                                                  <tr key={order.id}>
                                                      <td>{order.number}</td>
                                                      <td>
                                                          {order.ordered_on}
                                                      </td>
                                                      <td>
                                                          {order.promise_date ??
                                                              '—'}
                                                      </td>
                                                      <td>{order.vendor}</td>
                                                      <td>
                                                          {order.total_idr ==
                                                          null
                                                              ? '—'
                                                              : money(
                                                                    order.total_idr,
                                                                )}
                                                      </td>
                                                      <td>
                                                          {status[
                                                              order.status
                                                          ] ?? order.status}
                                                      </td>
                                                      <td>
                                                          <Button
                                                              size="sm"
                                                              variant="outline"
                                                              onClick={() =>
                                                                  selectOrder(
                                                                      Number(
                                                                          order.id,
                                                                      ),
                                                                  )
                                                              }
                                                          >
                                                              Buka PO
                                                          </Button>
                                                      </td>
                                                  </tr>
                                              ))}
                                    </tbody>
                                </table>
                            </div>
                            {mode === 'receipts' && !requestedOrder && (
                                <Field
                                    name="receipt_order"
                                    label="PO untuk penerimaan"
                                    value={selectedOrder}
                                    options={data.orders.map((order) => ({
                                        value: String(order.id),
                                        label: order.number,
                                    }))}
                                    onOptionChange={(id) => {
                                        if (id) selectOrder(Number(id));
                                    }}
                                />
                            )}
                            {mode === 'receipts' && requestedOrder > 0 && (
                                <Link
                                    className="text-sm underline"
                                    href={`/work/receipts?project=${work.id}`}
                                >
                                    Lihat semua PO Project
                                </Link>
                            )}
                            {mode === 'receipts' &&
                                !data.orders.some(
                                    (order) =>
                                        (!requestedOrder ||
                                            Number(order.id) ===
                                                requestedOrder) &&
                                        order.lines.some(
                                            (line) => line.receipts.length,
                                        ),
                                ) && (
                                    <p>
                                        Belum ada penerimaan untuk pilihan ini.
                                    </p>
                                )}
                            <div className="min-w-0">
                                {activeOrder && (
                                    <OrderDetail
                                        key={activeOrder.id}
                                        mode={mode}
                                        requestedReceipt={requestedReceipt}
                                        order={activeOrder}
                                        currencies={data.currencies ?? []}
                                        units={data.material_units ?? []}
                                        items={data.spp_items}
                                        work={work}
                                        me={me}
                                        path={path}
                                        evidence={evidence}
                                        revision={revision}
                                        can={can}
                                        evidenceLink={evidenceLink}
                                        selectedLine={selectedLine}
                                        selectOrder={selectOrder}
                                        saved={saved}
                                    />
                                )}
                            </div>
                        </div>
                    )}
                </>
            )}
        </Panel>
    );
}

function OrderDetail({
    requestedReceipt,
    mode,
    order,
    currencies,
    units,
    items,
    work,
    me,
    path,
    evidence,
    revision,
    can,
    evidenceLink,
    selectedLine,
    selectOrder,
    saved,
}: {
    requestedReceipt: number;
    mode?: 'po' | 'receipts';
    order: Order;
    currencies: Currency[];
    units: MaterialUnit[];
    items: Item[];
    work: Work;
    me: Me;
    path: string;
    evidence: Option[];
    revision: number;
    can: (permission: string) => boolean;
    evidenceLink: (id?: number) => ReactNode;
    selectedLine: number;
    selectOrder: (id: number, line?: number) => void;
    saved: () => void;
}) {
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const url = `${path}/orders/${order.id}`;
    const sources = [
        ...new Map(
            order.lines
                .flatMap((line) => line.allocations)
                .map((allocation) => {
                    const item = items.find(
                        (row) =>
                            Number(row.id) === Number(allocation.spp_item_id),
                    );
                    return [
                        item?.spp_id ?? allocation.spp_number,
                        { number: allocation.spp_number, item },
                    ] as const;
                }),
        ).values(),
    ];
    const manager =
        can('po.approve') &&
        me.roles.includes('engineering_manager') &&
        ![order.recorded_by, order.updated_by].map(String).includes(me.id);
    return (
        <PanelSection key={order.id} title={`PO ${order.number}`}>
            <p>
                {order.vendor} · {order.ordered_on} · {status[order.status]} · v
                {order.version}
            </p>
            <dl className="grid gap-2 text-sm sm:grid-cols-3">
                <div>
                    <dt>Project</dt>
                    <dd>{work.name}</dd>
                </div>
                <div>
                    <dt>Promise Date</dt>
                    <dd>{order.promise_date ?? '—'}</dd>
                </div>
                <div>
                    <dt>Nilai PO (IDR)</dt>
                    <dd>
                        {order.total_idr == null ? '—' : money(order.total_idr)}
                    </dd>
                </div>
                <div>
                    <dt>Penerimaan</dt>
                    <dd>
                        {order.lines.every(
                            (line) => Number(line.remaining) === 0,
                        )
                            ? 'Lengkap'
                            : order.lines.some(
                                    (line) => Number(line.received) > 0,
                                )
                              ? 'Sebagian'
                              : 'Belum diterima'}
                    </dd>
                </div>
            </dl>
            {mode === 'receipts' &&
                (me.business_monitor || me.permissions.includes('po.view')) && (
                    <Link
                        className="underline"
                        href={`/work/po?project=${work.id}&po=${order.id}`}
                    >
                        Buka PO sumber
                    </Link>
                )}
            {mode === 'po' && (
                <Link
                    className="underline"
                    href={`/work/receipts?project=${work.id}&po=${order.id}`}
                >
                    Lihat penerimaan PO
                </Link>
            )}
            {mode === 'po' && sources.length > 0 && (
                <div className="space-y-1 text-sm">
                    <h4 className="font-medium">SPP sumber</h4>
                    <ul className="flex flex-wrap gap-3">
                        {sources.map(({ number, item }) => (
                            <li key={item?.spp_id ?? number}>
                                {item?.spp_id &&
                                item.spp_project_id &&
                                item.year ? (
                                    <Link
                                        className="underline"
                                        href={`/work/spp?project=${item.spp_project_id}&year=${item.year}&spp=${item.spp_id}`}
                                    >
                                        {number}
                                    </Link>
                                ) : (
                                    number
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {evidenceLink(order.evidence_id)}
            {(me.business_monitor || me.permissions.includes('po.view')) && (
                <History key={revision} path={url} />
            )}
            {can('po.revise') &&
                ['pending', 'returned'].includes(order.status) && (
                    <details>
                        <summary className="cursor-pointer font-medium">
                            Koreksi PO
                        </summary>
                        <OrderForm
                            key={order.version}
                            order={order}
                            currencies={currencies}
                            units={units}
                            path={path}
                            items={items}
                            evidence={evidence}
                            saved={() => saved()}
                        />
                    </details>
                )}
            {manager && order.status !== 'cancelled' && (
                <details>
                    <summary className="cursor-pointer font-medium">
                        Keputusan PO
                    </summary>
                    <ActionForm
                        label="Simpan keputusan PO"
                        submit={async (v) => {
                            await api(`${url}/decision`, 'POST', {
                                ...v,
                                version: order.version,
                            });
                            saved();
                        }}
                    >
                        <Field
                            label="Keputusan"
                            name="action"
                            options={[
                                ...(order.status === 'pending'
                                    ? [
                                          {
                                              value: 'approve',
                                              label: 'Setujui',
                                          },
                                          {
                                              value: 'return',
                                              label: 'Kembalikan',
                                          },
                                      ]
                                    : []),
                                {
                                    value: 'cancel',
                                    label: 'Batalkan',
                                },
                            ]}
                        />
                        <Field
                            label="Alasan keputusan"
                            name="reason"
                            multiline
                        />
                    </ActionForm>
                </details>
            )}
            <div
                className="overflow-x-auto"
                tabIndex={0}
                aria-label="Item PO dan saldo penerimaan"
            >
                <table className="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr>
                            {[
                                'Item PO',
                                'Satuan',
                                'Dipesan',
                                'Diterima bersih',
                                'Selisih',
                                'Aksi',
                            ].map((title) => (
                                <th key={title} scope="col">
                                    {title}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {order.lines.map((line, index) => (
                            <tr
                                key={line.reference}
                                className={
                                    selectedLine === index ? 'bg-muted' : ''
                                }
                            >
                                <td>
                                    {line.reference} · {line.description}
                                </td>
                                <td>{line.unit}</td>
                                <td className="text-right tabular-nums">
                                    {qty(line.quantity)}
                                </td>
                                <td className="text-right tabular-nums">
                                    {qty(line.received)}
                                </td>
                                <td className="text-right tabular-nums">
                                    {qty(line.remaining)}
                                </td>
                                <td>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        aria-expanded={selectedLine === index}
                                        onClick={() =>
                                            selectOrder(Number(order.id), index)
                                        }
                                    >
                                        Detail item {index + 1}
                                    </Button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {order.lines.map(
                (line, index) =>
                    selectedLine === index && (
                        <div
                            key={`${order.id}:${order.version}:${line.reference}`}
                            className="space-y-2 rounded-lg border p-3"
                        >
                            <p className="font-medium">
                                {line.reference} · {line.description}
                            </p>
                            <p>
                                {mode === 'receipts' && (
                                    <>
                                        Retur terverifikasi{' '}
                                        {line.receipts
                                            .filter(
                                                (r) =>
                                                    r.kind === 'return' &&
                                                    r.status === 'verified',
                                            )
                                            .map((r) => qty(r.quantity))
                                            .join(' + ') || '—'}{' '}
                                        ·{' '}
                                    </>
                                )}
                                Dipesan {qty(line.quantity)} {line.unit} ·
                                Diterima bersih {qty(line.received)} · Selisih{' '}
                                {qty(line.remaining)}
                            </p>
                            {line.amount && (
                                <p>
                                    Nilai {money(line.amount, order.currency)} (
                                    {order.currency})
                                </p>
                            )}
                            <ul className="list-inside list-disc text-sm">
                                {line.allocations.map((allocation) => (
                                    <li key={allocation.spp_item_id}>
                                        {(() => {
                                            const source = items.find(
                                                (item) =>
                                                    Number(item.id) ===
                                                    Number(
                                                        allocation.spp_item_id,
                                                    ),
                                            );
                                            return source?.spp_id &&
                                                source.spp_project_id &&
                                                source.year ? (
                                                <Link
                                                    className="underline"
                                                    href={`/work/spp?project=${source.spp_project_id}&year=${source.year}&spp=${source.spp_id}`}
                                                >
                                                    {allocation.spp_number}
                                                </Link>
                                            ) : (
                                                allocation.spp_number
                                            );
                                        })()}{' '}
                                        · {qty(allocation.quantity)} {line.unit}
                                        {allocation.reconciliation_required &&
                                            ' · Perlu rekonsiliasi'}
                                    </li>
                                ))}
                            </ul>
                            {line.unlinked_reason && (
                                <p>
                                    Kuantitas belum tertaut ·{' '}
                                    {line.unlinked_reason}
                                </p>
                            )}
                            {order.status === 'approved' &&
                                work.can_operate_team !== false &&
                                can('receipts.record') && (
                                    <details>
                                        <summary className="cursor-pointer font-medium">
                                            Catat penerimaan atau retur
                                        </summary>
                                        <ActionForm
                                            label="Ajukan transaksi"
                                            submit={async (v, form) => {
                                                await api(
                                                    `${url}/receipts`,
                                                    'POST',
                                                    {
                                                        ...v,
                                                        line: index,
                                                    },
                                                );
                                                form.reset();
                                                saved();
                                            }}
                                        >
                                            <div className="grid gap-2 sm:grid-cols-2">
                                                <Field
                                                    label="Jenis transaksi"
                                                    name="kind"
                                                    options={[
                                                        {
                                                            value: 'receipt',
                                                            label: 'Penerimaan',
                                                        },
                                                        {
                                                            value: 'return',
                                                            label: 'Retur',
                                                        },
                                                    ]}
                                                />
                                                <Field
                                                    label="Referensi transaksi"
                                                    name="reference"
                                                />
                                                <Field
                                                    label="Tanggal transaksi"
                                                    name="occurred_on"
                                                    type="date"
                                                />
                                                <Field
                                                    label="Bukti transaksi"
                                                    name="evidence_id"
                                                    options={evidence}
                                                />
                                                <Field
                                                    label="Alasan transaksi"
                                                    name="reason"
                                                />
                                            </div>
                                            <div className="overflow-x-auto">
                                                <table className="w-full min-w-[540px] text-sm">
                                                    <thead>
                                                        <tr>
                                                            {[
                                                                'Item PO',
                                                                'Dipesan',
                                                                'Diterima bersih',
                                                                'Sisa',
                                                                'Kuantitas transaksi',
                                                            ].map((title) => (
                                                                <th
                                                                    scope="col"
                                                                    key={title}
                                                                >
                                                                    {title}
                                                                </th>
                                                            ))}
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td>
                                                                {line.reference}{' '}
                                                                ·{' '}
                                                                {
                                                                    line.description
                                                                }{' '}
                                                                ({line.unit})
                                                            </td>
                                                            <td className="text-right tabular-nums">
                                                                {qty(
                                                                    line.quantity,
                                                                )}
                                                            </td>
                                                            <td className="text-right tabular-nums">
                                                                {qty(
                                                                    line.received,
                                                                )}
                                                            </td>
                                                            <td className="text-right tabular-nums">
                                                                {qty(
                                                                    line.remaining,
                                                                )}
                                                            </td>
                                                            <td className="min-w-32">
                                                                {' '}
                                                                <Field
                                                                    label={`Kuantitas (${line.unit})`}
                                                                    name="quantity"
                                                                    type="number"
                                                                    min="0.0001"
                                                                    step="0.0001"
                                                                    hideLabel
                                                                    inputClassName="text-right tabular-nums"
                                                                />
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </ActionForm>
                                    </details>
                                )}
                            {mode !== 'po' && line.receipts.length > 0 && (
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[540px] text-sm">
                                        <thead>
                                            <tr>
                                                {[
                                                    'Transaksi / Referensi',
                                                    'Tanggal',
                                                    'Kuantitas',
                                                    'Status',
                                                    'Bukti / Keputusan',
                                                ].map((title) => (
                                                    <th key={title} scope="col">
                                                        {title}
                                                    </th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {line.receipts
                                                .filter(
                                                    (item) =>
                                                        !requestedReceipt ||
                                                        Number(item.id) ===
                                                            requestedReceipt,
                                                )
                                                .map((item) => (
                                                    <tr key={item.id}>
                                                        <td>
                                                            {item.kind ===
                                                            'receipt'
                                                                ? 'Penerimaan'
                                                                : 'Retur'}{' '}
                                                            · {item.reference}
                                                        </td>
                                                        <td>
                                                            {item.occurred_on}
                                                        </td>
                                                        <td className="text-right tabular-nums">
                                                            {qty(item.quantity)}{' '}
                                                            {line.unit}
                                                        </td>
                                                        <td>
                                                            {
                                                                status[
                                                                    item.status
                                                                ]
                                                            }
                                                        </td>
                                                        <td>
                                                            {evidenceLink(
                                                                item.evidence_id,
                                                            )}
                                                            {order.status ===
                                                                'approved' &&
                                                                can(
                                                                    'receipts.verify',
                                                                ) &&
                                                                String(
                                                                    work.leader_id,
                                                                ) === me.id &&
                                                                String(
                                                                    item.recorded_by,
                                                                ) !== me.id &&
                                                                [
                                                                    'pending',
                                                                    'verified',
                                                                ].includes(
                                                                    item.status,
                                                                ) && (
                                                                    <details>
                                                                        <summary className="cursor-pointer font-medium">
                                                                            Keputusan
                                                                            transaksi
                                                                        </summary>
                                                                        <ActionForm
                                                                            label="Simpan keputusan transaksi"
                                                                            submit={async (
                                                                                v,
                                                                            ) => {
                                                                                await api(
                                                                                    `${url}/receipts/${item.id}/decision`,
                                                                                    'POST',
                                                                                    v,
                                                                                );
                                                                                saved();
                                                                            }}
                                                                        >
                                                                            <Field
                                                                                label="Keputusan transaksi"
                                                                                name="action"
                                                                                options={
                                                                                    item.status ===
                                                                                    'pending'
                                                                                        ? [
                                                                                              {
                                                                                                  value: 'verify',
                                                                                                  label: 'Verifikasi',
                                                                                              },
                                                                                              {
                                                                                                  value: 'reject',
                                                                                                  label: 'Tolak',
                                                                                              },
                                                                                          ]
                                                                                        : [
                                                                                              {
                                                                                                  value: 'void',
                                                                                                  label: 'Batalkan sebagai koreksi',
                                                                                              },
                                                                                          ]
                                                                                }
                                                                            />
                                                                            <Field
                                                                                label="Alasan keputusan transaksi"
                                                                                name="reason"
                                                                            />
                                                                        </ActionForm>
                                                                    </details>
                                                                )}
                                                        </td>
                                                    </tr>
                                                ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    ),
            )}
        </PanelSection>
    );
}
