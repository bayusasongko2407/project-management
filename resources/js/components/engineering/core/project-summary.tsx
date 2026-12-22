import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import {
    api,
    downloadFile,
    EngineeringApiError,
    engineeringRequestKey,
    projectSummaryPreview,
} from '@/api/engineering';
import type { Result } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { formatDateTime, Panel, PanelSection } from './ui';

type History = {
    id: number;
    previous_id: number | null;
    name: string;
    author: string;
    created_at: string;
    generation: number;
    project_version: number;
    template_version: number;
    draft: boolean;
};

type Catalog = {
    can_read_pdf: boolean;
    can_generate: boolean;
    history: History[];
};

type Snapshot = {
    template: { title: string; version: number };
    source: { name: string; reference: string; reference_label: string };
    rows: { label: string; value: string }[];
};

function SourceSnapshot({
    path,
    generation,
}: {
    path: string;
    generation: number;
}) {
    const [snapshot, setSnapshot] = useState<Snapshot>();
    const [opened, setOpened] = useState(false);
    const [error, setError] = useState('');

    async function toggle() {
        if (opened) {
            setOpened(false);
            return;
        }
        setOpened(true);
        if (snapshot) return;
        setError('');
        try {
            setSnapshot((await api<Snapshot>(path)).data);
        } catch (e) {
            setError((e as Error).message);
        }
    }

    return (
        <div className="w-full">
            <Button variant="ghost" aria-expanded={opened} onClick={toggle}>
                {opened ? 'Tutup' : 'Lihat'} data sumber generasi {generation}
            </Button>
            {opened && (
                <div className="mt-2 space-y-3 rounded-md border bg-muted/20 p-3 text-sm">
                    {error && <ErrorNotice>{error}</ErrorNotice>}
                    {!snapshot && !error && (
                        <LoadingNotice>Memuat data sumber…</LoadingNotice>
                    )}
                    {snapshot && (
                        <>
                            <p className="font-medium">
                                {snapshot.template.title} · Template v
                                {snapshot.template.version}
                            </p>
                            <p>
                                {snapshot.source.name} ·{' '}
                                {snapshot.source.reference_label}{' '}
                                {snapshot.source.reference}
                            </p>
                            <dl className="grid gap-3">
                                {snapshot.rows.map(({ label, value }) => (
                                    <div key={label}>
                                        <dt className="text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="break-words whitespace-pre-wrap">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </>
                    )}
                </div>
            )}
        </div>
    );
}

export default function ProjectSummary({ id }: { id: string }) {
    const path = `core/project/${id}/summary`;
    const [catalog, setCatalog] = useState<Result<Catalog>>();
    const [preview, setPreview] = useState<{
        url: string;
        basis: string;
        key: string;
    }>();
    const [error, setError] = useState('');
    const [operationError, setOperationError] = useState('');
    const [message, setMessage] = useState('');
    const [busy, setBusy] = useState(false);
    const [loading, setLoading] = useState(true);
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const requestedPage = Number(params.get('summary_page'));
    const page =
        Number.isSafeInteger(requestedPage) && requestedPage > 0
            ? requestedPage
            : 1;
    const selected = Number(params.get('summary_file'));
    function selectSummary(pageNumber: number, fileId?: number) {
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('summary_page', String(pageNumber));
        if (fileId) next.searchParams.set('summary_file', String(fileId));
        else next.searchParams.delete('summary_file');
        router.replace({
            url: next.pathname + next.search,
            preserveState: true,
            preserveScroll: true,
        });
    }
    const [refresh, setRefresh] = useState(0);

    useEffect(() => {
        let live = true;
        setError('');
        setLoading(true);
        api<Catalog>(`${path}?page=${page}`)
            .then((result) => {
                if (live) setCatalog(result);
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            })
            .finally(() => {
                if (live) setLoading(false);
            });
        return () => {
            live = false;
        };
    }, [path, page, refresh]);

    useEffect(() => {
        return () => {
            if (preview) URL.revokeObjectURL(preview.url);
        };
    }, [preview]);

    async function openPreview() {
        setBusy(true);
        setOperationError('');
        setMessage('');
        setPreview(undefined);
        try {
            const data = await projectSummaryPreview(`${path}/preview`);
            setPreview({ ...data, key: engineeringRequestKey() });
        } catch (e) {
            setOperationError((e as Error).message);
        } finally {
            setBusy(false);
        }
    }

    async function generate() {
        if (!preview || busy) return;
        setBusy(true);
        setOperationError('');
        try {
            const { data } = await api<{ generation: number }>(
                path,
                'POST',
                { basis: preview.basis },
                preview.key,
            );
            setMessage(`PDF generasi ${data.generation} tersimpan di riwayat.`);
            setPreview(undefined);
            selectSummary(1);
            setRefresh((n) => n + 1);
        } catch (e) {
            if (e instanceof EngineeringApiError && e.status === 409)
                setPreview(undefined);
            setOperationError((e as Error).message);
        } finally {
            setBusy(false);
        }
    }

    async function download(file: History) {
        setOperationError('');
        try {
            await downloadFile(`${path}/${file.id}`, file.name);
        } catch (e) {
            setOperationError((e as Error).message);
        }
    }

    const history = catalog?.data.history ?? [];
    const lastPage = catalog?.meta?.last_page ?? 1;
    return (
        <Panel title="PDF Ringkasan Project">
            {error && (
                <>
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => setRefresh((n) => n + 1)}
                    >
                        Coba lagi
                    </Button>
                </>
            )}
            {operationError && <ErrorNotice>{operationError}</ErrorNotice>}
            {message && (
                <p role="status" className="status-pill status-good">
                    {message}
                </p>
            )}
            {catalog?.data.can_read_pdf && !error && (
                <PanelSection title="Pratinjau dan simpan">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={openPreview}
                            disabled={busy}
                        >
                            {preview
                                ? 'Muat ulang pratinjau'
                                : 'Tampilkan pratinjau PDF'}
                        </Button>
                        {preview && catalog.data.can_generate && (
                            <Button onClick={generate} disabled={busy}>
                                Simpan PDF ke riwayat
                            </Button>
                        )}
                    </div>
                    {busy && <LoadingNotice>Memproses PDF…</LoadingNotice>}
                    {preview && (
                        <div className="space-y-2">
                            <p className="text-sm text-muted-foreground">
                                Pratinjau internal belum tersimpan di riwayat.
                            </p>
                            <a
                                className="inline-flex min-h-11 items-center text-sm font-medium text-primary underline"
                                href={preview.url}
                                target="_blank"
                                rel="noopener"
                            >
                                Buka pratinjau PDF di tab baru
                            </a>
                            <iframe
                                title="Pratinjau Ringkasan Project"
                                src={preview.url}
                                className="h-[32rem] w-full rounded-md border bg-background"
                            />
                        </div>
                    )}
                </PanelSection>
            )}
            <PanelSection title="Riwayat pembuatan">
                <div aria-busy={loading} className="space-y-3">
                    {loading && (
                        <LoadingNotice>Memuat riwayat PDF…</LoadingNotice>
                    )}
                    {!loading && !error && history.length === 0 && (
                        <EmptyNotice>
                            Belum ada PDF Ringkasan Project yang tersimpan.
                        </EmptyNotice>
                    )}
                    {!loading && !error && history.length > 0 && (
                        <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                            <div className="min-w-0 overflow-x-auto rounded-md border">
                                <table className="w-full min-w-[440px] text-sm">
                                    <thead>
                                        <tr>
                                            {[
                                                'Generasi',
                                                'Versi template / Project',
                                                'Dibuat',
                                            ].map((title) => (
                                                <th key={title} scope="col">
                                                    {title}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {history.map((file) => (
                                            <tr
                                                key={file.id}
                                                className={
                                                    selected === Number(file.id)
                                                        ? 'bg-muted'
                                                        : ''
                                                }
                                            >
                                                <td>
                                                    <Button
                                                        variant="link"
                                                        className="h-auto p-0"
                                                        aria-expanded={
                                                            selected ===
                                                            Number(file.id)
                                                        }
                                                        onClick={() =>
                                                            selectSummary(
                                                                page,
                                                                Number(file.id),
                                                            )
                                                        }
                                                    >
                                                        Generasi{' '}
                                                        {file.generation}
                                                    </Button>
                                                    {file.draft && (
                                                        <Badge variant="outline">
                                                            Draf
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td>
                                                    v{file.template_version} / v
                                                    {file.project_version}
                                                </td>
                                                <td>
                                                    {formatDateTime(
                                                        file.created_at,
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {history
                                .filter((file) => Number(file.id) === selected)
                                .map((file) => (
                                    <div
                                        key={file.id}
                                        className="min-w-0 space-y-3"
                                    >
                                        <h3 className="font-semibold break-all">
                                            {file.name}
                                        </h3>
                                        <p className="text-sm">
                                            {file.author} ·{' '}
                                            {formatDateTime(file.created_at)}
                                        </p>
                                        {catalog?.data.can_read_pdf && (
                                            <>
                                                <Button
                                                    variant="outline"
                                                    onClick={() =>
                                                        download(file)
                                                    }
                                                >
                                                    Unduh PDF generasi{' '}
                                                    {file.generation}
                                                </Button>
                                                <SourceSnapshot
                                                    path={`${path}/${file.id}/snapshot`}
                                                    generation={file.generation}
                                                />
                                            </>
                                        )}
                                    </div>
                                ))}
                            {!history.some(
                                (file) => Number(file.id) === selected,
                            ) && (
                                <EmptyNotice>
                                    Pilih generasi untuk membuka PDF dan data
                                    sumber.
                                </EmptyNotice>
                            )}
                        </div>
                    )}
                    {lastPage > 1 && (
                        <nav
                            className="flex flex-wrap items-center gap-2"
                            aria-label="Halaman riwayat PDF"
                        >
                            <Button
                                variant="outline"
                                disabled={loading || page === 1}
                                onClick={() => selectSummary(page - 1)}
                            >
                                Sebelumnya
                            </Button>
                            <span className="text-sm">
                                Halaman {page} dari {lastPage}
                            </span>
                            <Button
                                variant="outline"
                                disabled={loading || page >= lastPage}
                                onClick={() => selectSummary(page + 1)}
                            >
                                Berikutnya
                            </Button>
                        </nav>
                    )}
                </div>
            </PanelSection>
        </Panel>
    );
}
