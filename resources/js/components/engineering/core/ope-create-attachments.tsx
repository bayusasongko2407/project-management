import { Eye, FileText, RotateCw, Trash2, ZoomIn, ZoomOut } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export type PendingAttachment = { id: string; file: File; category: string };

export default function OpeCreateAttachments({
    files,
    setFiles,
    reason,
    setReason,
    categories,
}: {
    files: PendingAttachment[];
    setFiles: (files: PendingAttachment[]) => void;
    reason: string;
    setReason: (reason: string) => void;
    categories: string[];
}) {
    const [preview, setPreview] = useState<File | null>(null);
    const [url, setUrl] = useState('');
    const [previewError, setPreviewError] = useState('');
    const [scale, setScale] = useState(1);
    const [rotation, setRotation] = useState(0);
    const [selectionError, setSelectionError] = useState('');
    const inputId = useId();
    useEffect(() => {
        if (!preview) return;
        let cancelled = false;
        let objectUrl = '';
        const mime = /\.pdf$/i.test(preview.name)
            ? 'application/pdf'
            : /\.png$/i.test(preview.name)
              ? 'image/png'
              : 'image/jpeg';
        setUrl('');
        setPreviewError('');
        setScale(1);
        setRotation(0);
        void (async () => {
            try {
                if (
                    mime === 'application/pdf' &&
                    !(await preview.slice(0, 1024).text()).includes('%PDF-')
                ) {
                    if (!cancelled)
                        setPreviewError(
                            'Isi berkas tidak dikenali sebagai PDF. Pilih berkas PDF yang valid.',
                        );
                    return;
                }
                if (cancelled) return;
                objectUrl = URL.createObjectURL(
                    new Blob([preview], { type: mime }),
                );
                setUrl(objectUrl);
            } catch {
                if (!cancelled)
                    setPreviewError(
                        'Berkas tidak dapat dibaca untuk pratinjau.',
                    );
            }
        })();
        return () => {
            cancelled = true;
            if (objectUrl) URL.revokeObjectURL(objectUrl);
        };
    }, [preview]);
    const isPdf = preview && /\.pdf$/i.test(preview.name);

    return (
        <div className="space-y-5">
            <div className="space-y-1">
                <p className="text-sm text-muted-foreground">
                    Pilih PDF, PNG, atau JPEG. Berkas disimpan setelah draf
                    dibuat dan diperiksa sesuai kebijakan Admin.
                </p>
            </div>
            {categories.length > 0 && (
                <p className="rounded-md border bg-muted/30 p-3 text-sm">
                    Kategori yang wajib tersedia sebelum pengajuan:{' '}
                    <strong>{categories.join(', ')}</strong>.
                </p>
            )}
            <div className="space-y-2">
                <label htmlFor={inputId} className="text-sm font-medium">
                    Pilih berkas
                </label>
                <Input
                    id={inputId}
                    type="file"
                    multiple
                    accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg"
                    className="h-auto min-h-11 py-2"
                    onChange={(event) => {
                        const picked = Array.from(event.target.files ?? []);
                        const invalid = picked.filter(
                            (file) => !/\.(pdf|png|jpe?g)$/i.test(file.name),
                        );
                        const valid = picked.filter((file) =>
                            /\.(pdf|png|jpe?g)$/i.test(file.name),
                        );
                        setSelectionError(
                            invalid.length
                                ? `Format tidak didukung: ${invalid.map((file) => file.name).join(', ')}.`
                                : '',
                        );
                        setFiles([
                            ...files,
                            ...valid.map((file) => ({
                                id: crypto.randomUUID(),
                                file,
                                category: '',
                            })),
                        ]);
                        event.currentTarget.value = '';
                    }}
                />
                <p className="text-xs text-muted-foreground">
                    Batas ukuran, jumlah dan jenis yang diizinkan mengikuti
                    kebijakan Admin. Pratinjau tidak menjamin berkas lolos
                    pemeriksaan unggah. Jika kebijakan belum dikonfigurasi, draf
                    tetap tersimpan tetapi unggahan belum dapat dilakukan.
                </p>
                {selectionError && (
                    <p role="alert" className="text-sm text-destructive">
                        {selectionError}
                    </p>
                )}
            </div>
            {files.length === 0 ? (
                <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                    Belum ada berkas dipilih. Lampiran bersifat opsional kecuali
                    diwajibkan untuk jenis OPE.
                </p>
            ) : (
                <>
                    <div
                        className="overflow-x-auto rounded-md border"
                        tabIndex={0}
                        aria-label="Antrean lampiran OPE"
                    >
                        <table className="w-full min-w-[490px] text-sm">
                            <thead>
                                <tr>
                                    <th scope="col">Nama berkas</th>
                                    <th scope="col">Ukuran</th>
                                    {categories.length > 0 && (
                                        <th scope="col">Kategori</th>
                                    )}
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {files.map((item) => (
                                    <tr key={item.id}>
                                        <td className="max-w-64 break-all">
                                            <FileText
                                                aria-hidden="true"
                                                className="mr-1 inline size-4"
                                            />
                                            {item.file.name}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {(item.file.size / 1024).toFixed(0)}{' '}
                                            KB
                                        </td>
                                        {categories.length > 0 && (
                                            <td>
                                                <select
                                                    aria-label={`Kategori lampiran untuk ${item.file.name}`}
                                                    className="h-9 w-full min-w-28 rounded-md border border-input bg-background px-2"
                                                    value={item.category}
                                                    onChange={(e) =>
                                                        setFiles(
                                                            files.map((entry) =>
                                                                entry.id ===
                                                                item.id
                                                                    ? {
                                                                          ...entry,
                                                                          category:
                                                                              e
                                                                                  .target
                                                                                  .value,
                                                                      }
                                                                    : entry,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        Tidak ada kategori
                                                    </option>
                                                    {categories.map(
                                                        (category) => (
                                                            <option
                                                                key={category}
                                                                value={category}
                                                            >
                                                                {category}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </td>
                                        )}
                                        <td>
                                            <div className="flex flex-wrap gap-1">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    aria-label={`Pratinjau ${item.file.name}`}
                                                    onClick={() =>
                                                        setPreview(item.file)
                                                    }
                                                >
                                                    <Eye aria-hidden="true" />
                                                    Pratinjau
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    aria-label={`Hapus ${item.file.name}`}
                                                    onClick={() =>
                                                        setFiles(
                                                            files.filter(
                                                                (entry) =>
                                                                    entry.id !==
                                                                    item.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 aria-hidden="true" />
                                                    Hapus
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <label className="grid gap-2 text-sm font-medium">
                        Alasan atau tujuan unggahan *
                        <textarea
                            id="ope-attachment-reason"
                            value={reason}
                            maxLength={2000}
                            rows={2}
                            onChange={(event) => setReason(event.target.value)}
                            className="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            placeholder="Contoh: Dokumen pendukung permintaan"
                        />
                    </label>
                </>
            )}
            <Dialog
                open={preview !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPreview(null);
                        setUrl('');
                    }
                }}
            >
                <DialogContent className="flex max-h-[95dvh] w-[calc(100%-2rem)] flex-col sm:max-w-5xl">
                    <DialogHeader>
                        <DialogTitle className="pr-10 break-all">
                            {preview?.name}
                        </DialogTitle>
                        <DialogDescription>
                            Pratinjau berkas lokal sebelum diunggah.
                        </DialogDescription>
                    </DialogHeader>
                    {previewError && (
                        <p role="alert" className="text-sm text-destructive">
                            {previewError}
                        </p>
                    )}
                    {preview &&
                        url &&
                        (isPdf ? (
                            <div className="space-y-2">
                                <iframe
                                    src={url}
                                    title={`Pratinjau PDF ${preview.name}`}
                                    className="h-[65dvh] w-full rounded-md border bg-white"
                                />
                                <p className="text-sm text-muted-foreground">
                                    Jika PDF tidak tampil,{' '}
                                    <a
                                        href={url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-primary underline"
                                    >
                                        buka pratinjau di tab baru
                                    </a>
                                    .
                                </p>
                            </div>
                        ) : (
                            <>
                                <div className="flex h-[60dvh] items-start justify-center overflow-auto rounded-md border bg-muted/30 p-4">
                                    <img
                                        src={url}
                                        alt={`Pratinjau ${preview.name}`}
                                        className="max-h-full max-w-full object-contain"
                                        style={{
                                            transform: `scale(${scale}) rotate(${rotation}deg)`,
                                        }}
                                    />
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setScale(
                                                Math.max(0.5, scale - 0.25),
                                            )
                                        }
                                        disabled={scale <= 0.5}
                                    >
                                        <ZoomOut aria-hidden="true" /> Perkecil
                                    </Button>
                                    <span className="text-sm tabular-nums">
                                        {Math.round(scale * 100)}%
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setScale(Math.min(3, scale + 0.25))
                                        }
                                        disabled={scale >= 3}
                                    >
                                        <ZoomIn aria-hidden="true" /> Perbesar
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setRotation(rotation + 90)
                                        }
                                    >
                                        <RotateCw aria-hidden="true" /> Putar
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            setScale(1);
                                            setRotation(0);
                                        }}
                                    >
                                        Reset
                                    </Button>
                                </div>
                            </>
                        ))}
                </DialogContent>
            </Dialog>
        </div>
    );
}
