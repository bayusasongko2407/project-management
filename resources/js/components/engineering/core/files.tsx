import { useEffect, useRef, useState } from 'react';
import { api, workDocumentPreview } from '@/api/engineering';
import { router, usePage } from '@inertiajs/react';
import { reportValidation } from '@/components/engineering/workspace/form';
import type { Me } from '@/api/engineering';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { Button } from '@/components/ui/button';
import type { Options, Work } from './types';
import { Badge } from '@/components/ui/badge';
import { uploadAttachments } from './ope-upload';
import type { UploadEntry } from './ope-upload';
import UploadResults from './upload-results';
import {
    ActionForm,
    Field,
    formatDate,
    formatDateTime,
    Panel,
    PanelSection,
} from './ui';
import { Input } from '@/components/ui/input';

type FileRow = {
    id: number;
    original_name: string;
    purpose: string;
    bast_number?: string | null;
    size_bytes: number;
    supersedes_id: number | null;
    created_at: string;
    retain_until: string | null;
    uploaded_by_name: string;
    uploaded_by: number;
    upload_reason: string | null;
    sha256: string | null;
    can_download?: boolean;
    mime: string;
    attachment_policy_version: number | null;
    ope_category?: string | null;
};
export default function WorkFiles({
    work,
    me,
    refresh,
    options,
}: {
    work: Work;
    me: Me;
    refresh: () => void;
    options: Options;
}) {
    const [load, setLoad] = useState<
        { key: string; rows: FileRow[] } | { key: string; error: string }
    >();
    const [retry, setRetry] = useState(0);
    const [uploads, setUploads] = useState<UploadEntry[]>([]);
    const [pending, setPending] = useState<{ id: string; file: File }[]>([]);
    const [adding, setAdding] = useState(false);
    const { url } = usePage();
    const selected = new URL(url, 'http://localhost').searchParams.get('file');
    const [filter, setFilter] = useState('');
    function selectFile(id: number) {
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('file', String(id));
        router.replace({
            url: next.pathname + next.search,
            preserveState: true,
            preserveScroll: true,
        });
    }
    const uploadVersion = useRef(work.version);
    const [uploadBusy, setUploadBusy] = useState(false);
    const uploadLock = useRef(false);
    const uploadForm = useRef<HTMLFormElement | null>(null);
    const path = `core/${work.kind}/${work.id}/files`;
    const loadKey = `${path}:${work.version}:${retry}`;
    const current = load?.key === loadKey ? load : undefined;
    const rows = current && 'rows' in current ? current.rows : [];
    useEffect(() => {
        let live = true;
        api<FileRow[]>(path)
            .then((r) => {
                if (live) {
                    setLoad({ key: loadKey, rows: r.data });
                }
            })
            .catch((e) => {
                if (live)
                    setLoad({
                        key: loadKey,
                        error:
                            e instanceof Error
                                ? e.message
                                : 'Dokumen gagal dimuat.',
                    });
            });
        return () => {
            live = false;
        };
    }, [path, loadKey]);
    const client = me.roles.includes('client');
    const requiredCategories =
        options.ope_types.find((type) => type.key === work.ope_type_key)
            ?.required_categories ?? [];
    const canUploadBast = me.permissions.includes('ope_bast.upload');
    const closed = work.kind === 'project' && work.status === 'closed';
    const canUpload =
        work.can_operate !== false &&
        (closed
            ? work.can_upload_followup
            : work.work_status !== 'cancelled' &&
              (client
                  ? ['draft', 'revision_required'].includes(
                        work.approval_status,
                    )
                  : work.approval_status === 'approved' ||
                    (work.kind === 'project' &&
                        String(work.created_by) === me.id)));
    const purposeOptions = closed
        ? [
              {
                  value: 'closeout_followup',
                  label: 'Bukti tindak lanjut penutupan',
              },
          ]
        : [
              {
                  value: 'submission',
                  label: 'Lampiran pengajuan',
              },
              ...(!client
                  ? [
                        {
                            value: 'operation',
                            label: 'Pelaksanaan pekerjaan',
                        },
                        ...(work.kind === 'ope' && canUploadBast
                            ? [
                                  {
                                      value: 'ope_bast',
                                      label: 'BAST OPE',
                                  },
                              ]
                            : work.kind === 'project'
                              ? [
                                    {
                                        value: 'project_bast',
                                        label: 'BAST Project bertanda tangan',
                                    },
                                ]
                              : []),
                    ]
                  : []),
          ];
    async function uploadEntries(entries: UploadEntry[], targetId?: string) {
        if (uploadLock.current) return false;
        uploadLock.current = true;
        setUploadBusy(true);
        try {
            const result = await uploadAttachments(
                path,
                Math.max(work.version, uploadVersion.current),
                entries,
                api<{ version: number }>,
                async () =>
                    (
                        await api<{ version: number }>(
                            `core/${work.kind}/${work.id}`,
                        )
                    ).data.version,
                (entry) => {
                    setUploads((current) =>
                        current.map((item) =>
                            item.id === entry.id ? entry : item,
                        ),
                    );
                },
                targetId,
            );
            uploadVersion.current = result.version;
            refresh();
            setRetry((n) => n + 1);
            if (uploadForm.current) reportValidation(uploadForm.current, {});
            if (result.ok) {
                uploadForm.current?.reset();
                setPending([]);
            }
            return result.ok;
        } finally {
            uploadLock.current = false;
            setUploadBusy(false);
        }
    }
    return (
        <Panel title="Dokumen dan riwayat lampiran">
            <PanelSection
                title="Akses dan kebijakan dokumen"
                description={
                    work.kind === 'ope'
                        ? 'Berkas privat. BAST OPE dapat dilihat dan diunggah Engineering yang berwenang.'
                        : 'Berkas privat dan berversi. Keputusan BAST Project tersedia pada bagian Penyelesaian.'
                }
            >
                <div className="rounded-lg border-l-4 border-primary bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                    Batas jenis, ukuran, jumlah, agregat, dan retensi mengikuti
                    konfigurasi Admin. Setiap unggahan atau penggantian tercatat
                    pada histori dokumen.
                </div>
                {current && 'error' in current && (
                    <div className="flex flex-wrap items-center gap-3">
                        <ErrorNotice>{current.error}</ErrorNotice>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setRetry((n) => n + 1)}
                        >
                            Coba lagi
                        </Button>
                    </div>
                )}
            </PanelSection>
            <PanelSection title="Daftar dokumen">
                {!current ? (
                    <LoadingNotice>Memuat dokumen…</LoadingNotice>
                ) : 'error' in current ? null : rows.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Belum ada dokumen.
                    </p>
                ) : (
                    <>
                        <label className="grid max-w-sm gap-1 text-sm">
                            Cari dokumen
                            <Input
                                type="search"
                                value={filter}
                                onChange={(e) => setFilter(e.target.value)}
                                placeholder="Nama berkas"
                            />
                        </label>
                        <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                            <div
                                className="min-w-0 overflow-auto rounded-md border"
                                tabIndex={0}
                                aria-label="Daftar versi dokumen"
                            >
                                <table className="w-full min-w-[440px] text-sm">
                                    <thead>
                                        <tr>
                                            <th scope="col">Nama / Kategori</th>
                                            <th scope="col">Versi</th>
                                            <th scope="col">Waktu unggah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {rows
                                            .filter((file) =>
                                                file.original_name
                                                    .toLowerCase()
                                                    .includes(
                                                        filter.toLowerCase(),
                                                    ),
                                            )
                                            .map((file) => (
                                                <tr
                                                    key={file.id}
                                                    className={
                                                        String(file.id) ===
                                                        selected
                                                            ? 'bg-muted'
                                                            : ''
                                                    }
                                                >
                                                    <td className="max-w-64">
                                                        <Button
                                                            variant="link"
                                                            className="h-auto p-0 text-left break-all whitespace-normal"
                                                            aria-expanded={
                                                                String(
                                                                    file.id,
                                                                ) === selected
                                                            }
                                                            onClick={() =>
                                                                selectFile(
                                                                    file.id,
                                                                )
                                                            }
                                                        >
                                                            {file.original_name}
                                                        </Button>
                                                        <p className="text-xs text-muted-foreground">
                                                            {purposeLabel(
                                                                file.purpose,
                                                            )}
                                                            {file.ope_category
                                                                ? ' · ' +
                                                                  file.ope_category
                                                                : ''}
                                                        </p>
                                                    </td>
                                                    <td>
                                                        <Badge
                                                            variant={
                                                                rows.some(
                                                                    (row) =>
                                                                        Number(
                                                                            row.supersedes_id,
                                                                        ) ===
                                                                        Number(
                                                                            file.id,
                                                                        ),
                                                                )
                                                                    ? 'outline'
                                                                    : 'secondary'
                                                            }
                                                        >
                                                            {rows.some(
                                                                (row) =>
                                                                    Number(
                                                                        row.supersedes_id,
                                                                    ) ===
                                                                    Number(
                                                                        file.id,
                                                                    ),
                                                            )
                                                                ? 'Digantikan'
                                                                : 'Terkini'}
                                                        </Badge>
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
                            {rows
                                .filter((file) => String(file.id) === selected)
                                .map((file) => (
                                    <DocumentDetail
                                        key={file.id}
                                        file={file}
                                        rows={rows}
                                        path={path}
                                    />
                                ))}
                            {!rows.some(
                                (file) => String(file.id) === selected,
                            ) && (
                                <p className="text-sm text-muted-foreground">
                                    Pilih dokumen untuk melihat pratinjau, versi
                                    dan histori.
                                </p>
                            )}
                        </div>
                    </>
                )}
            </PanelSection>
            {canUpload && (
                <Button
                    variant="outline"
                    onClick={() => setAdding((open) => !open)}
                >
                    {adding ? 'Tutup tambah dokumen' : 'Tambah dokumen'}
                </Button>
            )}
            {canUpload && adding && (
                <PanelSection
                    title="Tambah dokumen"
                    description="Tuliskan alasan unggahan agar perubahan dokumen dapat ditelusuri. Berkas yang diperbarui tetap tersimpan sebagai versi sebelumnya."
                >
                    <fieldset
                        disabled={
                            uploadBusy ||
                            uploads.some((entry) => entry.status === 'failed')
                        }
                        className="min-w-0"
                    >
                        <ActionForm
                            label="Unggah dokumen"
                            submit={async (v, form) => {
                                const files = pending;
                                if (!files.length)
                                    throw new Error(
                                        'Pilih setidaknya satu berkas.',
                                    );
                                if (
                                    uploadLock.current ||
                                    uploads.some(
                                        (entry) => entry.status === 'failed',
                                    )
                                ) {
                                    throw new Error(
                                        'Selesaikan hasil unggahan sebelumnya melalui Coba ulang atau Abaikan berkas yang ditolak.',
                                    );
                                }
                                uploadForm.current = form;
                                const entries: UploadEntry[] = files.map(
                                    (item, index) => ({
                                        id: item.id,
                                        file: item.file,
                                        status: 'queued',
                                        fields: {
                                            purpose:
                                                v[`file.${index}.purpose`] ||
                                                v.purpose,
                                            reason: v.reason,
                                            supersedes_id:
                                                v[
                                                    `file.${index}.supersedes_id`
                                                ] ||
                                                v.supersedes_id ||
                                                '',
                                            ope_category:
                                                (v[`file.${index}.purpose`] ||
                                                    v.purpose) === 'submission'
                                                    ? v[
                                                          `file.${index}.ope_category`
                                                      ] ||
                                                      v.ope_category ||
                                                      ''
                                                    : '',
                                        },
                                    }),
                                );
                                setUploads(entries);
                                const succeeded = await uploadEntries(entries);
                                return succeeded
                                    ? `${entries.length} berkas berhasil diunggah.`
                                    : '';
                            }}
                        >
                            <div className="grid gap-4 lg:grid-cols-2">
                                <Field
                                    name="purpose"
                                    label="Kategori dokumen"
                                    value={
                                        closed
                                            ? 'closeout_followup'
                                            : 'submission'
                                    }
                                    options={purposeOptions}
                                />
                                <Field
                                    name="supersedes_id"
                                    label="Dokumen yang digantikan (opsional)"
                                    required={false}
                                    options={rows.map((f) => ({
                                        value: String(f.id),
                                        label: `${f.original_name} · ${formatDateTime(f.created_at)}`,
                                    }))}
                                />
                                {work.kind === 'ope' &&
                                    requiredCategories.length > 0 && (
                                        <Field
                                            name="ope_category"
                                            label="Kategori lampiran pengajuan"
                                            required={false}
                                            options={requiredCategories.map(
                                                (category) => ({
                                                    value: category,
                                                    label: category,
                                                }),
                                            )}
                                        />
                                    )}
                                <label className="grid gap-1.5 text-sm font-medium lg:col-span-2">
                                    Pilih berkas
                                    <Input
                                        name="files"
                                        type="file"
                                        multiple
                                        onChange={(e) =>
                                            setPending(
                                                Array.from(
                                                    e.target.files ?? [],
                                                ).map((file) => ({
                                                    id: crypto.randomUUID(),
                                                    file,
                                                })),
                                            )
                                        }
                                        accept="application/pdf,image/png,image/jpeg"
                                        className="h-auto min-h-11 py-2"
                                    />
                                    <span className="text-xs font-normal text-muted-foreground">
                                        PDF, PNG, atau JPEG sesuai batas yang
                                        ditetapkan Admin.
                                    </span>
                                </label>
                                {pending.length > 0 && (
                                    <div
                                        className="min-w-0 overflow-x-auto lg:col-span-2"
                                        tabIndex={0}
                                        aria-label="Antrean pengisian dokumen"
                                    >
                                        <table className="w-full min-w-[580px] text-sm">
                                            <thead>
                                                <tr>
                                                    {[
                                                        'Berkas',
                                                        'Kategori dokumen',
                                                        'Dokumen digantikan',
                                                        ...(requiredCategories.length
                                                            ? ['Kategori OPE']
                                                            : []),
                                                        'Aksi',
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
                                                {pending.map((item, index) => (
                                                    <tr key={item.id}>
                                                        <td className="max-w-44 break-all">
                                                            {item.file.name}
                                                            <p className="text-xs">
                                                                {(
                                                                    item.file
                                                                        .size /
                                                                    1024
                                                                ).toFixed(
                                                                    0,
                                                                )}{' '}
                                                                KB
                                                            </p>
                                                        </td>
                                                        <td className="min-w-36">
                                                            <Field
                                                                name={`file.${index}.purpose`}
                                                                label={`Kategori dokumen ${item.file.name}`}
                                                                required={false}
                                                                options={
                                                                    purposeOptions
                                                                }
                                                                hideLabel
                                                            />
                                                            <p className="text-xs text-muted-foreground">
                                                                Kosong mengikuti
                                                                header
                                                            </p>
                                                        </td>
                                                        <td className="min-w-36">
                                                            <Field
                                                                name={`file.${index}.supersedes_id`}
                                                                label={`Dokumen digantikan ${item.file.name}`}
                                                                required={false}
                                                                options={rows.map(
                                                                    (f) => ({
                                                                        value: String(
                                                                            f.id,
                                                                        ),
                                                                        label: f.original_name,
                                                                    }),
                                                                )}
                                                                hideLabel
                                                            />
                                                        </td>
                                                        {!!requiredCategories.length && (
                                                            <td>
                                                                <Field
                                                                    name={`file.${index}.ope_category`}
                                                                    label={`Kategori OPE ${item.file.name}`}
                                                                    required={
                                                                        false
                                                                    }
                                                                    options={requiredCategories.map(
                                                                        (
                                                                            category,
                                                                        ) => ({
                                                                            value: category,
                                                                            label: category,
                                                                        }),
                                                                    )}
                                                                    hideLabel
                                                                />
                                                            </td>
                                                        )}
                                                        <td>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                aria-label={`Hapus ${item.file.name}`}
                                                                onClick={() =>
                                                                    setPending(
                                                                        (
                                                                            current,
                                                                        ) =>
                                                                            current.filter(
                                                                                (
                                                                                    row,
                                                                                ) =>
                                                                                    row.id !==
                                                                                    item.id,
                                                                            ),
                                                                    )
                                                                }
                                                            >
                                                                Hapus
                                                            </Button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                                <div className="lg:col-span-2">
                                    <Field
                                        name="reason"
                                        label="Alasan atau tujuan unggahan"
                                        multiline
                                    />
                                </div>
                            </div>
                        </ActionForm>
                    </fieldset>
                </PanelSection>
            )}
            {uploads.length > 0 && (
                <PanelSection title="Hasil unggahan terakhir">
                    <UploadResults
                        entries={uploads}
                        busy={uploadBusy}
                        retry={(id) =>
                            void uploadEntries(uploads, id).catch(
                                () => undefined,
                            )
                        }
                        discard={(id) => {
                            const remaining = uploads.filter(
                                (entry) =>
                                    entry.status !== 'failed' ||
                                    entry.uncertain ||
                                    (id !== undefined && entry.id !== id),
                            );
                            setUploads(remaining);
                            if (
                                !remaining.some(
                                    (entry) => entry.status === 'failed',
                                )
                            ) {
                                uploadForm.current?.reset();
                                setPending([]);
                            }
                        }}
                    />
                </PanelSection>
            )}
        </Panel>
    );
}

function purposeLabel(purpose: string) {
    return purpose === 'ope_bast'
        ? 'BAST OPE'
        : purpose === 'project_bast'
          ? 'BAST Project'
          : purpose === 'closeout_followup'
            ? 'Bukti tindak lanjut penutupan'
            : purpose === 'operation'
              ? 'Pelaksanaan pekerjaan'
              : 'Lampiran pengajuan';
}

function DocumentDetail({
    file,
    rows,
    path,
}: {
    file: FileRow;
    rows: FileRow[];
    path: string;
}) {
    const [preview, setPreview] = useState(false);
    const [url, setUrl] = useState('');
    const [error, setError] = useState('');
    const previous = rows.find(
        (row) => Number(row.id) === Number(file.supersedes_id),
    );
    const replaced = rows.find(
        (row) => Number(row.supersedes_id) === Number(file.id),
    );
    useEffect(() => {
        if (!preview || file.can_download === false) return;
        let live = true;
        let objectUrl = '';
        workDocumentPreview(`${path}/${file.id}`)
            .then((result) => {
                objectUrl = result;
                if (live) setUrl(result);
                else URL.revokeObjectURL(result);
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
            if (objectUrl) URL.revokeObjectURL(objectUrl);
        };
    }, [preview, file.id, file.can_download, path]);
    return (
        <section className="min-w-0 space-y-3" aria-label="Detail dokumen">
            <h3 className="font-semibold break-all">{file.original_name}</h3>
            <div className="flex flex-wrap gap-2">
                {file.can_download !== false && (
                    <>
                        <Button asChild variant="outline">
                            <a href={`/api/v1/${path}/${file.id}`}>Unduh</a>
                        </Button>
                        {[
                            'application/pdf',
                            'image/png',
                            'image/jpeg',
                        ].includes(file.mime) && (
                            <Button
                                variant="outline"
                                onClick={() => {
                                    setPreview(!preview);
                                    setUrl('');
                                    setError('');
                                }}
                            >
                                {preview ? 'Tutup pratinjau' : 'Pratinjau'}
                            </Button>
                        )}
                    </>
                )}
            </div>
            {preview &&
                (error ? (
                    <ErrorNotice>{error}</ErrorNotice>
                ) : url ? (
                    file.mime === 'application/pdf' ? (
                        <iframe
                            className="h-[55vh] w-full rounded border"
                            src={url}
                            title={`Pratinjau ${file.original_name}`}
                        />
                    ) : (
                        <img
                            src={url}
                            className="max-h-[55vh] max-w-full rounded border object-contain"
                            alt={`Pratinjau ${file.original_name}`}
                        />
                    )
                ) : (
                    <LoadingNotice>Memuat pratinjau…</LoadingNotice>
                ))}
            <dl className="grid gap-3 text-sm">
                <div>
                    <dt className="text-muted-foreground">Kategori</dt>
                    <dd>
                        {purposeLabel(file.purpose)}
                        {file.ope_category ? ' · ' + file.ope_category : ''}
                        {file.bast_number ? ' · ' + file.bast_number : ''}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Diunggah oleh</dt>
                    <dd>
                        {file.uploaded_by_name ??
                            `Pengguna #${file.uploaded_by}`}{' '}
                        · {formatDateTime(file.created_at)}
                    </dd>
                </div>
                {file.upload_reason && (
                    <div>
                        <dt className="text-muted-foreground">
                            Alasan / catatan
                        </dt>
                        <dd className="break-words whitespace-pre-wrap">
                            {file.upload_reason}
                        </dd>
                    </div>
                )}
                {file.supersedes_id && (
                    <div>
                        <dt className="text-muted-foreground">Menggantikan</dt>
                        <dd className="break-all">
                            {previous?.original_name ??
                                `Dokumen #${file.supersedes_id}`}
                        </dd>
                    </div>
                )}
                {replaced && (
                    <div>
                        <dt className="text-muted-foreground">
                            Digantikan oleh
                        </dt>
                        <dd className="break-all">{replaced.original_name}</dd>
                    </div>
                )}
                {file.retain_until && (
                    <div>
                        <dt className="text-muted-foreground">
                            Retensi minimum
                        </dt>
                        <dd>{formatDate(file.retain_until)}</dd>
                    </div>
                )}
            </dl>
            <details>
                <summary className="cursor-pointer font-medium">
                    Rincian integritas berkas
                </summary>
                <p className="text-sm">
                    {file.mime} · {(file.size_bytes / 1024).toFixed(0)} KB ·
                    Kebijakan v{file.attachment_policy_version ?? '—'}
                </p>
                <p className="text-xs break-all">
                    SHA-256 {file.sha256 ?? '—'}
                </p>
            </details>
        </section>
    );
}
