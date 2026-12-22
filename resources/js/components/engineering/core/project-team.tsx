import { Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { api } from '@/api/engineering';
import { Button } from '@/components/ui/button';
import { ErrorNotice } from '@/components/ui/feedback';
import type { Work } from './types';
import { Panel } from './ui';

const categories = [
    { value: 'direct', label: 'Ѻ — Direct Contributor / Shared Owner' },
    {
        value: 'indirect',
        label: '▲ — Indirect Contributor / Supporting Contributor',
    },
];

const descriptions = {
    direct: 'Memiliki jenis KPI yang sama dengan Project Leader, dengan target sesuai porsi atau ruang lingkup unit kerjanya.',
    indirect:
        'Mendukung KPI utama menggunakan indikator yang berbeda dan spesifik sesuai fungsi unit kerjanya.',
};

export default function ProjectTeam({
    work,
    people,
    editable,
    refresh,
}: {
    work: Work;
    people: { id: string; name: string }[];
    editable: boolean;
    refresh: () => Promise<void> | void;
}) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const lock = useRef(false);
    const members = (work.project_team ?? []).filter(
        (member) => String(member.id) !== String(work.leader_id),
    );

    async function save(
        userId: number | string,
        action: string,
        category?: string,
    ) {
        if (lock.current) return;
        lock.current = true;
        setBusy(true);
        setError('');
        try {
            await api(`core/project/${work.id}/members`, 'POST', {
                user_id: userId,
                version: work.version,
                team_action: action,
                category,
            });
            await refresh();
        } finally {
            lock.current = false;
            setBusy(false);
        }
    }

    function change(userId: number, action: string, category?: string) {
        void save(userId, action, category).catch((cause: Error) =>
            setError(cause.message),
        );
    }

    return (
        <Panel
            title="Daftar Anggota"
            description="Anggota untuk penugasan dan kontribusi KPI. Engineering Administration dan Engineering Analyst memiliki akses fungsional langsung."
        >
            {!work.team_ready && (
                <p>Daftar anggota tersedia setelah pembaruan skema Project.</p>
            )}
            {error && <ErrorNotice>{error}</ErrorNotice>}
            {editable && (
                <form
                    id="project-team-add"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const form = event.currentTarget;
                        const fields = new FormData(form);
                        const userId = fields.get('user_id');
                        const category = fields.get('category');
                        if (
                            typeof userId !== 'string' ||
                            typeof category !== 'string'
                        )
                            return;
                        void save(userId, 'add', category)
                            .then(() => form.reset())
                            .catch((cause: Error) => setError(cause.message));
                    }}
                />
            )}
            <div className="overflow-x-auto rounded-md border">
                <table className="w-full min-w-[620px] text-sm">
                    <thead>
                        <tr>
                            <th scope="col">Nama Anggota</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {work.leader_name && (
                            <tr>
                                <td>
                                    {work.leader_name}{' '}
                                    <small>· Project Leader</small>
                                </td>
                                <td>
                                    ● — Owner / Direct Accountability
                                    <p className="text-xs text-muted-foreground">
                                        Bertanggung jawab penuh atas KPI dan
                                        target utama yang diturunkan langsung
                                        (full cascade) dari level
                                        korporat/atasnya.
                                    </p>
                                </td>
                                <td>—</td>
                            </tr>
                        )}
                        {members.map((member) => (
                            <tr key={member.id}>
                                <td>
                                    {member.name}
                                    {!member.account_active && (
                                        <p className="text-xs text-muted-foreground">
                                            Akun nonaktif
                                        </p>
                                    )}
                                </td>
                                <td>
                                    {editable ? (
                                        <select
                                            aria-label={`Kategori ${member.name}`}
                                            className="w-full rounded-md border bg-background px-2 py-1"
                                            value={member.category ?? ''}
                                            disabled={busy}
                                            onChange={(event) =>
                                                change(
                                                    member.id,
                                                    'category',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="" disabled>
                                                Pilih kategori
                                            </option>
                                            {categories.map(
                                                ({ value, label }) => (
                                                    <option
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    ) : (
                                        categories.find(
                                            ({ value }) =>
                                                value === member.category,
                                        )?.label
                                    )}
                                    <p className="text-xs text-muted-foreground">
                                        {member.category
                                            ? descriptions[member.category]
                                            : 'Kategori belum ditetapkan.'}
                                    </p>
                                </td>
                                <td>
                                    {editable ? (
                                        <div className="flex items-center gap-2">
                                            <label className="inline-flex items-center gap-2">
                                                <input
                                                    type="checkbox"
                                                    role="switch"
                                                    aria-label={`Akses Project ${member.name}`}
                                                    checked={member.active}
                                                    disabled={
                                                        busy ||
                                                        (!member.account_active &&
                                                            !member.active)
                                                    }
                                                    onChange={(event) =>
                                                        change(
                                                            member.id,
                                                            event.target.checked
                                                                ? 'activate'
                                                                : 'deactivate',
                                                        )
                                                    }
                                                />
                                                {member.active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </label>
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                disabled={busy}
                                                aria-label={`Hapus ${member.name} dari tim`}
                                                onClick={() => {
                                                    if (
                                                        window.confirm(
                                                            `Hapus ${member.name} dari tim Project?`,
                                                        )
                                                    )
                                                        change(
                                                            member.id,
                                                            'remove',
                                                        );
                                                }}
                                            >
                                                <Trash2 aria-hidden="true" />
                                            </Button>
                                        </div>
                                    ) : member.active ? (
                                        'Aktif'
                                    ) : (
                                        'Nonaktif'
                                    )}
                                </td>
                            </tr>
                        ))}
                        {editable && (
                            <tr>
                                <td>
                                    <select
                                        form="project-team-add"
                                        name="user_id"
                                        aria-label="Nama Anggota"
                                        required
                                        defaultValue=""
                                        disabled={busy}
                                        className="w-full rounded-md border bg-background px-2 py-1"
                                    >
                                        <option value="">Pilih anggota</option>
                                        {people
                                            .filter(
                                                (person) =>
                                                    person.id !==
                                                        String(
                                                            work.leader_id,
                                                        ) &&
                                                    !members.some(
                                                        (member) =>
                                                            String(
                                                                member.id,
                                                            ) === person.id,
                                                    ),
                                            )
                                            .map((person) => (
                                                <option
                                                    key={person.id}
                                                    value={person.id}
                                                >
                                                    {person.name}
                                                </option>
                                            ))}
                                    </select>
                                </td>
                                <td>
                                    <select
                                        form="project-team-add"
                                        name="category"
                                        aria-label="Kategori anggota baru"
                                        required
                                        defaultValue=""
                                        disabled={busy}
                                        className="w-full rounded-md border bg-background px-2 py-1"
                                    >
                                        <option value="">Pilih kategori</option>
                                        {categories.map(({ value, label }) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ))}
                                    </select>
                                </td>
                                <td>
                                    <Button
                                        type="submit"
                                        form="project-team-add"
                                        disabled={busy}
                                    >
                                        Tambah anggota
                                    </Button>
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </Panel>
    );
}
