import {
    quantityInputValue,
    useCurrencyFormat,
    useQuantityFormat,
} from './currency-format';
import { useRef, useState } from 'react';
import { api, engineeringRequestKey } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import type { Item } from './materials';
import type { MaterialUnit } from './types';
import { ActionForm, day, Field, priorities } from './ui';

type Draft = { key: string; item?: Item };
const fields = [
    'budget_code',
    'description',
    'vendor',
    'specification',
    'quantity',
    'unit',
    'estimate_price',
    'required_date',
    'priority',
] as const;

export default function RabGrid({
    budgetCodes,
    items,
    units,
    path,
    year,
    editable,
    selected,
    select,
    editing,
    saved,
}: {
    budgetCodes: string[];
    items: Item[];
    units: MaterialUnit[];
    path: string;
    year: string;
    editable: boolean;
    selected?: string;
    select: (id: string) => void;
    editing: (dirty: boolean) => void;
    saved: () => void;
}) {
    const money = useCurrencyFormat();
    const qty = useQuantityFormat();
    const [drafts, setDrafts] = useState<Draft[]>([]);

    const pendingRequest = useRef<{ body: string; key: string }>(null);
    const grid = useRef<HTMLDivElement>(null);
    const dirty = drafts.length > 0;
    const choices = units.map((unit) => ({
        value: unit.code,
        label: `${unit.code} · ${unit.name}`,
    }));
    const updateDrafts = (next: Draft[]) => {
        setDrafts(next);
        editing(next.length > 0);
    };
    const start = (item?: Item) => {
        const key = item?.id ?? engineeringRequestKey();
        updateDrafts([...drafts, { key, item }]);
        requestAnimationFrame(() => {
            grid.current
                ?.querySelector<HTMLElement>(
                    `[data-rab-row="${key}"] [data-first-input] select`,
                )
                ?.focus();
        });
    };
    const renderDraft = (draft: Draft, index: number) => {
        const active = draft.item?.active;
        const field = (key: (typeof fields)[number]) => `items.${index}.${key}`;
        const row = index + 1;
        const latest = draft.item
            ? items.find((item) => item.id === draft.item?.id)
            : undefined;
        const stale = latest && latest.version !== draft.item?.version;

        const label = (text: string) => `${text}, baris ${row}`;
        const unitChoices =
            active?.unit && !choices.some((unit) => unit.value === active.unit)
                ? [
                      {
                          value: active.unit,
                          label: `${active.unit} (tersimpan)`,
                      },
                      ...choices,
                  ]
                : choices;
        return (
            <tr
                key={draft.key}
                data-rab-row={draft.key}
                className="border-b bg-muted/30 align-top"
            >
                <td className="p-2" data-first-input="">
                    <Field
                        name={field('budget_code')}
                        label={label('Kode Budget')}
                        hideLabel
                        required={false}
                        value={active?.budget_code}
                        options={Array.from(
                            new Set([
                                ...budgetCodes,
                                ...(active?.budget_code
                                    ? [active.budget_code]
                                    : []),
                            ]),
                        ).map((code) => ({ value: code, label: code }))}
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('vendor')}
                        label={label('Vendor')}
                        hideLabel
                        required={false}
                        value={active?.vendor}
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('description')}
                        label={label('Nama material/jasa')}
                        value={active?.description}
                        hideLabel
                    />
                    <details className="mt-1 text-xs">
                        <summary className="cursor-pointer py-1">
                            Spesifikasi
                        </summary>
                        <div className="space-y-2 py-1">
                            <Field
                                name={field('specification')}
                                label={label('Spesifikasi')}
                                value={active?.specification}
                                multiline
                                required={false}
                            />
                        </div>
                    </details>
                </td>
                <td className="p-2">
                    <Field
                        name={field('quantity')}
                        label={label('Kuantitas')}
                        value={quantityInputValue(active?.quantity)}
                        type="number"
                        min="0.0001"
                        step="0.0001"
                        hideLabel
                        inputClassName="text-right tabular-nums"
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('unit')}
                        label={label('Satuan')}
                        value={active?.unit}
                        options={unitChoices}
                        hideLabel
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('estimate_price')}
                        label={label('Harga estimasi IDR')}
                        value={active?.estimate_price}
                        type="number"
                        min="0"
                        step="0.01"
                        required={false}
                        hideLabel
                        inputClassName="text-right tabular-nums"
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('required_date')}
                        label={label('Tanggal kebutuhan')}
                        value={active?.required_date ?? day()}
                        type="date"
                        hideLabel
                    />
                </td>
                <td className="p-2">
                    <Field
                        name={field('priority')}
                        label={label('Prioritas')}
                        value={active?.priority ?? 'normal'}
                        options={priorities}
                        hideLabel
                    />
                </td>
                <td className="p-2 text-xs text-muted-foreground">
                    Perubahan {row}
                    {stale && (
                        <p className="mt-1 text-foreground">
                            Versi aktif {latest.version}:{' '}
                            {latest.active?.description}
                            {' · '}
                            {qty(latest.active?.quantity)} {latest.active?.unit}
                            {' · '}
                            {money(
                                latest.active?.estimate_price,
                                'IDR',
                                'tanpa estimasi',
                            )}
                        </p>
                    )}
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        aria-label={label('Batalkan perubahan')}
                        onClick={() => {
                            updateDrafts(
                                drafts.filter(
                                    (candidate) => candidate.key !== draft.key,
                                ),
                            );
                        }}
                    >
                        Batal
                    </Button>
                </td>
            </tr>
        );
    };
    return (
        <ActionForm
            label="Simpan perubahan RAB"
            stickyActions
            hideActions={!dirty}
            canSubmit={dirty && editable}
            submit={async (values) => {
                const body = {
                    year: Number(year),
                    items: drafts.map((draft, index) => ({
                        code: draft.item?.code ?? draft.key,
                        ...Object.fromEntries(
                            fields.map((field) => [
                                field,
                                values[`items.${index}.${field}`] || null,
                            ]),
                        ),
                        reason: values.reason,
                        ...(draft.item
                            ? { id: draft.item.id, version: draft.item.version }
                            : {}),
                    })),
                };
                const fingerprint = JSON.stringify(body);
                if (pendingRequest.current?.body !== fingerprint) {
                    pendingRequest.current = {
                        body: fingerprint,
                        key: engineeringRequestKey(),
                    };
                }
                const { data } = await api<{ id: string; status: string }[]>(
                    `${path}/items/batch`,
                    'POST',
                    body,
                    pendingRequest.current.key,
                );
                pendingRequest.current = null;
                updateDrafts([]);
                saved();
                const waiting = data.filter(
                    (row) => row.status === 'awaiting_impact',
                ).length;
                return waiting
                    ? `${data.length} baris diproses. ${waiting} usulan menunggu pemeriksaan dampak.`
                    : `${data.length} baris RAB disimpan.`;
            }}
        >
            <div className="flex flex-wrap items-center gap-3">
                {editable && choices.length > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={drafts.length >= 100}
                        onClick={() => start()}
                    >
                        Tambah baris RAB
                    </Button>
                )}
                {dirty && (
                    <>
                        <p className="text-sm text-muted-foreground">
                            {drafts.length} perubahan belum disimpan
                        </p>
                        <Button type="button" variant="ghost" onClick={saved}>
                            Muat ulang data RAB
                        </Button>
                    </>
                )}
            </div>
            <div
                ref={grid}
                className="max-h-[min(56vh,38rem)] overflow-auto rounded-md border"
                role="region"
                aria-label="Tabel isian RAB"
                tabIndex={0}
            >
                <table className="w-full min-w-[76rem] table-fixed text-left text-sm">
                    <caption className="sr-only">
                        Daftar dan pengisian kebutuhan RAB
                    </caption>
                    <colgroup>
                        <col className="w-[11rem]" />
                        <col className="w-[9rem]" />
                        <col />
                        <col className="w-[6rem]" />
                        <col className="w-[8rem]" />
                        <col className="w-[8rem]" />
                        <col className="w-[9rem]" />
                        <col className="w-[7rem]" />
                        <col className="w-[8rem]" />
                    </colgroup>
                    <thead className="sticky top-0 z-10 border-b bg-muted">
                        <tr>
                            {[
                                'Kode Budget',
                                'Vendor',
                                'Barang/Jasa',
                                'Kuantitas',
                                'Satuan',
                                'Estimasi Harga',
                                'Tanggal Dibutuhkan',
                                'Prioritas',
                                'Aksi',
                            ].map((heading) => (
                                <th
                                    key={heading}
                                    scope="col"
                                    className="p-2 font-medium"
                                >
                                    {heading}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {items.map((item) => {
                            const index = drafts.findIndex(
                                ({ key }) => key === item.id,
                            );
                            if (index >= 0)
                                return renderDraft(drafts[index], index);
                            const active = item.active;
                            const waiting = item.versions.some(
                                ({ status }) => status === 'awaiting_impact',
                            );
                            return (
                                <tr
                                    key={item.id}
                                    className={`border-b align-top ${item.id === selected ? 'bg-muted/40' : ''}`}
                                >
                                    <th
                                        scope="row"
                                        className="p-2 font-medium break-all"
                                    >
                                        {active?.budget_code ?? '—'}
                                    </th>
                                    <td className="wrap-anywhere">
                                        {active?.vendor ?? '—'}
                                    </td>
                                    <td className="p-2 wrap-anywhere">
                                        <Button
                                            type="button"
                                            variant="link"
                                            className="h-auto p-0 text-left whitespace-normal"
                                            onClick={() => select(item.id)}
                                        >
                                            {active?.description ?? item.code}
                                        </Button>
                                        {waiting && (
                                            <p className="text-xs text-muted-foreground">
                                                Menunggu pemeriksaan dampak
                                            </p>
                                        )}
                                    </td>
                                    <td className="p-2 text-right tabular-nums">
                                        {qty(active?.quantity)}
                                    </td>
                                    <td className="p-2 wrap-anywhere">
                                        {active?.unit ?? '—'}
                                    </td>
                                    <td className="p-2 text-right tabular-nums">
                                        {money(
                                            active?.estimate_price,
                                            'IDR',
                                            'Belum diisi',
                                        )}
                                    </td>
                                    <td className="p-2 tabular-nums">
                                        {active?.required_date ?? '—'}
                                    </td>
                                    <td className="p-2">
                                        {priorities.find(
                                            ({ value }) =>
                                                value === active?.priority,
                                        )?.label ?? '—'}
                                    </td>
                                    <td className="p-2">
                                        {editable && !waiting && active && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                type="button"
                                                disabled={drafts.length >= 100}
                                                aria-label={`Ubah ${item.code}`}
                                                onClick={() => start(item)}
                                            >
                                                Ubah
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                        {drafts.map(
                            (draft, index) =>
                                !draft.item && renderDraft(draft, index),
                        )}
                        {!items.length && !dirty && (
                            <tr>
                                <td
                                    colSpan={9}
                                    className="p-3 text-muted-foreground"
                                >
                                    Belum ada kebutuhan material pada tahun ini.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            {dirty && (
                <Field
                    name="reason"
                    label="Alasan perubahan untuk baris yang disimpan"
                />
            )}
        </ActionForm>
    );
}
