import { useCurrencyFormat, useQuantityFormat } from './currency-format';
import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Result } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { formatDateTime, Panel, states } from './ui';
import WorkPreview from './work-preview';
import type { Work } from './types';

const sections = {
    monitor: 'Pantau antrean',
    mine: 'Menunggu tindakan saya',
    waiting: 'Menunggu pihak lain',
    returned: 'Dikembalikan',
};

const types = {
    ope: 'Pengajuan OPE',
    ope_revision: 'Revisi OPE',
    ope_cancellation: 'Pembatalan OPE',
    project: 'Pengajuan Project',
    project_revision: 'Revisi Project',
    budget: 'Alokasi Budget',
    spp: 'Persetujuan isi SPP',
    bast_release: 'Rilis BAST Project',
    closeout: 'Penutupan Project',
};
import { queryPage, replaceWorkspaceQuery } from './workspace-query';

type Section = keyof typeof sections;
type Entry = {
    work_kind: 'ope' | 'project';
    work_id: number;
    entry_id: number;
    type: keyof typeof types;
    title: string;
    reference: string | null;
    document_number: string | null;
    status: string;
    assignee: string;
    reason: string | null;
    work_year: number | null;
    updated_at: string;
};

function destination(row: Entry) {
    const record = `/work/${row.work_kind}/${row.work_id}`;
    switch (row.type) {
        case 'ope_revision':
            return `${record}#ope-revision`;
        case 'ope_cancellation':
            return `${record}#ope-cancellation`;
        case 'project_revision':
            return `${record}#project-revisions`;
        case 'budget':
            return `/work/budget/${row.work_id}?year=${row.work_year}#budget-${row.entry_id}`;
        case 'spp':
            return `${record}?tab=materials&year=${row.work_year ?? ''}&spp=${row.entry_id}#spp-${row.entry_id}`;
        case 'bast_release':
        case 'closeout':
            return `${record}?tab=documents&section=completion&completion=${row.type === 'bast_release' ? 'bast' : 'closeout'}&entry=${row.entry_id}#${row.type}-${row.entry_id}`;
        default:
            return record;
    }
}

export function focusApprovalTarget(element: HTMLElement | null) {
    if (element && window.location.hash === `#${element.id}`) {
        requestAnimationFrame(() => {
            if (element.isConnected) element.focus();
        });
    }
}

function entryKey(row: Entry) {
    return `${row.type}-${row.work_id}-${row.entry_id}`;
}

function entryStatus(row: Entry) {
    return row.status === 'pending'
        ? 'Menunggu keputusan'
        : row.status === 'verified'
          ? 'Menunggu rilis'
          : row.type === 'budget' &&
              ['draft', 'recommended'].includes(row.status)
            ? 'Menunggu keputusan Manager'
            : (states[row.status] ?? row.status);
}

type Basis = {
    label: string;
    value: string;
    currency?: string;
    unit?: string;
}[];
async function loadBasis(row: Entry, work: Work): Promise<Basis> {
    if (row.type === 'budget') {
        const { data } = await api<
            {
                id: number;
                amount: string;
                category: string;
                reason: string;
                version: number;
            }[]
        >(`core/materials/${row.work_id}/budgets?year=${row.work_year}`);
        const b = data.find((item) => Number(item.id) === row.entry_id);
        return b
            ? [
                  { label: 'Kategori', value: b.category },
                  { label: 'Alokasi IDR', value: b.amount, currency: 'IDR' },
                  { label: 'Alasan alokasi', value: b.reason },
                  { label: 'Versi alokasi', value: String(b.version) },
              ]
            : [];
    }
    if (row.type === 'spp') {
        const { data } = await api<{
            number: string;
            document_date: string;
            version: number;
            lines: {
                code: string;
                description: string;
                quantity: string;
                unit: string;
                active: boolean;
            }[];
        }>(`core/materials/${row.work_id}/spp/${row.entry_id}`);
        return [
            {
                label: 'Dokumen aktual',
                value: `${data.number} · ${data.document_date}`,
            },
            { label: 'Versi SPP', value: String(data.version) },
            ...data.lines
                .filter((line) => line.active)
                .map((line) => ({
                    label: `${line.code} · ${line.description}`,
                    value: line.quantity,
                    unit: line.unit,
                })),
        ];
    }
    if (row.type === 'project_revision') {
        const r = work.revisions?.find(
            (item) => Number(item.id) === row.entry_id,
        );
        return r
            ? [
                  { label: 'Alasan revisi', value: r.reason },
                  ...r.changes.map((change) => ({
                      label: change.field,
                      value: `${change.before ?? '—'} → ${change.after ?? '—'}${change.conflict ? ' · Basis berubah' : ''}`,
                  })),
              ]
            : [];
    }
    if (row.type === 'ope_revision') {
        const proposal = work.ope_revision?.proposal;
        return proposal
            ? [
                  { label: 'Alasan revisi', value: proposal.proposal_reason },
                  ...Object.entries(proposal.after)
                      .filter(
                          ([field, value]) => proposal.before[field] !== value,
                      )
                      .map(([field, value]) => ({
                          label:
                              (
                                  {
                                      title: 'Judul',
                                      background: 'Latar belakang',
                                      current_condition: 'Kondisi saat ini',
                                      expected_condition:
                                          'Kondisi yang diharapkan',
                                      target_date: 'Target Engineering',
                                      scope: 'Ruang lingkup',
                                      specification: 'Spesifikasi',
                                      location: 'Lokasi',
                                  } as Record<string, string>
                              )[field] ?? field,
                          value: `${proposal.before[field] ?? '—'} → ${value ?? '—'}`,
                      })),
              ]
            : [];
    }
    if (row.type === 'bast_release' || row.type === 'closeout') {
        const { data } = await api<{
            handovers: {
                id: number;
                official_number: string | null;
                external_client: string;
                status: string;
                version: number;
                signature_method: string;
            }[];
            closeouts: {
                id: number;
                reason: string;
                material_review: string;
                version: number;
                obligations: { kind: string; due_on: string; reason: string }[];
            }[];
        }>(`core/completion/${row.work_id}`);
        if (row.type === 'bast_release') {
            const h = data.handovers.find(
                (item) => Number(item.id) === row.entry_id,
            );
            return h
                ? [
                      { label: 'Pihak eksternal', value: h.external_client },
                      {
                          label: 'Metode tanda tangan',
                          value:
                              h.signature_method === 'signed_pdf'
                                  ? 'PDF bertanda tangan'
                                  : 'Manager dalam aplikasi',
                      },
                      { label: 'Versi BAST', value: String(h.version) },
                  ]
                : [];
        }
        const c = data.closeouts.find(
            (item) => Number(item.id) === row.entry_id,
        );
        return c
            ? [
                  { label: 'Tinjauan material', value: c.material_review },
                  { label: 'Alasan penutupan', value: c.reason },
                  { label: 'Versi pengajuan', value: String(c.version) },
                  ...c.obligations.map((o) => ({
                      label: `Kewajiban · ${o.due_on}`,
                      value: o.reason,
                  })),
              ]
            : [];
    }
    return [];
}

function ApprovalDetail({ row, section }: { row: Entry; section: Section }) {
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const [loaded, setLoaded] = useState<{ work: Work; basis: Basis }>();
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        let live = true;
        api<Work>(`core/${row.work_kind}/${row.work_id}`)
            .then(async ({ data: work }) => {
                const basis = await loadBasis(row, work);
                if (live) {
                    setLoaded({ work, basis });
                    setError('');
                }
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [row, retry]);
    return (
        <section className="min-w-0 space-y-3" aria-label="Detail persetujuan">
            <div className="space-y-1">
                <p className="text-xs font-medium text-muted-foreground">
                    {types[row.type]} · {row.reference}
                </p>
                <h3 className="text-lg font-semibold break-words">
                    {row.title}
                </h3>
                <Badge variant="secondary">{entryStatus(row)}</Badge>
            </div>
            <dl className="grid gap-2 text-sm">
                <div>
                    <dt className="text-muted-foreground">
                        Pihak yang perlu bertindak
                    </dt>
                    <dd>{row.assignee}</dd>
                </div>
                {row.document_number && (
                    <div>
                        <dt className="text-muted-foreground">Nomor dokumen</dt>
                        <dd>{row.document_number}</dd>
                    </div>
                )}
                <div>
                    <dt className="text-muted-foreground">Diperbarui</dt>
                    <dd>{formatDateTime(row.updated_at)}</dd>
                </div>
                {row.reason && (
                    <div>
                        <dt className="text-muted-foreground">Alasan</dt>
                        <dd className="break-words whitespace-pre-wrap">
                            {row.reason}
                        </dd>
                    </div>
                )}
            </dl>
            {error ? (
                <>
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => {
                            setError('');
                            setRetry((n) => n + 1);
                        }}
                    >
                        Coba lagi detail
                    </Button>
                </>
            ) : !loaded ? (
                <LoadingNotice>Memuat dasar keputusan…</LoadingNotice>
            ) : (
                <>
                    {loaded.basis.length > 0 && (
                        <dl className="divide-y rounded-md border text-sm">
                            {loaded.basis.map((item, index) => (
                                <div key={index} className="p-2">
                                    <dt className="break-words text-muted-foreground">
                                        {item.label}
                                    </dt>
                                    <dd className="break-words whitespace-pre-wrap">
                                        {item.currency
                                            ? money(item.value, item.currency)
                                            : item.unit !== undefined
                                              ? `${qty(item.value)} ${item.unit}`
                                              : item.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    )}
                    <WorkPreview work={loaded.work} />
                </>
            )}
            <Button
                asChild
                variant={section === 'mine' ? 'default' : 'outline'}
            >
                <Link href={destination(row)}>
                    {section === 'mine'
                        ? 'Buka keputusan'
                        : 'Buka detail sumber'}
                </Link>
            </Button>
        </section>
    );
}

export default function ApprovalInbox({
    monitor = false,
    url = '/work/approvals',
}: {
    monitor?: boolean;
    url?: string;
}) {
    const params = new URL(url, 'http://localhost').searchParams;
    const requested = params.get('section') as Section | null;
    const section =
        requested &&
        Object.hasOwn(sections, requested) &&
        (requested !== 'monitor' || monitor)
            ? requested
            : monitor
              ? 'monitor'
              : 'mine';
    const page = queryPage(params);
    const selected = params.get('entry');
    function change(values: Record<string, string>) {
        replaceWorkspaceQuery(url, values, false);
    }
    const [retry, setRetry] = useState(0);
    const [load, setLoad] = useState<
        | { key: string; result: Result<Entry[]> }
        | { key: string; error: string }
    >();
    const key = `${section}:${page}:${retry}`;
    const current = load?.key === key ? load : undefined;
    const result = current && 'result' in current ? current.result : undefined;
    const error = current && 'error' in current ? current.error : '';
    useEffect(() => {
        let live = true;
        api<Entry[]>(`core/approvals?section=${section}&page=${page}`)
            .then((response) => {
                if (!live) return;
                if (response.meta && page > response.meta.last_page) {
                    const next = new URL(window.location.href);
                    next.searchParams.set(
                        'page',
                        String(response.meta.last_page),
                    );
                    next.searchParams.delete('entry');
                    router.replace({
                        url: next.pathname + next.search,
                        preserveState: true,
                        preserveScroll: true,
                    });
                    return;
                }
                setLoad({ key, result: response });
            })
            .catch((e: Error) => {
                if (live) setLoad({ key, error: e.message });
            });
        return () => {
            live = false;
        };
    }, [section, page, retry, key]);
    const meta = result?.meta;
    const row = result?.data.find((item) => entryKey(item) === selected);
    return (
        <Panel title="Antrean persetujuan">
            <div
                className="flex flex-wrap gap-2"
                role="group"
                aria-label="Tampilan antrean"
            >
                {(Object.keys(sections) as Section[])
                    .filter((k) => monitor || k !== 'monitor')
                    .map((k) => (
                        <Button
                            key={k}
                            type="button"
                            variant={section === k ? 'default' : 'outline'}
                            aria-pressed={section === k}
                            onClick={() =>
                                change({ section: k, page: '1', entry: '' })
                            }
                        >
                            {sections[k]}
                        </Button>
                    ))}
            </div>
            {error && (
                <>
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => setRetry((n) => n + 1)}
                    >
                        Coba lagi
                    </Button>
                </>
            )}
            {!current && <LoadingNotice>Memuat antrean…</LoadingNotice>}
            {result && (
                <p role="status" className="text-sm text-muted-foreground">
                    {meta?.total ?? result.data.length} pengajuan
                </p>
            )}
            {result?.data.length === 0 && (
                <EmptyNotice>
                    Tidak ada pengajuan dalam tampilan antrean ini.
                </EmptyNotice>
            )}
            {!!result?.data.length && (
                <div className="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <div
                        className="min-w-0 overflow-auto rounded-md border"
                        tabIndex={0}
                        aria-label="Daftar antrean"
                    >
                        <table className="w-full min-w-[390px] text-sm">
                            <caption className="sr-only">
                                Antrean persetujuan sesuai akses
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Pengajuan</th>
                                    <th scope="col">Status / PIC</th>
                                </tr>
                            </thead>
                            <tbody>
                                {result.data.map((item) => (
                                    <tr
                                        key={entryKey(item)}
                                        className={
                                            selected === entryKey(item)
                                                ? 'bg-muted'
                                                : ''
                                        }
                                    >
                                        <td className="max-w-64">
                                            <Button
                                                variant="link"
                                                className="h-auto p-0 text-left break-words whitespace-normal"
                                                aria-expanded={
                                                    selected === entryKey(item)
                                                }
                                                onClick={() =>
                                                    change({
                                                        entry: entryKey(item),
                                                    })
                                                }
                                            >
                                                {item.title}
                                            </Button>
                                            <p className="text-xs break-words text-muted-foreground">
                                                {types[item.type]} ·{' '}
                                                {item.document_number ??
                                                    item.reference}
                                            </p>
                                        </td>
                                        <td>
                                            <Badge
                                                variant={
                                                    section === 'returned'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {entryStatus(item)}
                                            </Badge>
                                            <p className="mt-1 text-xs">
                                                {item.assignee}
                                            </p>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {row ? (
                        <ApprovalDetail
                            key={entryKey(row)}
                            row={row}
                            section={section}
                        />
                    ) : (
                        <EmptyNotice>
                            Pilih pengajuan untuk melihat dasar keputusan dan
                            tindakan.
                        </EmptyNotice>
                    )}
                </div>
            )}
            {meta && meta.last_page > 1 && (
                <nav
                    aria-label="Halaman antrean"
                    className="flex flex-wrap items-center gap-3"
                >
                    <Button
                        variant="outline"
                        disabled={page <= 1}
                        onClick={() =>
                            change({ page: String(page - 1), entry: '' })
                        }
                    >
                        Sebelumnya
                    </Button>
                    <span>
                        Halaman {page} dari {meta.last_page}
                    </span>
                    <Button
                        variant="outline"
                        disabled={page >= meta.last_page}
                        onClick={() =>
                            change({ page: String(page + 1), entry: '' })
                        }
                    >
                        Berikutnya
                    </Button>
                </nav>
            )}
        </Panel>
    );
}
