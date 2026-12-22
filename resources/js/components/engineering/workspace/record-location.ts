import { router, usePage } from '@inertiajs/react';
export function useRecordLocation(
    key: string,
): [
    string | undefined,
    (
        id?: string | ((current: string | undefined) => string | undefined),
    ) => void,
] {
    const { url } = usePage();
    const current = new URL(url, 'http://localhost');
    const raw = current.searchParams.get(key);
    const selected = raw && /^\d+$/.test(raw) ? raw : undefined;
    return [
        selected,
        (
            value?:
                | string
                | ((current: string | undefined) => string | undefined),
        ) => {
            const id = typeof value === 'function' ? value(selected) : value;
            const next = new URL(url, 'http://localhost');
            if (id) next.searchParams.set(key, id);
            else next.searchParams.delete(key);
            router.get(
                next.pathname + next.search,
                {},
                { preserveState: true, preserveScroll: false },
            );
        },
    ];
}
