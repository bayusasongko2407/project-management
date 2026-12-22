import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';

export function replaceWorkspaceQuery(
    url: string,
    values: Record<string, string | number | null>,
    preserveHash = true,
) {
    const next = new URL(url, 'http://localhost');
    for (const [key, value] of Object.entries(values)) {
        if (value === null || value === '') next.searchParams.delete(key);
        else next.searchParams.set(key, String(value));
    }
    router.replace({
        url: next.pathname + next.search + (preserveHash ? next.hash : ''),
        preserveState: true,
        preserveScroll: true,
    });
}

export function useWorkspaceQuery() {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;
    const change = useCallback(
        (values: Record<string, string | number | null>) =>
            replaceWorkspaceQuery(url, values),
        [url],
    );
    return { params, change };
}

export function queryPage(params: URLSearchParams, key = 'page') {
    const page = Number(params.get(key));
    return Number.isSafeInteger(page) && page > 0 ? page : 1;
}
