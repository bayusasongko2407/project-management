import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Meta } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import {
    EmptyNotice,
    ErrorNotice,
    LoadingNotice,
} from '@/components/ui/feedback';
import { ActionForm, formatDateTime, Panel, noticeEventName } from './ui';
import { Badge } from '@/components/ui/badge';
import type { Kind, Work } from './types';
import { useWorkspaceQuery, queryPage } from './workspace-query';

type Notice = {
    id: number;
    kind: Kind;
    subject_id: number | null;
    related_type?: string | null;
    event: string;
    created_at: string;
    read_at: string | null;
    can_open: boolean;
};
export default function Notices() {
    const [rows, setRows] = useState<Notice[]>([]);
    const [error, setError] = useState('');
    const [busy, setLoading] = useState(true);
    const [rev, setRev] = useState(0);
    const { params, change } = useWorkspaceQuery();
    const page = queryPage(params);
    const requested = params.get('status') ?? 'all';
    const status = ['read', 'unread'].includes(requested) ? requested : 'all';
    const selected = params.get('notice');
    const key = `${page}:${status}:${rev}`;
    const [loadedKey, setLoadedKey] = useState('');
    const loading = busy || loadedKey !== key;
    const [meta, setMeta] = useState<Meta>();
    useEffect(() => {
        let live = true;
        setLoading(true);
        setError('');
        api<Notice[]>(`core/notices?page=${page}&status=${status}`)
            .then((r) => {
                if (live) {
                    setRows(r.data);
                    setMeta(r.meta);
                    if (r.meta && page > r.meta.last_page) {
                        const next = new URL(window.location.href);
                        next.searchParams.set('page', String(r.meta.last_page));
                        next.searchParams.delete('notice');
                        router.replace({
                            url: next.pathname + next.search,
                            preserveState: true,
                            preserveScroll: true,
                        });
                    }
                }
            })
            .catch((e) => {
                if (live) setError(e.message);
            })
            .finally(() => {
                if (live) {
                    setLoading(false);
                    setLoadedKey(key);
                }
            });
        return () => {
            live = false;
        };
    }, [rev, page, status, key]);
    return (
        <Panel title="Notifikasi pekerjaan">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <label className="flex flex-wrap items-center gap-2 text-sm">
                    Status baca
                    <select
                        className="min-h-11 rounded-md border border-input bg-background px-3"
                        value={status}
                        onChange={(e) => {
                            change({
                                status: e.target.value,
                                page: 1,
                                notice: null,
                            });
                        }}
                    >
                        <option value="all">Semua</option>
                        <option value="unread">Belum dibaca</option>
                        <option value="read">Sudah dibaca</option>
                    </select>
                </label>
                {meta && (
                    <span
                        className="text-sm text-muted-foreground"
                        aria-live="polite"
                    >
                        {meta.unread_count ?? 0} belum dibaca
                    </span>
                )}
            </div>
            {error && !loading && (
                <div className="space-y-2">
                    <ErrorNotice>{error}</ErrorNotice>
                    <Button
                        variant="outline"
                        onClick={() => setRev((n) => n + 1)}
                    >
                        Coba lagi
                    </Button>
                </div>
            )}
            {loading && <LoadingNotice>Memuat notifikasi…</LoadingNotice>}
            {!loading && !error && !rows.length && (
                <EmptyNotice>
                    Belum ada notifikasi yang dapat diakses.
                </EmptyNotice>
            )}
            {!loading && !error && rows.length > 0 && (
                <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <div
                        className="min-w-0 overflow-x-auto rounded-md border"
                        tabIndex={0}
                        aria-label="Daftar notifikasi"
                    >
                        <table className="w-full min-w-[420px] text-sm">
                            <thead>
                                <tr>
                                    <th scope="col">Notifikasi</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((n) => (
                                    <tr
                                        key={n.id}
                                        className={
                                            String(n.id) === selected
                                                ? 'bg-muted'
                                                : !n.read_at
                                                  ? 'bg-muted/20'
                                                  : ''
                                        }
                                    >
                                        <td>
                                            <Button
                                                variant="link"
                                                className="h-auto p-0 text-left whitespace-normal"
                                                aria-expanded={
                                                    String(n.id) === selected
                                                }
                                                onClick={() =>
                                                    change({ notice: n.id })
                                                }
                                            >
                                                {n.kind.toUpperCase()} ·{' '}
                                                {n.can_open
                                                    ? noticeEventName(
                                                          n.event,
                                                          n.related_type,
                                                      )
                                                    : 'Penugasan Anda berakhir'}
                                            </Button>
                                        </td>
                                        <td>
                                            <Badge
                                                variant={
                                                    n.read_at
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {n.read_at
                                                    ? 'Sudah dibaca'
                                                    : 'Belum dibaca'}
                                            </Badge>
                                        </td>
                                        <td>{formatDateTime(n.created_at)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {rows
                        .filter((n) => String(n.id) === selected)
                        .map((n) => (
                            <NoticeDetail
                                key={n.id}
                                notice={n}
                                saved={() => setRev((v) => v + 1)}
                            />
                        ))}
                    {!rows.some((n) => String(n.id) === selected) && (
                        <EmptyNotice>
                            Pilih notifikasi untuk melihat detail dan membuka
                            pekerjaan.
                        </EmptyNotice>
                    )}
                </div>
            )}
            {meta && meta.last_page > 1 && (
                <nav
                    aria-label="Halaman notifikasi"
                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                >
                    <Button
                        variant="outline"
                        disabled={loading || page <= 1}
                        onClick={() => change({ page: page - 1, notice: null })}
                    >
                        Sebelumnya
                    </Button>
                    <span className="text-sm">
                        Halaman {page} dari {meta.last_page}
                    </span>
                    <Button
                        variant="outline"
                        disabled={loading || page >= meta.last_page}
                        onClick={() => change({ page: page + 1, notice: null })}
                    >
                        Berikutnya
                    </Button>
                </nav>
            )}
        </Panel>
    );
}

function NoticeDetail({
    notice: n,
    saved,
}: {
    notice: Notice;
    saved: () => void;
}) {
    const [work, setWork] = useState<Work>();
    const [error, setError] = useState('');
    const [retry, setRetry] = useState(0);
    useEffect(() => {
        if (!n.can_open || !n.subject_id) return;
        let live = true;
        api<Work>(`core/${n.kind}/${n.subject_id}`)
            .then(({ data }) => {
                if (live) {
                    setWork(data);
                    setError('');
                }
            })
            .catch((e: Error) => {
                if (live) setError(e.message);
            });
        return () => {
            live = false;
        };
    }, [n.can_open, n.kind, n.subject_id, retry]);
    const href = `/work/${n.kind}/${n.subject_id}${n.related_type === 'official_budget' ? '?tab=budget' : n.related_type === 'external_spp' || n.related_type === 'rab_item' ? '?tab=materials' : n.related_type === 'project_bast' || n.related_type === 'closeout' ? '?tab=documents&section=completion&completion=' + (n.related_type === 'project_bast' ? 'bast' : 'closeout') : ''}`;
    return (
        <section className="min-w-0 space-y-3" aria-label="Detail notifikasi">
            <h3 className="font-semibold">
                {n.can_open
                    ? noticeEventName(n.event, n.related_type)
                    : 'Penugasan Anda berakhir'}
            </h3>
            <p className="text-sm text-muted-foreground">
                {formatDateTime(n.created_at)}
            </p>
            {n.can_open && n.subject_id ? (
                error ? (
                    <div className="space-y-2">
                        <ErrorNotice>{error}</ErrorNotice>
                        <Button
                            variant="outline"
                            onClick={() => {
                                setError('');
                                setRetry((v) => v + 1);
                            }}
                        >
                            Coba lagi detail
                        </Button>
                    </div>
                ) : work ? (
                    <>
                        <p className="font-medium break-words">
                            {work.title ?? work.name}
                        </p>
                        <p className="text-sm">
                            {work.number ?? work.code ?? work.temporary_number}
                        </p>
                        <Button asChild>
                            <Link href={href}>Buka pekerjaan</Link>
                        </Button>
                    </>
                ) : (
                    <LoadingNotice>Memuat pekerjaan terkait…</LoadingNotice>
                )
            ) : (
                <p className="text-sm text-muted-foreground">
                    Akses pekerjaan terkait mengikuti penugasan aktif Anda.
                </p>
            )}
            {!n.read_at ? (
                <ActionForm
                    label="Tandai dibaca"
                    submit={async () => {
                        await api(`core/notices/${n.id}/read`, 'POST', {});
                        saved();
                    }}
                >
                    {null}
                </ActionForm>
            ) : (
                <p className="text-sm">Dibaca {formatDateTime(n.read_at)}</p>
            )}
        </section>
    );
}
