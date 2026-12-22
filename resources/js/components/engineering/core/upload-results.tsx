import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { UploadEntry } from './ope-upload';

export default function UploadResults({
    entries,
    busy,
    retry,
    discard,
}: {
    entries: UploadEntry[];
    busy: boolean;
    retry: (id?: string) => void;
    discard: (id?: string) => void;
}) {
    const failed = entries.some((entry) => entry.status === 'failed');
    const rejected = entries.some(
        (entry) => entry.status === 'failed' && !entry.uncertain,
    );
    if (!entries.length) return null;
    return (
        <div className="space-y-3">
            <p className="text-sm text-muted-foreground" role="status">
                {entries.filter((entry) => entry.status === 'succeeded').length}{' '}
                dari {entries.length} berkas berhasil.
                {busy && ' Unggahan sedang berjalan.'}
            </p>
            <div
                className="overflow-x-auto rounded-md border"
                tabIndex={0}
                aria-label="Hasil unggahan"
            >
                <table className="w-full min-w-[490px] text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Berkas</th>
                            <th scope="col">Status</th>
                            <th scope="col">Hasil / Aksi</th>
                        </tr>
                    </thead>
                    <tbody aria-live="polite">
                        {entries.map((entry) => (
                            <tr key={entry.id}>
                                <td className="max-w-56 break-all">
                                    {entry.file.name}
                                </td>
                                <td>
                                    <Badge
                                        variant={
                                            entry.status === 'failed'
                                                ? 'destructive'
                                                : entry.status === 'succeeded'
                                                  ? 'secondary'
                                                  : 'outline'
                                        }
                                    >
                                        {entry.status === 'queued'
                                            ? 'Menunggu'
                                            : entry.status === 'uploading'
                                              ? 'Mengunggah'
                                              : entry.status === 'succeeded'
                                                ? 'Berhasil'
                                                : entry.uncertain
                                                  ? 'Belum terkonfirmasi'
                                                  : 'Ditolak'}
                                    </Badge>
                                </td>
                                <td>
                                    {entry.error && (
                                        <p className="break-words text-destructive">
                                            {entry.error}
                                        </p>
                                    )}
                                    {entry.status === 'failed' && (
                                        <div className="flex flex-wrap gap-1">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                disabled={busy}
                                                aria-label={`Coba ulang ${entry.file.name}`}
                                                onClick={() => retry(entry.id)}
                                            >
                                                Coba ulang
                                            </Button>
                                            {!entry.uncertain && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    disabled={busy}
                                                    aria-label={`Abaikan ${entry.file.name}`}
                                                    onClick={() =>
                                                        discard(entry.id)
                                                    }
                                                >
                                                    Abaikan
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {failed && (
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy}
                        onClick={() => retry()}
                    >
                        Coba ulang berkas gagal
                    </Button>
                    {rejected && (
                        <Button
                            type="button"
                            variant="ghost"
                            disabled={busy}
                            onClick={() => discard()}
                        >
                            Abaikan berkas yang ditolak
                        </Button>
                    )}
                </div>
            )}
            {entries.some((entry) => entry.uncertain) && (
                <p className="text-xs text-muted-foreground">
                    Coba ulang untuk memastikan hasil dengan identitas unggahan
                    yang sama. Pertahankan halaman ini sampai hasil
                    terkonfirmasi.
                </p>
            )}
        </div>
    );
}
