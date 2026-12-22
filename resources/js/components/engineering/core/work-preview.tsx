import type { Work } from './types';
import {
    formatDate,
    formatDateTime,
    priorities,
    states,
    workEventNames,
} from './ui';

export default function WorkPreview({ work }: { work: Work }) {
    const fields = [
        ['Nomor', work.number ?? work.code ?? work.temporary_number],
        ['Pemohon', work.requester_name],
        [
            'Organisasi',
            work.organization
                ? [
                      work.organization.plant_code,
                      work.organization.division_code,
                      work.organization.department_name,
                  ].join(' / ')
                : null,
        ],
        ['Project Leader', work.leader_name],
        ['Status', states[work.approval_status] ?? work.approval_status],
        ['Pelaksanaan', states[work.work_status] ?? work.work_status],
        ['Lokasi', work.location],
        [
            'Tanggal kebutuhan',
            work.required_date ? formatDate(work.required_date) : null,
        ],
        [
            'Target Engineering',
            work.target_date ? formatDate(work.target_date) : null,
        ],
        [
            'Prioritas',
            priorities.find((priority) => priority.value === work.priority)
                ?.label,
        ],
        ['Jenis OPE', work.ope_type_name],
        ['Latar belakang', work.background],
        ['Kondisi saat ini', work.current_condition],
        ['Kondisi yang diharapkan', work.expected_condition],
        ['Ruang lingkup', work.kind === 'project' ? work.scope : null],
        ['Spesifikasi', work.kind === 'project' ? work.specification : null],
    ];
    return (
        <div className="space-y-3 text-sm">
            <dl className="grid gap-3 border-t pt-3">
                {fields
                    .filter(
                        ([, value]) =>
                            value !== null &&
                            value !== undefined &&
                            value !== '',
                    )
                    .map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="break-words whitespace-pre-wrap">
                                {value}
                            </dd>
                        </div>
                    ))}
            </dl>
            {!!work.history?.length && (
                <details className="border-t pt-2">
                    <summary className="cursor-pointer font-medium">
                        Riwayat keputusan
                    </summary>
                    <ol className="divide-y">
                        {work.history.map((event, index) => (
                            <li
                                className="py-2"
                                key={`${event.version}-${index}`}
                            >
                                <p>
                                    {workEventNames[event.event] ?? event.event}{' '}
                                    · {formatDateTime(event.created_at)}
                                </p>
                                {event.actor_name && (
                                    <p className="text-muted-foreground">
                                        {event.actor_name}
                                    </p>
                                )}
                                {event.reason && (
                                    <p className="break-words whitespace-pre-wrap">
                                        {event.reason}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ol>
                </details>
            )}
        </div>
    );
}
