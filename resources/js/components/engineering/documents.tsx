import { ValidatedForm } from '@/components/engineering/workspace/form';
import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { api, downloadDocument } from '@/api/engineering';
import type { EngineeringDocument, Meta } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';

type Props = {
    subjectType:
        | 'client_request'
        | 'project'
        | 'task'
        | 'spp'
        | 'material_receipt'
        | 'asset'
        | 'testing_record'
        | 'punch_item'
        | 'bast_version';
    subjectId: string;
    version: number;
    canUpload: boolean;
    onVersion: (version: number) => void;
    onFiles?: (files: EngineeringDocument[]) => void;
};

export default function Documents({
    subjectType,
    subjectId,
    version,
    canUpload,
    onVersion,
    onFiles,
}: Props) {
    const [files, setFiles] = useState<EngineeringDocument[]>([]);
    const [meta, setMeta] = useState<Meta>();
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [uploading, setUploading] = useState(false);
    const [downloading, setDownloading] = useState<string>();
    const [error, setError] = useState('');

    const load = useCallback(
        async (currentPage: number, signal?: AbortSignal) => {
            setLoading(true);
            setError('');
            try {
                const result = await api<EngineeringDocument[]>(
                    `files?subject_type=${subjectType}&subject_id=${subjectId}&page=${currentPage}`,
                );
                if (signal?.aborted) return;
                setFiles(result.data);
                onFiles?.(result.data);
                setMeta(result.meta);
            } catch (cause) {
                if (signal?.aborted) return;
                setFiles([]);
                setMeta(undefined);
                setError(
                    cause instanceof Error
                        ? cause.message
                        : 'Lampiran gagal dimuat.',
                );
            } finally {
                if (!signal?.aborted) setLoading(false);
            }
        },
        [subjectType, subjectId, onFiles],
    );

    useEffect(() => {
        const controller = new AbortController();
        void load(page, controller.signal);
        return () => controller.abort();
    }, [load, page]);

    const upload = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (uploading) return;
        const form = event.currentTarget;
        const data = new FormData(form);
        data.set('subject_type', subjectType);
        data.set('subject_id', subjectId);
        data.set('version', String(version));
        setUploading(true);
        setError('');
        try {
            const result = await api<{ id: string; version: number }>(
                'files',
                'POST',
                data,
            );
            onVersion(result.data.version);
            form.reset();
            if (page === 1) await load(1);
            else setPage(1);
        } catch (cause) {
            setError(
                cause instanceof Error
                    ? cause.message
                    : 'Lampiran gagal diunggah.',
            );
        } finally {
            setUploading(false);
        }
    };

    const download = async (file: EngineeringDocument) => {
        setDownloading(file.id);
        setError('');
        try {
            await downloadDocument(file);
        } catch (cause) {
            setError(
                cause instanceof Error
                    ? cause.message
                    : 'Lampiran gagal diunduh.',
            );
        } finally {
            setDownloading(undefined);
        }
    };

    return (
        <section className="space-y-3 border-t pt-4">
            <h4 className="font-semibold">
                {subjectType === 'spp'
                    ? 'Dokumen SPP'
                    : subjectType === 'task'
                      ? 'Lampiran bukti tugas'
                      : subjectType === 'project'
                        ? 'Lampiran internal proyek'
                        : 'Lampiran permintaan'}
            </h4>
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {loading && <LoadingNotice>Memuat lampiran…</LoadingNotice>}
            {!loading && !error && !files.length && (
                <EmptyNotice>Belum ada lampiran.</EmptyNotice>
            )}
            {!loading && files.length > 0 && (
                <ul className="divide-y rounded-md border text-sm">
                    {files.map((file) => (
                        <li
                            key={file.id}
                            className="flex items-center justify-between gap-3 p-2"
                        >
                            <span className="min-w-0 wrap-anywhere">
                                {file.name}
                            </span>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={downloading !== undefined}
                                aria-label={`Unduh ${file.name}`}
                                onClick={() => void download(file)}
                            >
                                {downloading === file.id
                                    ? 'Mengunduh...'
                                    : 'Unduh'}
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            {!loading && meta && meta.last_page > 1 && (
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={uploading || page === 1}
                        onClick={() => setPage(page - 1)}
                    >
                        Sebelumnya
                    </Button>
                    <span>
                        Halaman {page} dari {meta.last_page}
                    </span>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={uploading || page === meta.last_page}
                        onClick={() => setPage(page + 1)}
                    >
                        Berikutnya
                    </Button>
                </div>
            )}
            {canUpload && (
                <ValidatedForm
                    className="flex flex-wrap items-end gap-2"
                    onSubmit={(event) => void upload(event)}
                >
                    <label className="grid gap-1 text-sm">
                        PDF, PNG, atau JPEG hingga 20 MB
                        <Input
                            name="file"
                            type="file"
                            accept=".pdf,.png,.jpg,.jpeg"
                            required
                            disabled={uploading}
                        />
                    </label>
                    <Button type="submit" disabled={uploading}>
                        {uploading ? 'Memeriksa lampiran...' : 'Unggah'}
                    </Button>
                </ValidatedForm>
            )}
        </section>
    );
}
