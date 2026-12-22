import { Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { api } from '@/api/engineering';
import type { Me } from '@/api/engineering';
import {
    Panel,
    PanelSection,
    priorities,
} from '@/components/engineering/core/ui';
import type { Options } from '@/components/engineering/core/types';
import OpeCreateAttachments from '@/components/engineering/core/ope-create-attachments';
import type { PendingAttachment } from '@/components/engineering/core/ope-create-attachments';
import { uploadAttachments } from '@/components/engineering/core/ope-upload';
import type { UploadEntry } from '@/components/engineering/core/ope-upload';
import UploadResults from './upload-results';
import {
    FormField,
    ValidatedForm,
} from '@/components/engineering/workspace/form';
import { Button } from '@/components/ui/button';
import { ErrorNotice } from '@/components/ui/feedback';
import { Input } from '@/components/ui/input';

const selectStyle =
    'min-h-11 w-full rounded-md border border-input bg-background px-3 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:h-9 sm:min-h-0';
const textAreaStyle =
    'min-h-28 w-full rounded-md border border-input bg-background px-3 py-2 font-normal focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function OpeCreate({
    me,
    options,
}: {
    me: Me;
    options: Options;
}) {
    const [selectedType, setSelectedType] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [files, setFiles] = useState<PendingAttachment[]>([]);
    const [reason, setReason] = useState('');
    const [saved, setSaved] = useState<{ id: string; version: number }>();
    const [uploads, setUploads] = useState<UploadEntry[]>([]);
    const lock = useRef(false);
    const createRequest = useRef<
        { key: string; fingerprint: string } | undefined
    >(undefined);
    const types = options.ope_types.filter((type) => type.active);
    const selected = types.find((type) => type.key === selectedType);
    const canCreate =
        me.roles.includes('client') && me.permissions.includes('ope.create');

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (lock.current) return;
        if (files.length && !reason.trim()) {
            setError('Isi alasan atau tujuan unggahan pada bagian Lampiran.');
            document.getElementById('ope-attachment-reason')?.focus();
            return;
        }
        const values = Object.fromEntries(
            new FormData(event.currentTarget).entries(),
        );
        lock.current = true;
        setBusy(true);
        setError('');
        try {
            const fingerprint = JSON.stringify(values);
            if (createRequest.current?.fingerprint !== fingerprint) {
                createRequest.current = {
                    key: crypto.randomUUID(),
                    fingerprint,
                };
            }
            const result = await api<{ id: string; version: number }>(
                'core/ope',
                'POST',
                values,
                createRequest.current.key,
            );
            const draft = result.data;
            setSaved(draft);
            const entries: UploadEntry[] = files.map((attachment) => ({
                id: attachment.id,
                file: attachment.file,
                status: 'queued',
                fields: {
                    purpose: 'submission',
                    reason: reason.trim(),
                    ope_category: selected?.required_categories.includes(
                        attachment.category,
                    )
                        ? attachment.category
                        : '',
                },
            }));
            setUploads(entries);
            await sendAttachments(draft, entries);
        } catch (cause) {
            setError(
                `${cause instanceof Error ? cause.message : 'Draf tidak dapat disimpan.'} Jika koneksi terputus, periksa daftar OPE sebelum mengubah isian dan menyimpan ulang.`,
            );
            lock.current = false;
            setBusy(false);
        }
    }

    async function sendAttachments(
        draft: { id: string; version: number },
        entries: UploadEntry[],
        targetId?: string,
    ) {
        setBusy(true);
        try {
            const result = await uploadAttachments(
                `core/ope/${draft.id}/files`,
                draft.version,
                entries,
                api<{ version: number }>,
                async () =>
                    (await api<{ version: number }>(`core/ope/${draft.id}`))
                        .data.version,
                (entry) =>
                    setUploads((current) =>
                        current.map((item) =>
                            item.id === entry.id ? entry : item,
                        ),
                    ),
                targetId,
            );
            setSaved({ ...draft, version: result.version });
            if (result.ok) router.get(`/work/ope/${draft.id}`);
        } finally {
            setBusy(false);
            lock.current = false;
        }
    }

    if (!canCreate) {
        return (
            <div className="space-y-4">
                <ErrorNotice>
                    Akun Anda tidak memiliki akses untuk membuat OPE. Hubungi
                    administrator jika akses diperlukan.
                </ErrorNotice>
                {(me.permissions.includes('ope.view_own') ||
                    me.permissions.includes('ope.view_assigned')) && (
                    <Button asChild variant="outline">
                        <Link href="/work/ope">Kembali ke daftar OPE</Link>
                    </Button>
                )}
            </div>
        );
    }

    if (saved)
        return (
            <Panel
                title="Draf OPE tersimpan"
                description="Periksa hasil unggahan lampiran sebelum mengajukan OPE."
            >
                <UploadResults
                    entries={uploads}
                    busy={busy}
                    retry={(id) => {
                        if (lock.current) return;
                        lock.current = true;
                        void sendAttachments(saved, uploads, id).catch(
                            (cause) =>
                                setError(
                                    cause instanceof Error
                                        ? cause.message
                                        : 'Unggahan gagal.',
                                ),
                        );
                    }}
                    discard={(id) =>
                        setUploads((current) =>
                            current.filter(
                                (entry) =>
                                    entry.status !== 'failed' ||
                                    entry.uncertain ||
                                    (id !== undefined && entry.id !== id),
                            ),
                        )
                    }
                />
                {error && <ErrorNotice>{error}</ErrorNotice>}
                <Button asChild={!busy} disabled={busy} variant="outline">
                    {busy ? (
                        'Mengunggah…'
                    ) : (
                        <Link href={`/work/ope/${saved.id}?tab=documents`}>
                            Buka dokumen draf OPE
                        </Link>
                    )}
                </Button>
            </Panel>
        );

    return (
        <div className="space-y-5">
            <Button asChild variant="ghost" size="sm">
                <Link href="/work/ope">
                    <ArrowLeft aria-hidden="true" /> Kembali ke daftar OPE
                </Link>
            </Button>
            <section aria-labelledby="ope-create-heading" className="space-y-2">
                <h2 id="ope-create-heading" className="text-xl font-semibold">
                    Buat permintaan OPE
                </h2>
                <p className="max-w-3xl text-sm leading-relaxed text-muted-foreground">
                    Jelaskan kebutuhan pekerjaan agar Engineering dapat menilai
                    permintaan Anda. Semua isian bertanda * wajib diisi.
                </p>
            </section>
            <div className="space-y-3">
                {options.organization && (
                    <p className="text-sm text-muted-foreground">
                        Organisasi pemohon · {options.organization.plant_name} /{' '}
                        {options.organization.division_name} /{' '}
                        {options.organization.department_name}
                    </p>
                )}
                <Panel title="Informasi permintaan">
                    <ValidatedForm
                        onSubmit={submit}
                        aria-busy={busy}
                        className="space-y-5"
                    >
                        <fieldset disabled={busy} className="min-w-0 space-y-6">
                            <PanelSection
                                title="Pekerjaan yang dibutuhkan"
                                description="Berikan nama dan lokasi yang mudah dikenali oleh tim Engineering."
                            >
                                <div className="grid gap-4 md:grid-cols-2">
                                    <FormField label="Judul pekerjaan *">
                                        <Input
                                            name="title"
                                            required
                                            maxLength={200}
                                            placeholder="Contoh: Perbaikan conveyor produksi"
                                        />
                                    </FormField>
                                    <FormField label="Lokasi pekerjaan *">
                                        <Input
                                            name="location"
                                            required
                                            maxLength={200}
                                            placeholder="Contoh: Area produksi, line 2"
                                        />
                                    </FormField>
                                </div>
                                {options.ope_types_ready &&
                                    types.length > 0 && (
                                        <div className="max-w-xl space-y-2">
                                            <FormField label="Jenis OPE *">
                                                <select
                                                    name="ope_type_key"
                                                    required
                                                    value={selectedType}
                                                    onChange={(event) => {
                                                        setSelectedType(
                                                            event.target.value,
                                                        );
                                                        setFiles(
                                                            files.map(
                                                                (file) => ({
                                                                    ...file,
                                                                    category:
                                                                        '',
                                                                }),
                                                            ),
                                                        );
                                                    }}
                                                    className={selectStyle}
                                                    aria-describedby="ope-type-help"
                                                >
                                                    <option value="">
                                                        Pilih jenis OPE
                                                    </option>
                                                    {types.map((type) => (
                                                        <option
                                                            key={type.key}
                                                            value={type.key}
                                                        >
                                                            {type.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </FormField>
                                            <p
                                                id="ope-type-help"
                                                className="text-sm text-muted-foreground"
                                                aria-live="polite"
                                            >
                                                {!selected
                                                    ? 'Pilih jenis untuk melihat ketentuan lampiran.'
                                                    : selected
                                                            .required_categories
                                                            .length
                                                      ? `Lampiran wajib sebelum pengajuan: ${selected.required_categories.join(', ')}.`
                                                      : 'Tidak ada kategori lampiran wajib untuk jenis ini.'}
                                            </p>
                                        </div>
                                    )}
                                {!options.ope_types_ready && (
                                    <p className="text-sm text-muted-foreground">
                                        Informasi jenis dan ketentuan lampiran
                                        belum tersedia. Hubungi administrator
                                        untuk memastikan persyaratan pengajuan.
                                    </p>
                                )}
                                {options.ope_types_ready &&
                                    types.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Belum ada jenis OPE aktif yang
                                            ditetapkan administrator. Draf tetap
                                            dapat dibuat.
                                        </p>
                                    )}
                            </PanelSection>
                            <PanelSection
                                title="Waktu dan prioritas"
                                description="Tanggal kebutuhan adalah tanggal yang Anda harapkan, bukan target penyelesaian Engineering."
                            >
                                <div className="grid gap-4 md:grid-cols-2">
                                    <FormField label="Tanggal kebutuhan *">
                                        <Input
                                            name="required_date"
                                            type="date"
                                            required
                                        />
                                    </FormField>
                                    <FormField label="Prioritas *">
                                        <select
                                            name="priority"
                                            required
                                            defaultValue="normal"
                                            className={selectStyle}
                                        >
                                            {priorities.map((priority) => (
                                                <option
                                                    key={priority.value}
                                                    value={priority.value}
                                                >
                                                    {priority.label}
                                                </option>
                                            ))}
                                        </select>
                                    </FormField>
                                </div>
                            </PanelSection>
                            <PanelSection
                                title="Kondisi dan hasil yang diharapkan"
                                description="Uraikan kebutuhan secara spesifik agar permintaan dapat ditindaklanjuti."
                            >
                                <div className="grid gap-4 lg:grid-cols-3">
                                    <FormField label="Latar belakang *">
                                        <textarea
                                            name="background"
                                            required
                                            maxLength={10000}
                                            rows={3}
                                            className={textAreaStyle}
                                            placeholder="Mengapa pekerjaan ini diperlukan?"
                                        />
                                    </FormField>
                                    <FormField label="Kondisi saat ini *">
                                        <textarea
                                            name="current_condition"
                                            required
                                            maxLength={10000}
                                            rows={3}
                                            className={textAreaStyle}
                                            placeholder="Jelaskan kondisi atau kendala yang sedang terjadi."
                                        />
                                    </FormField>
                                    <FormField label="Kondisi yang diharapkan *">
                                        <textarea
                                            name="expected_condition"
                                            required
                                            maxLength={10000}
                                            rows={3}
                                            className={textAreaStyle}
                                            placeholder="Jelaskan hasil yang ingin dicapai."
                                        />
                                    </FormField>
                                </div>
                            </PanelSection>
                            <PanelSection title="Lampiran">
                                <OpeCreateAttachments
                                    files={files}
                                    setFiles={setFiles}
                                    reason={reason}
                                    setReason={setReason}
                                    categories={
                                        selected?.required_categories ?? []
                                    }
                                />
                            </PanelSection>
                            <div className="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 border-t bg-card py-3">
                                <Button type="submit">
                                    {busy
                                        ? 'Menyimpan draf…'
                                        : 'Simpan draf OPE'}
                                </Button>
                                <span className="text-sm text-muted-foreground">
                                    Draf belum dikirim untuk persetujuan.
                                </span>
                            </div>
                        </fieldset>
                        {error && <ErrorNotice>{error}</ErrorNotice>}
                    </ValidatedForm>
                </Panel>
            </div>
        </div>
    );
}
