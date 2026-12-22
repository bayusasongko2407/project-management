import { api } from '@/api/engineering';
import type { ProjectCancellationImpact, Work } from './types';
import { ActionForm, Field, Panel } from './ui';

const impactLabels = {
    open_tasks: 'Tugas belum selesai',
    rab_items: 'Item RAB',
    spp_in_process: 'Proses persiapan SPP',
    active_allocations: 'Alokasi Budget aktif',
    recorded_spp: 'SPP tercatat',
    approved_spp: 'SPP disetujui',
};

function ImpactList({ impact }: { impact: ProjectCancellationImpact }) {
    return (
        <dl className="grid gap-3 rounded-md border bg-muted/30 p-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            {(
                Object.keys(impactLabels) as (keyof ProjectCancellationImpact)[]
            ).map((key) => (
                <div key={key}>
                    <dt className="text-muted-foreground">
                        {impactLabels[key]}
                    </dt>
                    <dd className="font-medium tabular-nums">{impact[key]}</dd>
                </div>
            ))}
        </dl>
    );
}

export default function ProjectCancellation({
    work,
    refresh,
}: {
    work: Work;
    refresh: () => void;
}) {
    const review = work.project_cancellation_review;
    if (work.work_status === 'cancelled') {
        const decision = work.history.find((event) => event.impact_review);
        return decision ? (
            <Panel title="Riwayat pembatalan Project">
                <p className="break-words whitespace-pre-wrap">
                    {decision.reason}
                </p>
                <p className="break-words whitespace-pre-wrap">
                    {decision.impact_review}
                </p>
                {decision.cancellation_impact && (
                    <ImpactList impact={decision.cancellation_impact} />
                )}
            </Panel>
        ) : null;
    }
    if (work.approval_status !== 'approved' || work.work_status === 'completed')
        return null;
    if (!review)
        return (
            <Panel title="Pembatalan Project">
                Tinjauan dampak belum tersedia.
            </Panel>
        );

    return (
        <Panel title="Pembatalan Project">
            <details>
                <summary className="cursor-pointer font-medium">
                    Tinjau dampak pembatalan
                </summary>
                <div className="mt-3 space-y-4">
                    <ImpactList impact={review.impact} />
                    <p className="text-sm text-muted-foreground">
                        Ringkasan memakai data Project yang tercatat. Pembatalan
                        mengunci pekerjaan dan mempertahankan alokasi, RAB, dan
                        SPP. Data PO/Receipt belum tersinkron.
                    </p>
                    {review.pending_revision ? (
                        <p className="status-pill status-wait">
                            Selesaikan keputusan revisi mayor terlebih dahulu.
                        </p>
                    ) : (
                        <ActionForm
                            label="Batalkan Project"
                            submit={async (values) => {
                                if (
                                    !window.confirm(
                                        'Batalkan Project ini dan kunci pekerjaan?',
                                    )
                                )
                                    return 'Pembatalan tidak dilanjutkan.';
                                await api(
                                    `core/project/${work.id}/actions/work-status`,
                                    'POST',
                                    {
                                        version: work.version,
                                        work_status: 'cancelled',
                                        reason: values.reason,
                                        impact_review: values.impact_review,
                                        impact_hash: review.review_hash,
                                    },
                                );
                                refresh();
                            }}
                        >
                            <Field
                                name="reason"
                                label="Alasan pembatalan"
                                multiline
                            />
                            <Field
                                name="impact_review"
                                label="Tinjauan dampak dan tindak lanjut"
                                multiline
                            />
                        </ActionForm>
                    )}
                </div>
            </details>
        </Panel>
    );
}
