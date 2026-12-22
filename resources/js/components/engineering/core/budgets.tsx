import { useCurrencyFormat } from './currency-format';
import { focusApprovalTarget } from './approval-inbox';
import { Link, router, usePage } from '@inertiajs/react';
import { Fragment, useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { ActionForm, Field, Panel, states } from './ui';
import type { Work } from './types';

type Budget = {
    id: number;
    year: number;
    category: string;
    code: string | null;
    amount: string;
    status: string;
    version: number;
    active: boolean;
    previous_id: number | null;
    reason: string;
    approval_integrity?: 'verified' | 'historical' | 'mismatch' | null;
    can_approve: boolean;
    can_return: boolean;
};
type Year = {
    id: string;
    year: number;
    cap_amount: string | null;
    approved_project_total: string | null;
    official_pending_total: string | null;
    rollup_scope: 'all' | 'assigned';
    version: number;
    unallocated_cap: string | null;
};
const categories = [
    'B',
    'BP',
    'INS',
    'ME',
    'NC',
    'NBBP',
    'NBINS',
    'NBME',
    'NBNC',
];

export default function Budgets({
    work,
    me,
    refresh,
    managing = false,
    year,
}: {
    work: Work;
    me: Me;
    refresh: () => void;
    managing?: boolean;
    year?: number;
}) {
    const money = useCurrencyFormat();
    const [rows, setRows] = useState<Budget[]>();
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const [hashSelection, setHashSelection] = useState<number>();
    const selectedId = Number(params.get('allocation')) || hashSelection;
    function setSelectedId(id: number) {
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('allocation', String(id));
        next.hash = '';
        router.replace({
            url: next.pathname + next.search,
            preserveScroll: true,
            preserveState: true,
        });
    }
    const [editing, setEditing] = useState<Budget | null | undefined>();
    const [checked, setChecked] = useState<Record<number, number>>({});
    const [batchNotice, setBatchNotice] = useState('');
    const path = `core/materials/${work.id}/budgets`;
    const canView =
        !!me.business_monitor || me.permissions.includes('budget.view');
    const canDraft =
        work.can_operate !== false &&
        work.can_operate_team !== false &&
        me.permissions.includes('budget.draft') &&
        work.approval_status === 'approved' &&
        !['completed', 'cancelled'].includes(work.work_status);
    useEffect(() => {
        if (!canView) return;
        let live = true;
        api<Budget[]>(`${path}${year ? `?year=${year}` : ''}`)
            .then((r) => {
                if (live) {
                    setRows(r.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [path, revision, year, canView]);
    useEffect(() => {
        const match = window.location.hash.match(/^#budget-(\d+)$/);
        if (match) setHashSelection(Number(match[1]));
    }, []);
    function updated() {
        setRevision((n) => n + 1);
        refresh();
    }
    const approvable =
        managing && year !== undefined
            ? (rows ?? []).filter((row) => row.can_approve)
            : [];
    const selectedBudgets = approvable.filter(
        (row) => checked[row.id] === row.version,
    );
    const allChecked =
        approvable.length > 0 && selectedBudgets.length === approvable.length;
    if (!canView)
        return (
            <Panel title="Alokasi Budget">
                Rincian alokasi memerlukan izin Budget.
            </Panel>
        );
    return (
        <Panel title="Alokasi Budget resmi">
            <p className="text-sm text-muted-foreground">
                Project Leader mengajukan alokasi ke Engineering Manager untuk
                keputusan.
            </p>
            {!managing && (
                <Button variant="outline" asChild>
                    <Link
                        href={`/work/budget/${work.id}${work.budget_year ? `?year=${work.budget_year}` : ''}`}
                    >
                        Buka menu Budget
                    </Link>
                </Button>
            )}
            {error && (
                <div className="space-y-2">
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button variant="outline" onClick={updated}>
                        Coba lagi
                    </Button>
                </div>
            )}
            {!rows && !error && <LoadingNotice>Memuat alokasi…</LoadingNotice>}
            {rows?.length === 0 && (
                <EmptyNotice>
                    Belum ada alokasi pada Project dan tahun ini.
                </EmptyNotice>
            )}
            {managing && canDraft && year && rows && !error && (
                <>
                    <Button variant="outline" onClick={() => setEditing(null)}>
                        Tambah alokasi
                    </Button>
                    {editing !== undefined && (
                        <ActionForm
                            key={editing?.id ?? 'new'}
                            label={
                                editing
                                    ? 'Ajukan revisi Budget'
                                    : 'Ajukan alokasi Budget'
                            }
                            preview={{
                                label: 'Pratinjau Budget Code',
                                run: async (values) => {
                                    const query = new URLSearchParams({
                                        year: String(year),
                                        category:
                                            editing?.category ??
                                            values.category,
                                    });
                                    if (editing)
                                        query.set(
                                            'previous_id',
                                            String(editing.id),
                                        );
                                    const { data } = await api<{
                                        number: string;
                                        retained: boolean;
                                    }>(`${path}/preview?${query}`);
                                    return data.retained
                                        ? `Kode revisi tetap ${data.number}.`
                                        : `Pratinjau ${data.number}. Kode diterbitkan saat persetujuan.`;
                                },
                            }}
                            submit={async (values) => {
                                const { data } = await api<{ id: string }>(
                                    path,
                                    'POST',
                                    {
                                        ...values,
                                        year,
                                        category:
                                            editing?.category ??
                                            values.category,
                                        previous_id: editing?.id ?? null,
                                    },
                                );
                                setEditing(undefined);
                                setSelectedId(Number(data.id));
                                updated();
                            }}
                        >
                            <p className="text-sm text-muted-foreground">
                                Tahun {year} · Plant{' '}
                                {work.organization?.plant_code} · Budget prefix{' '}
                                {work.organization?.budget_prefix}
                            </p>
                            <div className="grid items-end gap-3 sm:grid-cols-2">
                                {editing ? (
                                    <p className="text-sm">
                                        Revisi {editing.code} ·{' '}
                                        {editing.category} ·{' '}
                                        {money(editing.amount)}
                                    </p>
                                ) : (
                                    <Field
                                        name="category"
                                        label="Kategori kode"
                                        options={categories.map((category) => ({
                                            value: category,
                                            label: category,
                                        }))}
                                    />
                                )}
                                <Field
                                    name="amount"
                                    label="Nilai alokasi IDR"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={editing?.amount}
                                />
                            </div>
                            <Field
                                name="reason"
                                label="Alasan/kebutuhan alokasi"
                                multiline
                            />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(undefined)}
                            >
                                Batal
                            </Button>
                        </ActionForm>
                    )}
                </>
            )}
            {batchNotice && <p role="status">{batchNotice}</p>}
            {approvable.length > 0 && (
                <ActionForm
                    label={`Setujui ${selectedBudgets.length} alokasi`}
                    canSubmit={selectedBudgets.length > 0}
                    submit={async (values) => {
                        setBatchNotice('');
                        const { data } = await api<{ id: string }[]>(
                            `${path}/approve`,
                            'POST',
                            {
                                year,
                                reason: values.reason,
                                items: selectedBudgets.map(
                                    ({ id, version }) => ({ id, version }),
                                ),
                            },
                        );
                        setChecked({});
                        setBatchNotice(`${data.length} alokasi disetujui.`);
                        updated();
                        return '';
                    }}
                >
                    <Field
                        name="reason"
                        label="Catatan persetujuan (opsional)"
                        required={false}
                    />
                </ActionForm>
            )}
            {!!rows?.length && (
                <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(240px,2fr)]">
                    <div className="min-w-0 overflow-x-auto rounded-md border">
                        <table className="w-full min-w-[510px] text-sm">
                            <caption className="sr-only">
                                Riwayat alokasi Budget resmi
                            </caption>
                            <thead>
                                <tr>
                                    {approvable.length > 0 && (
                                        <th scope="col">
                                            <input
                                                type="checkbox"
                                                aria-label="Pilih semua alokasi yang dapat disetujui"
                                                checked={allChecked}
                                                ref={(input) => {
                                                    if (input)
                                                        input.indeterminate =
                                                            selectedBudgets.length >
                                                                0 &&
                                                            !allChecked;
                                                }}
                                                onChange={(event) =>
                                                    setChecked(
                                                        event.target.checked
                                                            ? Object.fromEntries(
                                                                  approvable.map(
                                                                      ({
                                                                          id,
                                                                          version,
                                                                      }) => [
                                                                          id,
                                                                          version,
                                                                      ],
                                                                  ),
                                                              )
                                                            : {},
                                                    )
                                                }
                                            />
                                        </th>
                                    )}
                                    {[
                                        'Kode / Kategori',
                                        'Tahun',
                                        'Nilai IDR',
                                        'Status',
                                    ].map((title) => (
                                        <th scope="col" key={title}>
                                            {title}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((b) => (
                                    <tr
                                        key={b.id}
                                        className={
                                            selectedId === Number(b.id)
                                                ? 'bg-muted'
                                                : ''
                                        }
                                    >
                                        {approvable.length > 0 && (
                                            <td>
                                                {b.can_approve && (
                                                    <input
                                                        type="checkbox"
                                                        aria-label={`Pilih alokasi ${b.code ?? b.category}`}
                                                        checked={
                                                            checked[b.id] ===
                                                            b.version
                                                        }
                                                        onChange={(event) => {
                                                            const version =
                                                                event.target
                                                                    .checked
                                                                    ? b.version
                                                                    : 0;
                                                            setChecked(
                                                                (current) => ({
                                                                    ...current,
                                                                    [b.id]: version,
                                                                }),
                                                            );
                                                        }}
                                                    />
                                                )}
                                            </td>
                                        )}
                                        <td>
                                            <Button
                                                variant="link"
                                                className="h-auto p-0 text-left whitespace-normal"
                                                aria-expanded={
                                                    selectedId === Number(b.id)
                                                }
                                                onClick={() => {
                                                    setSelectedId(Number(b.id));
                                                    setEditing(undefined);
                                                }}
                                            >
                                                {b.code ??
                                                    `Alokasi ${b.category} · v${b.version}`}
                                            </Button>
                                            <p>{b.category}</p>
                                        </td>
                                        <td>{b.year}</td>
                                        <td className="text-right tabular-nums">
                                            {money(b.amount)}
                                        </td>
                                        <td>
                                            {b.status === 'draft'
                                                ? 'Draf · Menunggu keputusan Manager'
                                                : (states[b.status] ??
                                                  b.status)}
                                            {b.active ? ' · Aktif' : ''}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {rows
                        .filter((b) => Number(b.id) === selectedId)
                        .map((b) => (
                            <article
                                key={b.id}
                                id={`budget-${b.id}`}
                                tabIndex={-1}
                                ref={focusApprovalTarget}
                                className="min-w-0 space-y-3"
                            >
                                <h3 className="font-semibold">
                                    {b.code ?? 'Nomor resmi belum terbit'} ·{' '}
                                    {b.category}
                                </h3>
                                <p>
                                    {money(b.amount)} ·{' '}
                                    {b.status === 'draft'
                                        ? 'Draf · Menunggu keputusan Manager'
                                        : (states[b.status] ?? b.status)}{' '}
                                    · v{b.version}
                                </p>
                                {b.approval_integrity && (
                                    <p
                                        className={`text-sm ${b.approval_integrity === 'mismatch' ? 'text-destructive' : 'text-muted-foreground'}`}
                                    >
                                        {
                                            {
                                                verified:
                                                    'Snapshot persetujuan sesuai',
                                                historical:
                                                    'Persetujuan historis',
                                                mismatch:
                                                    'Integritas snapshot tidak sesuai',
                                            }[b.approval_integrity]
                                        }
                                    </p>
                                )}
                                <p className="text-sm break-words">
                                    {b.reason}
                                </p>
                                {managing &&
                                    canDraft &&
                                    Boolean(b.active) &&
                                    !rows.some(
                                        (row) =>
                                            row.category === b.category &&
                                            row.year === b.year &&
                                            ['draft', 'recommended'].includes(
                                                row.status,
                                            ),
                                    ) && (
                                        <Button
                                            variant="outline"
                                            onClick={() => setEditing(b)}
                                        >
                                            Revisi {b.code}
                                        </Button>
                                    )}
                                {managing &&
                                    (b.can_approve || b.can_return) && (
                                        <AllocationDecision
                                            key={`${b.id}:${b.version}`}
                                            budget={b}
                                            path={path}
                                            updated={updated}
                                        />
                                    )}
                            </article>
                        ))}
                    {!rows.some((b) => Number(b.id) === selectedId) && (
                        <EmptyNotice>
                            Pilih alokasi untuk melihat detail dan keputusan.
                        </EmptyNotice>
                    )}
                </div>
            )}
        </Panel>
    );
}

function AllocationDecision({
    budget,
    path,
    updated,
}: {
    budget: Budget;
    path: string;
    updated: () => void;
}) {
    const [action, setAction] = useState(
        budget.can_approve ? 'approve' : 'return',
    );

    return (
        <ActionForm
            label="Catat keputusan"
            submit={async (values) => {
                await api(`${path}/${budget.id}/action`, 'POST', {
                    ...values,
                    version: budget.version,
                });
                updated();
            }}
        >
            <Field
                name="action"
                label="Tindakan"
                value={action}
                onOptionChange={setAction}
                options={[
                    ...(budget.can_approve
                        ? [{ value: 'approve', label: 'Setujui (Manager)' }]
                        : []),
                    ...(budget.can_return
                        ? [
                              {
                                  value: 'return',
                                  label: 'Kembalikan dengan alasan',
                              },
                          ]
                        : []),
                ]}
            />
            <Field
                name="reason"
                label={
                    action === 'return'
                        ? 'Alasan pengembalian'
                        : 'Catatan keputusan (opsional)'
                }
                required={action === 'return'}
                multiline
            />
        </ActionForm>
    );
}

export function AnnualBudgets({
    me,
    year,
    refresh,
}: {
    me: Me;
    year?: number;
    refresh: () => void;
}) {
    const money = useCurrencyFormat();
    const [years, setYears] = useState<Year[]>();
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<string>();
    const manage =
        me.roles.includes('engineering_manager') &&
        me.permissions.includes('annual_budget.manage');
    const canView =
        !!me.business_monitor ||
        me.permissions.includes('annual_budget.manage') ||
        me.permissions.includes('annual_budget.review');
    useEffect(() => {
        if (!canView) return;
        let live = true;
        api<Year[]>(`annual-budgets${year ? `?q=${year}` : ''}`)
            .then((r) => {
                if (live) {
                    setYears(r.data);
                    setError('');
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [year, revision, canView]);
    function updated() {
        setRevision((n) => n + 1);
        refresh();
    }
    if (!canView) return null;
    return (
        <Panel title="Anggaran tahunan Engineering">
            {error && (
                <div className="space-y-2">
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button variant="outline" onClick={updated}>
                        Coba lagi
                    </Button>
                </div>
            )}
            {!years && !error && <LoadingNotice>Memuat plafon…</LoadingNotice>}
            {manage && (
                <Button
                    variant="outline"
                    onClick={() => setAdding((open) => !open)}
                >
                    {adding ? 'Tutup penambahan tahun' : 'Tambah tahun Budget'}
                </Button>
            )}
            {manage && adding && (
                <ActionForm
                    label="Tambah tahun Budget"
                    submit={async (values) => {
                        await api('annual-budgets', 'POST', {
                            year: Number(values.year),
                        });
                        setAdding(false);
                        updated();
                    }}
                >
                    <Field
                        name="year"
                        label="Tahun baru"
                        type="number"
                        min="2000"
                        max="2200"
                    />
                </ActionForm>
            )}
            {!!years?.length && (
                <div
                    className="overflow-x-auto rounded-md border"
                    tabIndex={0}
                    aria-label="Tabel plafon anggaran tahunan"
                >
                    <table className="w-full min-w-[680px] text-sm">
                        <thead>
                            <tr>
                                {[
                                    'Tahun',
                                    'Plafon IDR',
                                    'Alokasi disetujui',
                                    'Proposal berjalan',
                                    'Sisa plafon',
                                    ...(manage ? ['Aksi'] : []),
                                ].map((title) => (
                                    <th key={title} scope="col">
                                        {title}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {years.map((y) => (
                                <Fragment key={y.id}>
                                    <tr>
                                        <td>{y.year}</td>
                                        <td className="text-right tabular-nums">
                                            {money(
                                                y.cap_amount,
                                                'IDR',
                                                'Belum diatur',
                                            )}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {money(
                                                y.approved_project_total,
                                                'IDR',
                                                'Belum tersedia',
                                            )}
                                            {y.rollup_scope === 'assigned' && (
                                                <p className="text-xs text-muted-foreground">
                                                    Dalam scope
                                                </p>
                                            )}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {money(
                                                y.official_pending_total,
                                                'IDR',
                                                'Belum tersedia',
                                            )}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {y.rollup_scope === 'all' &&
                                            (me.business_monitor ||
                                                me.roles.includes(
                                                    'engineering_manager',
                                                ))
                                                ? money(
                                                      y.unallocated_cap,
                                                      'IDR',
                                                      'Belum tersedia',
                                                  )
                                                : '—'}
                                        </td>
                                        {manage && (
                                            <td>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    aria-expanded={
                                                        editing === y.id
                                                    }
                                                    onClick={() =>
                                                        setEditing(
                                                            editing === y.id
                                                                ? undefined
                                                                : y.id,
                                                        )
                                                    }
                                                >
                                                    Ubah {y.year}
                                                </Button>
                                            </td>
                                        )}
                                    </tr>
                                    {manage && editing === y.id && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="bg-muted/30"
                                            >
                                                <ActionForm
                                                    key={`${y.id}:${y.version}`}
                                                    label="Simpan plafon"
                                                    submit={async (values) => {
                                                        await api(
                                                            `annual-budgets/${y.id}/cap`,
                                                            'PATCH',
                                                            {
                                                                ...values,
                                                                version:
                                                                    y.version,
                                                            },
                                                        );
                                                        setEditing(undefined);
                                                        updated();
                                                    }}
                                                >
                                                    <div className="grid items-end gap-3 sm:grid-cols-[1fr_2fr_auto]">
                                                        <Field
                                                            name="cap_amount"
                                                            label={`Plafon IDR ${y.year}`}
                                                            type="number"
                                                            min="0"
                                                            step="0.01"
                                                            value={y.cap_amount}
                                                            inputClassName="text-right tabular-nums"
                                                        />
                                                        <Field
                                                            name="reason"
                                                            label="Alasan perubahan plafon"
                                                        />
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setEditing(
                                                                    undefined,
                                                                )
                                                            }
                                                        >
                                                            Batal
                                                        </Button>
                                                    </div>
                                                </ActionForm>
                                            </td>
                                        </tr>
                                    )}
                                </Fragment>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Panel>
    );
}
