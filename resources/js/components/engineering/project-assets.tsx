import AssetCosts from '@/components/engineering/asset-costs';
import { useRecordLocation } from '@/components/engineering/workspace/record-location';
import {
    FormField as Field,
    ValidatedForm,
} from '@/components/engineering/workspace/form';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { api } from '@/api/engineering';
import type { EngineeringDocument, Meta, Result } from '@/api/engineering';
import Documents from '@/components/engineering/documents';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';

type Option = { id: string; code: string; name?: string; title?: string };
type AssetData = {
    code: string;
    name: string;
    category: string;
    location: string;
    department: string;
    model: string | null;
    serial: string | null;
    ready_on: string | null;
    warranty_until: string | null;
    wbs_id: string | null;
};
type Asset = AssetData & {
    id: string;
    project_id: string;
    project_name: string;
    kind: 'new' | 'improvement';
    source_asset: Option | null;
    status: 'identified' | 'verified';
    version: number;
    wbs_code: string | null;
    wbs_title: string | null;
    recorded_by: Actor;
    verified_by: Actor | null;
    verified_at: string | null;
    verification_document_id: string | null;
};
type AssetDetail = Asset & {
    can_verify: boolean;
    can_read_costs?: boolean;
    costs_available?: boolean;
};
type Actor = { id: string; name: string };
type Revision = {
    id: string;
    version: number;
    reason: string;
    before: AssetData;
    after: AssetData;
    recorded_by: Actor;
    created_at: string;
};
type Impact = {
    status: 'unassessed' | 'applicable' | 'not_applicable';
    version: number;
    reason: string | null;
    can_assess: boolean;
};

const fieldNames = {
    code: 'Kode aset atau modifikasi',
    name: 'Nama aset',
    category: 'Kategori',
    location: 'Lokasi',
    department: 'Departemen pengguna',
    model: 'Model',
    serial: 'Nomor seri',
    ready_on: 'Tanggal siap digunakan',
    warranty_until: 'Garansi sampai',
    wbs_id: 'WBS',
} satisfies Record<keyof AssetData, string>;
const states = { identified: 'Teridentifikasi', verified: 'Terverifikasi' };
const impactLabels = {
    unassessed: 'Belum ditetapkan',
    applicable: 'Terkait aset',
    not_applicable: 'Tidak terkait aset',
};
const selectStyle = 'h-10 rounded-md border bg-background px-2 text-sm';
const dates = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeZone: 'Asia/Jakarta',
});
const errorText = (cause: unknown) =>
    cause instanceof Error ? cause.message : 'Permintaan gagal. Coba lagi.';

function PageControls({
    meta,
    go,
}: {
    meta?: Meta;
    go: (page: number) => void;
}) {
    if (!meta || meta.last_page < 2) return null;
    return (
        <div className="flex flex-wrap items-center gap-2 text-sm">
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={meta.current_page <= 1}
                onClick={() => go(meta.current_page - 1)}
            >
                Sebelumnya
            </Button>
            <span>Halaman {meta.current_page}</span>
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={meta.current_page >= meta.last_page}
                onClick={() => go(meta.current_page + 1)}
            >
                Berikutnya
            </Button>
        </div>
    );
}

function useRows<T>(path: string, revision = 0) {
    const [state, setState] = useState<{
        path: string;
        revision: number;
        result?: Result<T[]>;
        error?: string;
    }>();
    useEffect(() => {
        let active = true;
        api<T[]>(path)
            .then((result) => {
                if (active) setState({ path, revision, result });
            })
            .catch((cause) => {
                if (active)
                    setState({ path, revision, error: errorText(cause) });
            });
        return () => {
            active = false;
        };
    }, [path, revision]);

    return state?.path === path && state.revision === revision
        ? state
        : undefined;
}

export function ProjectAssetImpact({
    project,
    openAssets,
}: {
    project: string;
    openAssets: () => void;
}) {
    const [impact, setImpact] = useState<Impact>();
    const [status, setStatus] = useState<Impact['status']>('unassessed');
    const [revision, setRevision] = useState(0);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    useEffect(() => {
        let active = true;
        api<Impact>(`projects/${project}/asset-impact`)
            .then(({ data }) => {
                if (active) {
                    setImpact(data);
                    setStatus(data.status);
                }
            })
            .catch((cause) => {
                if (active) setError(errorText(cause));
            });
        return () => {
            active = false;
        };
    }, [project, revision]);

    async function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!impact || busy) return;
        const data = new FormData(event.currentTarget);
        const reason = data.get('reason') || null;
        setBusy(true);
        setError('');
        try {
            const result = await api<Pick<Impact, 'version' | 'status'>>(
                `projects/${project}/asset-impact`,
                'POST',
                { version: impact.version, status, reason },
            );
            setImpact((current) =>
                current
                    ? {
                          ...current,
                          ...result.data,
                          reason: typeof reason === 'string' ? reason : null,
                      }
                    : current,
            );
        } catch (cause) {
            setError(errorText(cause));
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="space-y-3 border-t pt-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 className="font-semibold">Dampak aset proyek</h3>
                    {impact && (
                        <p className="text-sm text-muted-foreground">
                            {impactLabels[impact.status]}
                        </p>
                    )}
                </div>
                {impact?.status === 'applicable' && (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={openAssets}
                    >
                        Lihat aset proyek
                    </Button>
                )}
            </div>
            {!impact && !error && (
                <LoadingNotice>Memuat dampak aset…</LoadingNotice>
            )}
            {impact?.reason && !impact.can_assess && (
                <p className="text-sm whitespace-pre-wrap">{impact.reason}</p>
            )}
            {impact?.can_assess && (
                <ValidatedForm
                    key={impact.version}
                    onSubmit={(event) => void save(event)}
                >
                    <fieldset
                        disabled={busy}
                        className="flex flex-wrap items-end gap-2"
                    >
                        <Field label="Status dampak aset">
                            <select
                                className={selectStyle}
                                value={status === 'unassessed' ? '' : status}
                                required
                                onChange={(event) =>
                                    setStatus(
                                        event.target.value as Impact['status'],
                                    )
                                }
                            >
                                <option value="">Pilih status</option>
                                <option value="applicable">Terkait aset</option>
                                <option value="not_applicable">
                                    Tidak terkait aset
                                </option>
                            </select>
                        </Field>
                        <Field
                            label={
                                status === 'not_applicable'
                                    ? 'Alasan'
                                    : 'Alasan (opsional)'
                            }
                        >
                            <Input
                                name="reason"
                                maxLength={2000}
                                defaultValue={impact.reason ?? ''}
                                required={status === 'not_applicable'}
                            />
                        </Field>
                        <Button type="submit" size="sm">
                            Simpan dampak aset
                        </Button>
                    </fieldset>
                </ValidatedForm>
            )}
            {error && (
                <div className="flex flex-wrap items-center gap-2">
                    <ErrorNotice className="flex-1">{error}</ErrorNotice>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            setError('');
                            setRevision((value) => value + 1);
                        }}
                    >
                        Muat ulang
                    </Button>
                </div>
            )}
        </section>
    );
}

function Picker({
    label,
    endpoint,
    selected,
    pick,
}: {
    label: string;
    endpoint: string;
    selected?: Option;
    pick: (item?: Option) => void;
}) {
    const [page, setPage] = useState(1);
    const [query, setQuery] = useState('');
    const state = useRows<Option>(
        `${endpoint}${endpoint.includes('?') ? '&' : '?'}page=${page}&per_page=10&q=${encodeURIComponent(query)}`,
    );
    const items = state?.result?.data ?? [];
    const options =
        selected && !items.some((item) => item.id === selected.id)
            ? [selected, ...items]
            : items;

    return (
        <div className="space-y-2 rounded-md border p-3">
            <ValidatedForm
                className="flex flex-wrap items-end gap-2"
                onSubmit={(event) => {
                    event.preventDefault();
                    const value = new FormData(event.currentTarget).get('q');
                    setQuery(typeof value === 'string' ? value.trim() : '');
                    setPage(1);
                }}
            >
                <Field label={`Cari ${label.toLowerCase()}`}>
                    <Input name="q" maxLength={100} />
                </Field>
                <Button type="submit" variant="outline" size="sm">
                    Cari
                </Button>
            </ValidatedForm>
            <Field label={label}>
                <select
                    className={selectStyle}
                    value={selected?.id ?? ''}
                    onChange={(event) =>
                        pick(
                            options.find(
                                (item) => item.id === event.target.value,
                            ),
                        )
                    }
                >
                    <option value="">Pilih {label.toLowerCase()}</option>
                    {options.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.code} · {item.name ?? item.title}
                        </option>
                    ))}
                </select>
            </Field>
            {!state && <LoadingNotice>Memuat pilihan…</LoadingNotice>}
            {state?.error && <ErrorNotice>{state.error}</ErrorNotice>}
            {state?.result?.data.length === 0 && (
                <EmptyNotice>Pilihan tidak ditemukan.</EmptyNotice>
            )}
            <PageControls meta={state?.result?.meta} go={setPage} />
        </div>
    );
}

function AssetForm({
    asset,
    done,
    close,
}: {
    asset?: AssetDetail;
    done: (id: string) => void;
    close: () => void;
}) {
    const [project, setProject] = useState<Option>();
    const [wbs, setWbs] = useState<Option | undefined>(() =>
        asset?.wbs_id
            ? {
                  id: asset.wbs_id,
                  code: asset.wbs_code ?? asset.wbs_id,
                  title: asset.wbs_title ?? undefined,
              }
            : undefined,
    );
    const [source, setSource] = useState<Option>();
    const [improvement, setImprovement] = useState(false);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const projectId = asset?.project_id ?? project?.id;

    async function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (busy || !projectId || (improvement && !source)) return;
        const form = new FormData(event.currentTarget);
        const data = {
            ...Object.fromEntries(form),
            wbs_id: wbs?.id ?? null,
            ...(asset
                ? { version: asset.version }
                : {
                      project_id: projectId,
                      improves_asset_id: source?.id ?? null,
                  }),
        };
        setBusy(true);
        setError('');
        try {
            const result = await api<{ id: string }>(
                asset ? `assets/${asset.id}` : 'assets',
                asset ? 'PATCH' : 'POST',
                data,
            );
            done(result.data.id);
        } catch (cause) {
            setError(errorText(cause));
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="space-y-3 rounded-md border p-4">
            <h3 className="font-semibold">
                {asset ? `Koreksi ${asset.code}` : 'Catat aset proyek'}
            </h3>
            {!asset && (
                <>
                    <Picker
                        label="Proyek terkait aset"
                        endpoint="asset-projects"
                        selected={project}
                        pick={(item) => {
                            setProject(item);
                            setWbs(undefined);
                        }}
                    />
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={improvement}
                            onChange={(event) => {
                                setImprovement(event.target.checked);
                                setSource(undefined);
                            }}
                        />{' '}
                        Modifikasi aset yang sudah terverifikasi
                    </label>
                    {improvement && (
                        <Picker
                            label="Aset asal"
                            endpoint="assets?status=verified"
                            selected={source}
                            pick={setSource}
                        />
                    )}
                </>
            )}
            {projectId && (
                <Picker
                    key={projectId}
                    label="WBS proyek (opsional)"
                    endpoint={`projects/${projectId}/asset-wbs`}
                    selected={wbs}
                    pick={setWbs}
                />
            )}
            <ValidatedForm onSubmit={(event) => void save(event)}>
                <fieldset disabled={busy} className="min-w-0 space-y-3">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <Field label={fieldNames.code}>
                            <Input
                                name="code"
                                maxLength={80}
                                defaultValue={asset?.code}
                                required
                            />
                        </Field>
                        <Field label={fieldNames.name}>
                            <Input
                                name="name"
                                maxLength={200}
                                defaultValue={asset?.name}
                                required
                            />
                        </Field>
                        <Field label={fieldNames.category}>
                            <Input
                                name="category"
                                maxLength={120}
                                defaultValue={asset?.category}
                                required
                            />
                        </Field>
                        <Field label={fieldNames.location}>
                            <Input
                                name="location"
                                maxLength={200}
                                defaultValue={asset?.location}
                                required
                            />
                        </Field>
                        <Field label={fieldNames.department}>
                            <Input
                                name="department"
                                maxLength={120}
                                defaultValue={asset?.department}
                                required
                            />
                        </Field>
                        <Field label="Model (opsional)">
                            <Input
                                name="model"
                                maxLength={120}
                                defaultValue={asset?.model ?? ''}
                            />
                        </Field>
                        <Field label="Nomor seri (opsional)">
                            <Input
                                name="serial"
                                maxLength={120}
                                defaultValue={asset?.serial ?? ''}
                            />
                        </Field>
                        <Field label={fieldNames.ready_on}>
                            <Input
                                type="date"
                                name="ready_on"
                                defaultValue={asset?.ready_on ?? ''}
                            />
                        </Field>
                        <Field label={fieldNames.warranty_until}>
                            <Input
                                type="date"
                                name="warranty_until"
                                defaultValue={asset?.warranty_until ?? ''}
                            />
                        </Field>
                        {asset && (
                            <Field label="Alasan koreksi">
                                <Input
                                    name="reason"
                                    maxLength={2000}
                                    required
                                />
                            </Field>
                        )}
                    </div>
                    {error && <ErrorNotice>{error}</ErrorNotice>}
                    <div className="flex gap-2">
                        <Button
                            type="submit"
                            disabled={!projectId || (improvement && !source)}
                        >
                            Simpan aset
                        </Button>
                        <Button type="button" variant="outline" onClick={close}>
                            Kembali
                        </Button>
                    </div>
                </fieldset>
            </ValidatedForm>
        </section>
    );
}

function AssetHistory({ id, version }: { id: string; version: number }) {
    const [page, setPage] = useState(1);
    const state = useRows<Revision>(
        `assets/${id}/history?page=${page}&per_page=10`,
        version,
    );
    return (
        <section className="space-y-2 border-t pt-3">
            <h4 className="font-semibold">Riwayat koreksi aset</h4>
            {!state && <LoadingNotice>Memuat riwayat…</LoadingNotice>}
            {state?.error && <ErrorNotice>{state.error}</ErrorNotice>}
            {state?.result?.data.length === 0 && (
                <EmptyNotice>Belum ada koreksi aset.</EmptyNotice>
            )}
            {state?.result?.data.map((row) => (
                <article key={row.id} className="space-y-1 border-b py-2">
                    <p className="font-medium">
                        {row.recorded_by.name} ·{' '}
                        {dates.format(new Date(row.created_at))}
                    </p>
                    <p className="whitespace-pre-wrap">{row.reason}</p>
                    <ul className="space-y-1">
                        {(Object.keys(fieldNames) as (keyof AssetData)[])
                            .filter((key) => row.before[key] !== row.after[key])
                            .map((key) => (
                                <li key={key}>
                                    {fieldNames[key]} ·{' '}
                                    {row.before[key] ?? 'Kosong'} →{' '}
                                    {row.after[key] ?? 'Kosong'}
                                </li>
                            ))}
                    </ul>
                </article>
            ))}
            <PageControls meta={state?.result?.meta} go={setPage} />
        </section>
    );
}

export default function ProjectAssets({
    manage,
    project,
    fixedProject = false,
}: {
    manage: boolean;
    fixedProject?: boolean;
    project?: { id: string; name: string };
}) {
    const [filter, setFilter] = useState(project);
    const [query, setQuery] = useState('');
    const [page, setPage] = useState(1);
    const [revision, setRevision] = useState(0);
    const [selected, setSelected] = useRecordLocation('asset');
    const [detail, setDetail] = useState<AssetDetail>();
    const [editor, setEditor] = useState<'new' | AssetDetail>();
    const [files, setFiles] = useState<EngineeringDocument[]>([]);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [showHistory, setShowHistory] = useState(false);
    const list = useRows<Asset>(
        `assets?page=${page}&q=${encodeURIComponent(query)}${filter ? '&project_id=' + filter.id : ''}`,
        revision,
    );

    const scopedProject = fixedProject ? project?.id : undefined;
    useEffect(() => {
        if (!selected) return;
        let active = true;
        api<AssetDetail>(`assets/${selected}`)
            .then(({ data }) => {
                if (
                    active &&
                    (!scopedProject ||
                        String(data.project_id) === scopedProject)
                )
                    setDetail(data);
                else if (active)
                    setError('Aset tidak terkait dengan Project terpilih.');
            })
            .catch((cause) => {
                if (active) setError(errorText(cause));
            });
        return () => {
            active = false;
        };
    }, [selected, revision, scopedProject]);

    function select(id?: string) {
        if (selected === id) return;
        setSelected(id);
        setDetail(undefined);
        setFiles([]);
        setError('');
        setShowHistory(false);
    }

    function refresh() {
        setError('');
        setRevision((value) => value + 1);
    }

    async function verify(
        event: FormEvent<HTMLFormElement>,
        asset: AssetDetail,
    ) {
        event.preventDefault();
        if (busy) return;
        const form = new FormData(event.currentTarget);
        setBusy(true);
        setError('');
        try {
            await api(`assets/${asset.id}/verify`, 'POST', {
                version: asset.version,
                document_id: form.get('document_id'),
            });
            refresh();
        } catch (cause) {
            setError(errorText(cause));
        } finally {
            setBusy(false);
        }
    }

    return (
        <section className="space-y-4 rounded-xl border bg-card p-4">
            {(selected || editor) && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => {
                        setEditor(undefined);
                        setSelected(undefined);
                    }}
                >
                    ← Kembali ke daftar
                </Button>
            )}

            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-semibold">Register aset proyek</h2>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={refresh}
                    >
                        Muat ulang
                    </Button>
                    {manage && !editor && (
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setEditor('new')}
                        >
                            Catat aset
                        </Button>
                    )}
                </div>
            </div>
            {!selected && !editor && filter && (
                <div className="flex items-center gap-2 text-sm">
                    <p>Proyek {filter.name}</p>
                    {!fixedProject && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setFilter(undefined);
                                setPage(1);
                            }}
                        >
                            Semua proyek
                        </Button>
                    )}
                </div>
            )}
            {!selected && !editor && (
                <ValidatedForm
                    className="flex flex-wrap items-end gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const term = new FormData(event.currentTarget).get('q');
                        setQuery(typeof term === 'string' ? term.trim() : '');
                        setPage(1);
                    }}
                >
                    <Field label="Cari nama atau kode aset">
                        <Input name="q" maxLength={100} />
                    </Field>
                    <Button type="submit" variant="outline" size="sm">
                        Cari
                    </Button>
                </ValidatedForm>
            )}
            {editor && (
                <AssetForm
                    asset={editor === 'new' ? undefined : editor}
                    close={() => setEditor(undefined)}
                    done={(id) => {
                        setEditor(undefined);
                        select(id);
                        if (editor === 'new' && !fixedProject) {
                            setFilter(undefined);
                            setQuery('');
                            setPage(1);
                        }
                        refresh();
                    }}
                />
            )}
            {!selected && !editor && !list && (
                <LoadingNotice>Memuat aset…</LoadingNotice>
            )}
            {!selected && !editor && list?.error && (
                <ErrorNotice>{list.error}</ErrorNotice>
            )}
            {!selected && !editor && list?.result?.data.length === 0 && (
                <EmptyNotice>Belum ada aset dalam cakupan ini.</EmptyNotice>
            )}
            {!selected &&
                !editor &&
                list?.result &&
                list.result.data.length > 0 && (
                    <div className="overflow-x-auto rounded-md border">
                        <table className="min-w-[40rem] text-sm">
                            <thead>
                                <tr>
                                    {[
                                        'No. Barcode',
                                        'Nama Aset',
                                        'No. PO',
                                        'No. ERS',
                                        'Status',
                                        'Aksi',
                                    ].map((title) => (
                                        <th key={title} scope="col">
                                            {title}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            {Array.from(
                                new Map(
                                    list.result.data.map((asset) => [
                                        asset.project_id,
                                        asset.project_name,
                                    ]),
                                ),
                            ).map(([id, name]) => (
                                <tbody key={id}>
                                    <tr>
                                        <th
                                            colSpan={6}
                                            scope="rowgroup"
                                            className="bg-muted text-left"
                                        >
                                            {name}
                                        </th>
                                    </tr>
                                    {list.result?.data
                                        .filter(
                                            (asset) => asset.project_id === id,
                                        )
                                        .map((asset) => (
                                            <tr key={asset.id}>
                                                <td>—</td>
                                                <td>
                                                    {asset.name}
                                                    <div className="text-xs text-muted-foreground">
                                                        {asset.code}
                                                    </div>
                                                </td>
                                                <td>—</td>
                                                <td>—</td>
                                                <td>{states[asset.status]}</td>
                                                <td>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            select(asset.id)
                                                        }
                                                    >
                                                        Buka aset
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                </tbody>
                            ))}
                        </table>
                    </div>
                )}
            {!selected && !editor && (
                <PageControls meta={list?.result?.meta} go={setPage} />
            )}
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {selected && !detail && !error && (
                <LoadingNotice>Memuat detail aset…</LoadingNotice>
            )}
            {detail && !editor && (
                <article className="space-y-3 rounded-md border p-4 text-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 className="font-semibold">
                                {detail.code} · {detail.name}
                            </h3>
                            <p className="text-muted-foreground">
                                {detail.project_name} · {states[detail.status]}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {manage && detail.status === 'identified' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setEditor(detail)}
                                >
                                    Koreksi aset
                                </Button>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => select()}
                            >
                                Tutup aset
                            </Button>
                        </div>
                    </div>
                    <dl className="grid gap-2 sm:grid-cols-2">
                        <div>
                            <dt className="font-medium">Kategori</dt>
                            <dd>{detail.category}</dd>
                        </div>
                        <div>
                            <dt className="font-medium">Lokasi</dt>
                            <dd>{detail.location}</dd>
                        </div>
                        <div>
                            <dt className="font-medium">Departemen pengguna</dt>
                            <dd>{detail.department}</dd>
                        </div>
                        {detail.model && (
                            <div>
                                <dt className="font-medium">Model</dt>
                                <dd>{detail.model}</dd>
                            </div>
                        )}
                        {detail.serial && (
                            <div>
                                <dt className="font-medium">Nomor seri</dt>
                                <dd>{detail.serial}</dd>
                            </div>
                        )}
                        {detail.wbs_id && (
                            <div>
                                <dt className="font-medium">WBS</dt>
                                <dd>
                                    {detail.wbs_code} · {detail.wbs_title}
                                </dd>
                            </div>
                        )}
                        {detail.kind === 'improvement' && (
                            <div>
                                <dt className="font-medium">
                                    Jenis pencatatan
                                </dt>
                                <dd>
                                    Modifikasi
                                    {detail.source_asset &&
                                        ` · ${detail.source_asset.code} · ${detail.source_asset.name}`}
                                </dd>
                            </div>
                        )}
                        <div>
                            <dt className="font-medium">Siap digunakan</dt>
                            <dd>
                                {detail.ready_on
                                    ? dates.format(new Date(detail.ready_on))
                                    : 'Belum dicatat'}
                            </dd>
                        </div>
                        {detail.warranty_until && (
                            <div>
                                <dt className="font-medium">Garansi sampai</dt>
                                <dd>
                                    {dates.format(
                                        new Date(detail.warranty_until),
                                    )}
                                </dd>
                            </div>
                        )}
                    </dl>
                    {detail.verified_by && (
                        <p>
                            Diverifikasi oleh {detail.verified_by.name}
                            {detail.verified_at &&
                                ` · ${dates.format(new Date(detail.verified_at))}`}
                        </p>
                    )}
                    <Documents
                        key={detail.id}
                        subjectType="asset"
                        subjectId={detail.id}
                        version={detail.version}
                        canUpload={manage && detail.status === 'identified'}
                        onFiles={setFiles}
                        onVersion={(version) => {
                            setDetail((current) =>
                                current?.id === detail.id
                                    ? { ...current, version }
                                    : current,
                            );
                        }}
                    />
                    {detail.can_read_costs && (
                        <AssetCosts
                            key={detail.id}
                            assetId={detail.id}
                            projectId={detail.project_id}
                            assetVersion={detail.version}
                            available={detail.costs_available ?? false}
                            files={files}
                        />
                    )}
                    {detail.can_verify && (
                        <ValidatedForm
                            className="flex flex-wrap items-end gap-2 border-t pt-3"
                            onSubmit={(event) => void verify(event, detail)}
                        >
                            <Field label="Bukti verifikasi">
                                <select
                                    name="document_id"
                                    className={selectStyle}
                                    required
                                >
                                    <option value="">
                                        {files.length > 0
                                            ? 'Pilih bukti privat'
                                            : 'Belum ada bukti privat'}
                                    </option>
                                    {files.map((file) => (
                                        <option key={file.id} value={file.id}>
                                            {file.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={busy || files.length === 0}
                            >
                                Verifikasi aset
                            </Button>
                        </ValidatedForm>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        aria-expanded={showHistory}
                        onClick={() => setShowHistory((current) => !current)}
                    >
                        {showHistory
                            ? 'Tutup riwayat koreksi'
                            : 'Lihat riwayat koreksi'}
                    </Button>
                    {showHistory && (
                        <AssetHistory
                            key={detail.id}
                            id={detail.id}
                            version={detail.version}
                        />
                    )}
                </article>
            )}
        </section>
    );
}
