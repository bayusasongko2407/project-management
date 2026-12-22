import { useEffect, useState } from 'react';
import { api } from '@/api/engineering';
import { Badge } from '@/components/ui/badge';
import { ErrorNotice, LoadingNotice } from '@/components/ui/feedback';
import type { Work } from './types';
import { formatDate, formatDateTime, Panel, PanelSection, states } from './ui';

type ProgressSummary = {
    work_status: string;
    progress: string | null;
    update: { reason: string; created_at: string } | null;
    milestones: {
        title: string;
        planned_date: string;
        actual_date: string | null;
    }[];
};

export default function OpeClientProgress({ work }: { work: Work }) {
    const [summary, setSummary] = useState<ProgressSummary>();
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        api<ProgressSummary>(`core/ope/${work.id}/client-progress`)
            .then((response) => {
                if (active) {
                    setSummary(response.data);
                    setError('');
                }
            })
            .catch((cause) => {
                if (active) {
                    setError(
                        cause instanceof Error
                            ? cause.message
                            : 'Ringkasan progres tidak dapat dimuat.',
                    );
                }
            });

        return () => {
            active = false;
        };
    }, [work.id, work.version]);

    return (
        <Panel title="Progres pekerjaan">
            {error ? (
                <ErrorNotice>{error}</ErrorNotice>
            ) : !summary ? (
                <LoadingNotice>Memuat ringkasan progres…</LoadingNotice>
            ) : (
                <div className="space-y-4">
                    <PanelSection title="Status dan capaian">
                        <div className="flex flex-wrap items-center gap-3 rounded-lg border bg-muted/20 p-4">
                            <Badge variant="secondary">
                                {states[summary.work_status] ??
                                    summary.work_status}
                            </Badge>
                            <span className="text-sm text-muted-foreground">
                                Progres terverifikasi
                            </span>
                            <strong className="ms-auto tabular-nums">
                                {summary.progress === null
                                    ? 'Belum tersedia'
                                    : `${summary.progress}%`}
                            </strong>
                        </div>
                    </PanelSection>
                    <PanelSection title="Pembaruan Engineering">
                        {summary.update ? (
                            <div className="text-sm">
                                <p className="whitespace-pre-wrap">
                                    {summary.update.reason}
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    Diperbarui{' '}
                                    {formatDateTime(summary.update.created_at)}
                                </p>
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Belum ada pembaruan ringkas.
                            </p>
                        )}
                    </PanelSection>
                    <PanelSection
                        title="Milestone"
                        description="Ringkasan hanya menampilkan milestone dan tanggal; detail tugas serta catatan internal tidak ditampilkan."
                    >
                        {summary.milestones.length === 0 ? (
                            <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                Belum ada milestone yang dipublikasikan.
                            </p>
                        ) : (
                            <ol className="divide-y rounded-lg border">
                                {summary.milestones.map((milestone) => (
                                    <li
                                        key={`${milestone.title}-${milestone.planned_date}`}
                                        className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm"
                                    >
                                        <span className="font-medium">
                                            {milestone.title}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {milestone.actual_date
                                                ? `Selesai ${formatDate(milestone.actual_date)}`
                                                : `Target ${formatDate(milestone.planned_date)}`}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </PanelSection>
                </div>
            )}
        </Panel>
    );
}
