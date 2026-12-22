import { useState } from 'react';
import { api } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney } from './currency-format';
import { StructuredList } from './structured-list';
import type { Currency, CurrencyCatalog } from './types';
import { ActionForm, Field, Panel } from './ui';

export default function CurrencySettings({
    catalog,
    onSaved,
}: {
    catalog: CurrencyCatalog;
    onSaved: () => void;
}) {
    const [editing, setEditing] = useState<Currency | null>();
    const [deleting, setDeleting] = useState<Currency>();
    const [basis, setBasis] = useState(catalog);
    const begin = (currency: Currency | null, deletion = false) => {
        setBasis(catalog);
        setEditing(deletion ? undefined : currency);
        setDeleting(deletion && currency ? currency : undefined);
    };
    const [query, setQuery] = useState('');
    const rows = catalog.value.filter(
        (currency) =>
            currency.code === editing?.code ||
            currency.code === deleting?.code ||
            [currency.code, currency.name, currency.symbol].some((part) =>
                part?.toLowerCase().includes(query.trim().toLowerCase()),
            ),
    );
    async function save(value: Currency[], reason: string) {
        await api('core/settings/currencies', 'PUT', {
            value,
            reason,
            version: basis.version,
        });
        setEditing(undefined);
        setDeleting(undefined);
        onSaved();
    }

    const editForm = (editing: Currency | null) => (
        <ActionForm
            key={editing?.code ?? 'new'}
            label={
                editing ? 'Simpan perubahan mata uang' : 'Simpan mata uang baru'
            }
            submit={async (v) => {
                const currency: Currency = {
                    code: editing?.code ?? v.code.trim().toUpperCase(),
                    name: v.name,
                    symbol: v.symbol,
                    order: Number(v.order),
                    active: v.active === 'true',
                    decimal_places:
                        v.decimal_places === 'auto'
                            ? null
                            : Number(v.decimal_places),
                    decimal_separator:
                        v.decimal_separator === 'dot' ? 'dot' : 'comma',
                    group_separator:
                        v.group_separator === 'comma'
                            ? 'comma'
                            : v.group_separator === 'space'
                              ? 'space'
                              : v.group_separator === 'none'
                                ? 'none'
                                : 'dot',
                };
                await save(
                    editing
                        ? basis.value.map((row) =>
                              row.code === editing.code ? currency : row,
                          )
                        : [...basis.value, currency],
                    v.reason,
                );
            }}
        >
            <div className="grid gap-3 sm:grid-cols-2">
                {editing ? (
                    <p className="text-sm">Kode: {editing.code}</p>
                ) : (
                    <Field name="code" label="Kode mata uang (3 huruf)" />
                )}
                <Field
                    name="name"
                    label="Nama mata uang"
                    value={editing?.name}
                />
                <Field name="symbol" label="Simbol" value={editing?.symbol} />
                <Field
                    name="decimal_places"
                    label="Jumlah angka desimal"
                    value={editing?.decimal_places ?? 'auto'}
                    options={[
                        { value: 'auto', label: 'Otomatis' },
                        ...Array.from({ length: 7 }, (_, index) => ({
                            value: String(index),
                            label: String(index),
                        })),
                    ]}
                />
                <Field
                    name="decimal_separator"
                    label="Pemisah desimal"
                    value={editing?.decimal_separator ?? 'comma'}
                    options={[
                        { value: 'comma', label: 'Koma (,)' },
                        { value: 'dot', label: 'Titik (.)' },
                    ]}
                />
                <Field
                    name="group_separator"
                    label="Pemisah ribuan"
                    value={editing?.group_separator ?? 'dot'}
                    options={[
                        { value: 'dot', label: 'Titik (.)' },
                        { value: 'comma', label: 'Koma (,)' },
                        { value: 'space', label: 'Spasi' },
                        { value: 'none', label: 'Tanpa pemisah' },
                    ]}
                />
                <Field
                    name="order"
                    label="Urutan"
                    type="number"
                    min="0"
                    max="9999"
                    value={editing?.order ?? 100}
                />
                <Field
                    name="active"
                    label="Status"
                    value={editing?.active === false ? 'false' : 'true'}
                    options={
                        editing?.code === 'IDR'
                            ? [
                                  {
                                      value: 'true',
                                      label: 'Aktif (mata uang dasar)',
                                  },
                              ]
                            : [
                                  { value: 'true', label: 'Aktif' },
                                  { value: 'false', label: 'Nonaktif' },
                              ]
                    }
                />
                <Field name="reason" label="Alasan perubahan" />
            </div>
            <Button
                type="button"
                variant="ghost"
                onClick={() => setEditing(undefined)}
            >
                Batal
            </Button>
        </ActionForm>
    );
    const deleteForm = (deleting: Currency) => (
        <ActionForm
            key={deleting.code}
            label="Konfirmasi hapus mata uang"
            submit={(v) =>
                save(
                    basis.value.filter((row) => row.code !== deleting.code),
                    v.reason,
                )
            }
        >
            <p className="text-sm">
                Hapus {deleting.name} ({deleting.code})? Mata uang yang pernah
                dipakai hanya bisa dinonaktifkan.
            </p>
            <Field name="reason" label="Alasan penghapusan" />
            <Button
                type="button"
                variant="ghost"
                onClick={() => setDeleting(undefined)}
            >
                Batal
            </Button>
        </ActionForm>
    );
    return (
        <Panel title="Mata Uang">
            <p className="text-sm text-muted-foreground">
                Mata uang dasar IDR · Versi master {catalog.version}
            </p>
            {basis.version !== catalog.version &&
                (editing !== undefined || deleting) && (
                    <p className="text-sm text-destructive">
                        Basis editor v{basis.version} berubah. Batalkan lalu
                        buka data terbaru.
                    </p>
                )}

            <div className="flex flex-wrap items-end justify-between gap-3">
                <label className="grid min-w-0 gap-1.5 text-sm font-medium">
                    Cari mata uang
                    <Input
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                        }}
                    />
                </label>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => {
                        begin(null);
                    }}
                >
                    Tambah mata uang
                </Button>
            </div>
            <StructuredList
                caption="Master mata uang"
                rows={rows}
                rowKey={(row) => row.code}
                rowDetail={(row) =>
                    editing?.code === row.code
                        ? editForm(editing)
                        : deleting?.code === row.code
                          ? deleteForm(deleting)
                          : null
                }
                columns={[
                    { key: 'code', label: 'Kode', render: (row) => row.code },
                    { key: 'name', label: 'Nama', render: (row) => row.name },
                    {
                        key: 'symbol',
                        label: 'Simbol',
                        render: (row) => row.symbol,
                    },
                    {
                        key: 'format',
                        label: 'Contoh format',
                        render: (row) =>
                            formatMoney(
                                '1234567.89',
                                row.code,
                                { [row.code]: row.symbol },
                                '—',
                                row,
                            ),
                    },
                    {
                        key: 'order',
                        label: 'Urutan',
                        render: (row) => row.order,
                    },
                    {
                        key: 'active',
                        label: 'Status',
                        render: (row) => (row.active ? 'Aktif' : 'Nonaktif'),
                    },
                    {
                        key: 'actions',
                        label: 'Tindakan',
                        render: (row) => (
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    aria-label={'Ubah mata uang ' + row.code}
                                    onClick={() => {
                                        begin(row);
                                    }}
                                >
                                    Ubah
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={row.code === 'IDR'}
                                    aria-label={'Hapus mata uang ' + row.code}
                                    onClick={() => {
                                        begin(row, true);
                                    }}
                                >
                                    Hapus
                                </Button>
                            </div>
                        ),
                    },
                ]}
            />
            {!rows.length && (
                <p className="text-sm text-muted-foreground">
                    {query.trim()
                        ? 'Pencarian tidak menemukan mata uang.'
                        : 'Belum ada mata uang.'}
                </p>
            )}
            {editing === null && editForm(null)}
        </Panel>
    );
}
