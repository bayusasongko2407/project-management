import { api } from '@/api/engineering';
import type { Kind, PlanTask } from './types';
import { ActionForm, Field, day } from './ui';

export default function TaskProgressActions({
    kind,
    subject,
    task,
    refresh,
}: {
    kind: Kind;
    subject: string;
    task: PlanTask;
    refresh: () => void;
}) {
    const path = `core/${kind}/${subject}/tasks/${task.id}`;
    return (
        <>
            {task.can_report && (
                <ActionForm
                    label="Ajukan progres"
                    submit={async (values) => {
                        await api(`${path}/report`, 'POST', {
                            ...values,
                            version: task.version,
                        });
                        refresh();
                    }}
                >
                    <Field
                        name="progress"
                        label="Progres %"
                        type="number"
                        min="0"
                        max="100"
                        step="0.01"
                        value={task.verified ?? '0'}
                    />
                    <Field
                        name="work_date"
                        label="Tanggal pekerjaan"
                        type="date"
                        value={day()}
                    />
                    <Field name="notes" label="Catatan pekerjaan" multiline />
                </ActionForm>
            )}
            {task.can_verify && (
                <ActionForm
                    label="Catat hasil verifikasi"
                    submit={async (values) => {
                        await api(`${path}/verify`, 'POST', {
                            version: task.version,
                            accept: values.accept === 'yes',
                            notes: values.notes,
                        });
                        refresh();
                    }}
                >
                    <p>Progres diajukan {task.reported}%</p>
                    <Field
                        name="accept"
                        label="Hasil"
                        options={[
                            { value: 'yes', label: 'Terima' },
                            { value: 'no', label: 'Kembalikan' },
                        ]}
                    />
                    <Field name="notes" label="Catatan verifikasi" multiline />
                </ActionForm>
            )}
        </>
    );
}
