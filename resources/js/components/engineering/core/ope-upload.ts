import { EngineeringApiError } from '@/api/engineering';

export type UploadEntry = {
    id: string;
    file: File;
    fields: Record<string, string>;
    status: 'queued' | 'uploading' | 'succeeded' | 'failed';
    error?: string;
    request?: { key: string; version: number };
    uncertain?: boolean;
};
type Upload = (
    path: string,
    method: string,
    body: FormData,
    key: string,
) => Promise<{ data: { version: number } }>;

/** Retry an ambiguous result with its original key AND payload. A replay can return an older version. */
export async function uploadAttachments(
    path: string,
    initialVersion: number,
    entries: UploadEntry[],
    upload: Upload,
    readVersion: () => Promise<number>,
    changed: (entry: UploadEntry) => void,
    targetId?: string,
) {
    let version = initialVersion;
    const synchronize = async () => {
        try {
            version = Math.max(version, await readVersion());
        } catch {
            /* The next request retains its version fence. */
        }
    };
    const result: UploadEntry[] = [];
    await synchronize();
    for (const entry of entries) {
        if (
            entry.status === 'succeeded' ||
            (targetId && entry.id !== targetId)
        ) {
            result.push(entry);
            continue;
        }
        let next: UploadEntry = {
            ...entry,
            status: 'uploading',
            error: undefined,
        };
        const attempt = async () => {
            next.request ??= { key: crypto.randomUUID(), version };
            changed(next);
            const body = new FormData();
            body.set('file', next.file);
            body.set('version', String(next.request.version));
            for (const [key, value] of Object.entries(next.fields))
                if (value !== '') body.set(key, value);
            const response = await upload(path, 'POST', body, next.request.key);
            version = Math.max(version, response.data.version);
            next = { ...next, status: 'succeeded', uncertain: false };
        };
        try {
            try {
                await attempt();
            } catch (cause) {
                // The exact version guard response proves the operation did not commit.
                // Other conflicts (including key fingerprint mismatch) remain ambiguous.
                if (
                    !(
                        cause instanceof EngineeringApiError &&
                        cause.status === 409 &&
                        cause.message ===
                            'Versi data berubah. Muat ulang sebelum menyimpan.'
                    )
                )
                    throw cause;
                await synchronize();
                next = {
                    ...next,
                    request: { key: next.request!.key, version },
                    uncertain: false,
                };
                await attempt();
            }
        } catch (cause) {
            const rejected =
                cause instanceof EngineeringApiError &&
                cause.status === 422 &&
                !next.uncertain;
            next = {
                ...next,
                status: 'failed',
                error:
                    cause instanceof Error ? cause.message : 'Gagal diunggah.',
                uncertain: !rejected,
                request: rejected ? undefined : next.request,
            };
            // Later files remain independent, using the parent's latest visible version.
            await synchronize();
        }
        changed(next);
        result.push(next);
    }
    return {
        entries: result,
        version,
        ok: result.every((entry) => entry.status === 'succeeded'),
    };
}
