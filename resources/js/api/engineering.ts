import {
    currentForm,
    reportValidation,
} from '@/components/engineering/workspace/form';
export type CurrencyDisplay = {
    decimal_places?: number | null;
    decimal_separator?: 'comma' | 'dot';
    group_separator?: 'comma' | 'dot' | 'space' | 'none';
};

export type Meta = {
    current_page: number;
    last_page: number;
    per_page?: number;
    total?: number;
    unread_count?: number;
};
export type Result<T> = { data: T; meta?: Meta };
export type Me = {
    business_monitor?: boolean;
    application_version?: string;
    currency_symbols?: Record<string, string>;
    currency_formats?: Record<string, CurrencyDisplay>;
    quantity_format?: CurrencyDisplay;
    id: string;
    name: string;
    email: string;
    department: string | null;
    roles: string[];
    permissions: string[];
};
export type UserRow = {
    id: string;
    name: string;
    email: string;
    department: string;
    department_id: string | null;
    active: boolean;
    email_verified: boolean;
    version: number;
    roles: string[];
};
export type EngineeringDocument = {
    id: string;
    name: string;
    mime: string;
    size_bytes: number;
    created_at: string;
};
export class EngineeringApiError extends Error {
    constructor(
        message: string,
        public readonly status: number,
    ) {
        super(message);
    }
}

export function engineeringRequestKey() {
    return typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) =>
              b.toString(16).padStart(2, '0'),
          ).join('');
}

async function engineeringResponse(
    path: string,
    method = 'GET',
    body?: object,
    key?: string,
): Promise<Response> {
    const form = method === 'GET' ? null : currentForm();
    const headers: Record<string, string> = { Accept: 'application/json' };
    if (method !== 'GET') {
        const csrf = await fetch('/sanctum/csrf-cookie', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (!csrf.ok)
            throw new Error('Sesi tidak tersedia. Silakan login kembali.');
        const cookie = document.cookie
            .split('; ')
            .find((c) => c.startsWith('XSRF-TOKEN='));
        if (!cookie) throw new Error('Token CSRF tidak tersedia.');
        headers['X-XSRF-TOKEN'] = decodeURIComponent(
            cookie.slice('XSRF-TOKEN='.length),
        );
        if (!(body instanceof FormData))
            headers['Content-Type'] = 'application/json';
        headers['Idempotency-Key'] = key ?? engineeringRequestKey();
    }
    const res = await fetch(`/api/v1/${path}`, {
        method,
        headers,
        credentials: 'same-origin',
        body: body instanceof FormData ? body : JSON.stringify(body),
        cache: 'no-store',
    });
    if (!res.ok) {
        const payload = await res.json().catch(() => null);
        if (payload?.errors) reportValidation(form, payload.errors);
        const validation = payload?.errors
            ? Object.values(payload.errors).flat().join(' ')
            : '';
        throw new EngineeringApiError(
            validation ||
                payload?.message ||
                `Permintaan gagal (${res.status}).`,
            res.status,
        );
    }
    return res;
}

export async function api<T>(
    path: string,
    method = 'GET',
    body?: object,
    key?: string,
): Promise<Result<T>> {
    const res = await engineeringResponse(path, method, body, key);
    const payload = await res.json().catch(() => null);
    if (!payload || !('data' in payload))
        throw new Error('Respons API tidak sesuai kontrak.');
    return payload as Result<T>;
}

export async function projectSummaryPreview(path: string) {
    const response = await engineeringResponse(path);
    const basis = response.headers.get('X-Project-Summary-Basis');
    if (!basis || response.headers.get('Content-Type') !== 'application/pdf')
        throw new Error('Respons pratinjau PDF tidak sesuai kontrak.');
    return { basis, url: URL.createObjectURL(await response.blob()) };
}

export async function workDocumentPreview(path: string) {
    const response = await engineeringResponse(path);
    const mime = response.headers.get('Content-Type')?.split(';')[0];
    if (!mime || !['application/pdf', 'image/png', 'image/jpeg'].includes(mime))
        throw new Error('Format pratinjau tidak didukung.');
    return URL.createObjectURL(await response.blob());
}

export async function downloadFile(
    path: string,
    fallback: string,
    name?: string,
) {
    const response = await engineeringResponse(path);
    const url = URL.createObjectURL(await response.blob());
    const link = document.createElement('a');
    link.href = url;
    const disposition = response.headers.get('Content-Disposition') ?? '';
    const encodedName = disposition.match(/filename\*=utf-8''([^;]+)/i)?.[1];
    const asciiName = disposition.match(/filename="?([^";]+)"?/i)?.[1];
    link.download =
        name ??
        (encodedName ? decodeURIComponent(encodedName) : asciiName) ??
        fallback;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function downloadDocument(file: { id: string; name?: string }) {
    return downloadFile(`files/${file.id}`, `lampiran-${file.id}`, file.name);
}
