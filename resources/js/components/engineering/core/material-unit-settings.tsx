import { useState } from 'react';
import { api } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { StructuredList } from './structured-list';
import type { MaterialUnit, MaterialUnitCatalog } from './types';
import { ActionForm, Field, Panel } from './ui';

export default function MaterialUnitSettings({
    catalog,
    onSaved,
}: {
    catalog: MaterialUnitCatalog;
    onSaved: () => void;
}) {
    const [editing, setEditing] = useState<MaterialUnit | null>();
    const [deleting, setDeleting] = useState<MaterialUnit>();
    const [basis, setBasis] = useState(catalog);
    const begin = (unit: MaterialUnit | null, deletion = false) => {
        setBasis(catalog);
        setEditing(deletion ? undefined : unit);
        setDeleting(deletion && unit ? unit : undefined);
    };
    const [query, setQuery] = useState('');
    const rows = catalog.value.filter(
        (unit) =>
            unit.code === editing?.code ||
            unit.code === deleting?.code ||
            [unit.code, unit.name, unit.group].some((part) =>
                part?.toLowerCase().includes(query.trim().toLowerCase()),
            ),
    );
    async function save(value: MaterialUnit[], reason: string) {
        await api('core/settings/material_units', 'PUT', {
            value,
            reason,
            version: basis.version,
        });
        setEditing(undefined);
        setDeleting(undefined);
        onSaved();
    }

    const editForm = (editing: MaterialUnit | null) => (
        <ActionForm
            key={editing?.code ?? 'new'}
            label={editing ? 'Simpan perubahan satuan' : 'Simpan satuan baru'}
            submit={async (v) => {
                const unit: MaterialUnit = {
                    code: editing?.code ?? v.code.trim().toUpperCase(),
                    name: v.name,
                    group: v.group || null,
                    order: Number(v.order),
                    active: v.active === 'true',
                };
                await save(
                    editing
                        ? basis.value.map((row) =>
                              row.code === editing.code ? unit : row,
                          )
                        : [...basis.value, unit],
                    v.reason,
                );
            }}
        >
            <div className="grid gap-3 sm:grid-cols-2">
                {editing ? (
                    <p className="text-sm">Kode: {editing.code}</p>
                ) : (
                    <Field name="code" label="Kode satuan" />
                )}
                <Field name="name" label="Nama satuan" value={editing?.name} />
                <Field
                    name="group"
                    label="Kelompok (opsional)"
                    required={false}
                    value={editing?.group}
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
                    options={[
                        { value: 'true', label: 'Aktif' },
                        { value: 'false', label: 'Nonaktif' },
                    ]}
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
    const deleteForm = (deleting: MaterialUnit) => (
        <ActionForm
            key={deleting.code}
            label="Konfirmasi hapus satuan"
            submit={(v) =>
                save(
                    basis.value.filter((row) => row.code !== deleting.code),
                    v.reason,
                )
            }
        >
            <p className="text-sm">
                Hapus {deleting.name} ({deleting.code})? Satuan yang pernah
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
        <Panel title="Master Satuan">
            <p className="text-sm text-muted-foreground">
                Digunakan pada RAB dan pengadaan · Versi master{' '}
                {catalog.version}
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
                    Cari satuan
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
                    Tambah satuan
                </Button>
            </div>
            <StructuredList
                caption="Master satuan material"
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
                        key: 'group',
                        label: 'Kelompok',
                        render: (row) => row.group ?? '—',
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
                                    aria-label={'Ubah satuan ' + row.code}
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
                                    aria-label={'Hapus satuan ' + row.code}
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
                        ? 'Pencarian tidak menemukan satuan.'
                        : 'Belum ada satuan material.'}
                </p>
            )}
            {editing === null && editForm(null)}
        </Panel>
    );
}
