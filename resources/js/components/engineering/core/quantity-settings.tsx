import { api } from '@/api/engineering';
import type { CurrencyDisplay } from '@/api/engineering';
import { formatQuantity } from './currency-format';
import { ActionForm, Field, Panel } from './ui';

export default function QuantitySettings({
    setting,
    onSaved,
}: {
    setting?: { version: number; value: unknown };
    onSaved: () => void;
}) {
    const format = (setting?.value ?? {}) as CurrencyDisplay;
    return (
        <Panel title="Format kuantitas">
            <p className="text-sm text-muted-foreground">
                Contoh tampilan: {formatQuantity('1234.5678', format)} · Berlaku
                untuk RAB, SPP, PO dan penerimaan. Presisi transaksi tetap 4
                desimal.
            </p>
            <ActionForm
                key={setting?.version ?? 0}
                label="Simpan format kuantitas"
                submit={async (v) => {
                    await api('core/settings/quantity_format', 'PUT', {
                        version: setting?.version ?? 0,
                        reason: v.reason,
                        value: {
                            decimal_places:
                                v.decimal_places === 'auto'
                                    ? null
                                    : Number(v.decimal_places),
                            decimal_separator: v.decimal_separator,
                            group_separator: v.group_separator,
                        },
                    });
                    onSaved();
                }}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <Field
                        name="decimal_places"
                        label="Jumlah angka desimal"
                        value={format.decimal_places ?? 'auto'}
                        options={[
                            {
                                value: 'auto',
                                label: 'Otomatis (tanpa nol tambahan)',
                            },
                            ...Array.from({ length: 5 }, (_, index) => ({
                                value: String(index),
                                label: String(index),
                            })),
                        ]}
                    />
                    <Field
                        name="decimal_separator"
                        label="Pemisah desimal"
                        value={format.decimal_separator ?? 'comma'}
                        options={[
                            { value: 'comma', label: 'Koma (,)' },
                            { value: 'dot', label: 'Titik (.)' },
                        ]}
                    />
                    <Field
                        name="group_separator"
                        label="Pemisah ribuan"
                        value={format.group_separator ?? 'dot'}
                        options={[
                            { value: 'dot', label: 'Titik (.)' },
                            { value: 'comma', label: 'Koma (,)' },
                            { value: 'space', label: 'Spasi' },
                            { value: 'none', label: 'Tanpa pemisah' },
                        ]}
                    />
                    <Field name="reason" label="Alasan perubahan" />
                </div>
            </ActionForm>
        </Panel>
    );
}
