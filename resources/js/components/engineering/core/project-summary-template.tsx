import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import type { Result } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import { ActionForm, Field, formatDateTime, Panel, PanelSection } from './ui';
import { useWorkspaceQuery, queryPage } from './workspace-query';

type Template = {
    version: number;
    title: string;
    footer: string;
    fields: string[];
    reason: string;
};

type Templates = {
    current: Template;
    initial: Template;
    fields: Record<string, string>;
    history: (Template & { actor: string; published_at: string })[];
};

const path = 'core/project-summary/templates';

function EditTemplate({
    data,
    saved,
    cancel,
}: {
    data: Templates;
    saved: (version: number) => void;
    cancel: () => void;
}) {
    const { current, fields } = data;
    const [selected, setSelected] = useState(current.fields);

    return (
        <ActionForm
            label="Terbitkan versi template"
            submit={async (values) => {
                const { data: published } = await api<{ version: number }>(
                    path,
                    'POST',
                    {
                        ...values,
                        version: current.version,
                        fields: selected,
                    },
                );
                saved(published.version);
            }}
        >
            <Field label="Judul PDF" name="title" value={current.title} />
            <Field
                label="Catatan kaki"
                name="footer"
                value={current.footer}
                required={false}
            />
            <fieldset className="space-y-2">
                <legend className="font-medium">Field yang dicetak</legend>
                <p className="text-sm text-muted-foreground">
                    Nama dan referensi Project selalu dicetak. Pilih sedikitnya
                    satu field tambahan.
                </p>
                <div
                    className="overflow-x-auto rounded-md border"
                    tabIndex={0}
                    aria-label="Urutan field template"
                >
                    <table className="w-full min-w-[420px] text-sm">
                        <thead>
                            <tr>
                                <th scope="col">Cetak</th>
                                <th scope="col">Field</th>
                                <th scope="col">Urutan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {[
                                ...selected,
                                ...Object.keys(fields).filter(
                                    (key) => !selected.includes(key),
                                ),
                            ].map((key) => {
                                const index = selected.indexOf(key);
                                function move(delta: number) {
                                    setSelected((current) => {
                                        const next = [...current];
                                        const from = next.indexOf(key);
                                        const to = from + delta;
                                        if (
                                            from < 0 ||
                                            to < 0 ||
                                            to >= next.length
                                        )
                                            return current;
                                        [next[from], next[to]] = [
                                            next[to],
                                            next[from],
                                        ];
                                        return next;
                                    });
                                }
                                return (
                                    <tr key={key}>
                                        <td>
                                            <input
                                                type="checkbox"
                                                className="size-4 accent-primary"
                                                aria-label={fields[key] ?? key}
                                                checked={index >= 0}
                                                onChange={(e) => {
                                                    const checked =
                                                        e.target.checked;
                                                    setSelected((prev) =>
                                                        checked
                                                            ? [...prev, key]
                                                            : prev.filter(
                                                                  (field) =>
                                                                      field !==
                                                                      key,
                                                              ),
                                                    );
                                                }}
                                            />
                                        </td>
                                        <td>{fields[key] ?? key}</td>
                                        <td>{index >= 0 ? index + 1 : '—'}</td>
                                        <td>
                                            <div className="flex flex-wrap gap-1">
                                                {index >= 0 && (
                                                    <>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            disabled={
                                                                index === 0
                                                            }
                                                            aria-label={`Naikkan ${fields[key] ?? key}`}
                                                            onClick={() =>
                                                                move(-1)
                                                            }
                                                        >
                                                            Naik
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            disabled={
                                                                index ===
                                                                selected.length -
                                                                    1
                                                            }
                                                            aria-label={`Turunkan ${fields[key] ?? key}`}
                                                            onClick={() =>
                                                                move(1)
                                                            }
                                                        >
                                                            Turun
                                                        </Button>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </fieldset>
            <Field label="Alasan penerbitan versi" name="reason" multiline />
            <Button type="button" variant="outline" onClick={cancel}>
                Batal
            </Button>
        </ActionForm>
    );
}

export default function ProjectSummaryTemplateSettings() {
    const [result, setResult] = useState<Result<Templates>>();
    const [refresh, setRefresh] = useState(0);
    const { params, change } = useWorkspaceQuery();
    const page = queryPage(params, 'template_page');
    const selection = params.get('template_version');
    const [editing, setEditing] = useState(false);
    const [basis, setBasis] = useState<Templates>();
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    useEffect(() => {
        let live = true;
        setLoading(true);
        setError('');
        api<Templates>(`${path}?page=${page}`)
            .then((value) => {
                if (live) setResult(value);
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
    }, [refresh, page]);

    return (
        <Panel title="Template PDF Ringkasan Project">
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={() => setRefresh((n) => n + 1)}
            >
                Muat ulang template
            </Button>
            {notice && (
                <p role="status" className="status-pill status-good">
                    {notice}
                </p>
            )}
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
            {loading && <LoadingNotice>Memuat versi template…</LoadingNotice>}
            {result && !error && (
                <>
                    <PanelSection
                        title={`Template aktif v${result.data.current.version}`}
                    >
                        <p className="mb-3 text-sm text-muted-foreground">
                            Versi baru langsung dipakai untuk PDF berikutnya.
                        </p>
                        <p className="font-medium">
                            {result.data.current.title}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {result.data.current.fields
                                .map((key) => result.data.fields[key] ?? key)
                                .join(' · ')}
                        </p>
                        {result.data.current.footer && (
                            <p className="text-sm">
                                {result.data.current.footer}
                            </p>
                        )}
                        {!editing && (
                            <Button
                                variant="outline"
                                onClick={() => {
                                    setBasis(result.data);
                                    setEditing(true);
                                }}
                            >
                                Ubah template
                            </Button>
                        )}
                        {editing && basis && (
                            <EditTemplate
                                key={basis.current.version}
                                data={basis}
                                cancel={() => setEditing(false)}
                                saved={(version) => {
                                    setNotice(
                                        `Template v${version} diterbitkan.`,
                                    );
                                    setEditing(false);
                                    change({
                                        template_page: 1,
                                        template_version: version,
                                    });
                                    setRefresh((n) => n + 1);
                                }}
                            />
                        )}
                    </PanelSection>
                    <PanelSection title="Riwayat template">
                        {!loading && (
                            <TemplateHistory
                                versions={[
                                    ...result.data.history,
                                    ...(page === (result.meta?.last_page ?? 1)
                                        ? [
                                              {
                                                  ...result.data.initial,
                                                  actor: 'Template awal',
                                                  published_at: '',
                                              },
                                          ]
                                        : []),
                                ]}
                                fields={result.data.fields}
                                selection={selection}
                                select={(version) =>
                                    change({ template_version: version })
                                }
                            />
                        )}
                        {(result.meta?.last_page ?? 1) > 1 && (
                            <nav
                                className="mt-3 flex flex-wrap items-center gap-2"
                                aria-label="Halaman riwayat template"
                            >
                                <Button
                                    variant="outline"
                                    disabled={loading || page === 1}
                                    onClick={() =>
                                        change({
                                            template_page: page - 1,
                                            template_version: null,
                                        })
                                    }
                                >
                                    Sebelumnya
                                </Button>
                                <span className="text-sm">
                                    Halaman {page} dari {result.meta?.last_page}
                                </span>
                                <Button
                                    variant="outline"
                                    disabled={
                                        loading ||
                                        page >= (result.meta?.last_page ?? 1)
                                    }
                                    onClick={() =>
                                        change({
                                            template_page: page + 1,
                                            template_version: null,
                                        })
                                    }
                                >
                                    Berikutnya
                                </Button>
                            </nav>
                        )}
                    </PanelSection>
                </>
            )}
        </Panel>
    );
}

function TemplateHistory({
    versions,
    fields,
    selection,
    select,
}: {
    versions: Templates['history'];
    fields: Record<string, string>;
    selection: string | null;
    select: (version: number) => void;
}) {
    const chosen = versions.find(
        (version) => String(version.version) === selection,
    );
    return (
        <div className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <div className="min-w-0 overflow-x-auto rounded-md border">
                <table className="w-full min-w-[360px] text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Versi / Judul</th>
                            <th scope="col">Penerbit</th>
                            <th scope="col">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        {versions.map((version) => (
                            <tr
                                key={version.version}
                                className={
                                    String(version.version) === selection
                                        ? 'bg-muted'
                                        : ''
                                }
                            >
                                <td>
                                    <Button
                                        variant="link"
                                        className="h-auto p-0 text-left whitespace-normal"
                                        aria-expanded={
                                            String(version.version) ===
                                            selection
                                        }
                                        onClick={() => select(version.version)}
                                    >
                                        v{version.version} · {version.title}
                                    </Button>
                                </td>
                                <td>{version.actor}</td>
                                <td>
                                    {version.published_at
                                        ? formatDateTime(version.published_at)
                                        : '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {chosen ? (
                <section
                    aria-label="Detail versi template"
                    className="min-w-0 space-y-2 text-sm"
                >
                    <h3 className="font-semibold">
                        v{chosen.version} · {chosen.title}
                    </h3>
                    <p className="break-words">{chosen.reason}</p>
                    <ol className="list-decimal space-y-1 pl-5">
                        {chosen.fields.map((key) => (
                            <li key={key}>{fields[key] ?? key}</li>
                        ))}
                    </ol>
                    {chosen.footer && <p>Catatan kaki · {chosen.footer}</p>}
                </section>
            ) : (
                <p className="text-sm text-muted-foreground">
                    Pilih versi untuk melihat urutan field, catatan kaki dan
                    alasan.
                </p>
            )}
        </div>
    );
}
