<?php

namespace App\Engineering;

use App\Models\EngineeringBastDocument;
use App\Models\EngineeringBastVersion;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BastWorkflow
{
    private const DRAFT_FIELDS = [
        'document_on', 'work_summary', 'engineering_representative', 'engineering_title', 'client_representative', 'client_title',
    ];

    public function __construct(private BastBasis $basis) {}

    public function request(User $user, int $projectId, array $input): EngineeringBastDocument
    {
        Access::require($user, 'bast.submit');
        $project = BastAccess::projects($user)->lockForUpdate()->findOrFail($projectId);
        abort_unless(BastAccess::canLead($user, $project, 'bast.submit'), 403);
        $document = EngineeringBastDocument::query()->where('project_id', $projectId)->lockForUpdate()->first();
        abort_unless((int) $input['version'] === ($document?->version ?? 0), 409, 'Versi pengajuan serah terima berubah.');
        $snapshot = $this->basis->snapshot($project);
        $payload = BastBasis::encode($snapshot);
        $hash = hash('sha256', $payload);
        if ($document) {
            abort_unless(in_array($document->status, ['requested', 'draft', 'revision_required', 'leader_verified'], true),
                409, 'Pengajuan serah terima ini sudah terkunci.');
            if (! filled($input['reason'] ?? null)) {
                throw ValidationException::withMessages(['reason' => 'Isi alasan untuk pengajuan ulang serah terima.']);
            }
            if ($document->status === 'requested' && hash_equals($this->currentHandover($document)->basis_hash, $hash)) {
                throw ValidationException::withMessages(['reason' => 'Pengajuan dengan dasar yang sama masih menunggu draf.']);
            }
        } else {
            $document = new EngineeringBastDocument;
            $document->project_id = $projectId;
            $document->version = 0;
            $document->handover_number = 0;
        }

        $document->version++;
        $document->handover_number++;
        $document->current_draft_number = null;
        $document->status = 'requested';
        $document->save();
        DB::table('engineering_bast_handovers')->insert([
            'bast_id' => $document->id, 'requested_by' => $user->id, 'number' => $document->handover_number,
            'basis' => $payload, 'basis_hash' => $hash, 'reason' => $input['reason'] ?? null, 'created_at' => now(),
        ]);
        $this->audit($user, $document, 'request_bast_handover');

        return $document;
    }

    public function prepare(User $user, array $input): EngineeringBastDocument
    {
        abort_unless(BastAccess::canPrepare($user), 403);
        $project = BastAccess::projects($user)->lockForUpdate()->findOrFail($input['project_id']);
        $document = EngineeringBastDocument::query()->where('project_id', $project->id)->lockForUpdate()->first();
        abort_unless($document?->status === 'requested', 409, 'Draf membutuhkan pengajuan serah terima aktif.');
        WorkPlan::version($document, $input['version']);
        if ($document->number === null) {
            $number = $input['number'] ?? '';
            $normalized = trim(preg_replace('/\s+/u', ' ', $number) ?? '');
            if ($normalized === '') {
                throw ValidationException::withMessages(['number' => 'Isi nomor BAST saat menyimpan draf pertama.']);
            }
            $document->number = $number;
            $document->number_key = hash('sha256', mb_strtoupper($normalized));
        } elseif (isset($input['number']) && $input['number'] !== $document->number) {
            throw ValidationException::withMessages(['number' => 'Nomor BAST sudah ditetapkan pada draf sebelumnya.']);
        }

        $this->writeDraft($user, $project, $document, Arr::only($input, self::DRAFT_FIELDS), $input['reason'] ?? null);

        return $document;
    }

    public function revise(User $user, int $id, array $input): EngineeringBastDocument
    {
        abort_unless(BastAccess::canPrepare($user), 403);
        [$project, $document] = BastAccess::lock($user, $id);
        WorkPlan::version($document, $input['version']);
        abort_unless(in_array($document->status, ['draft', 'revision_required'], true), 409, 'Draf ini sudah terkunci untuk koreksi.');
        $current = $this->currentDraft($document);
        $fields = Arr::only($input, self::DRAFT_FIELDS) + $current->only(self::DRAFT_FIELDS);
        $this->writeDraft($user, $project, $document, $fields, $input['reason']);

        return $document;
    }

    public function review(User $user, int $id, array $input): EngineeringBastDocument
    {
        Access::require($user, 'bast.verify');
        [$project, $document] = BastAccess::lock($user, $id);
        abort_unless(BastAccess::canLead($user, $project, 'bast.verify'), 403);
        WorkPlan::version($document, $input['version']);
        abort_unless($document->status === 'draft', 409, 'Tidak ada draf yang dapat ditinjau.');
        $draft = $this->currentDraft($document);
        abort_if((int) $draft->prepared_by === (int) $user->id, 403, 'Penyusun tidak dapat memverifikasi drafnya sendiri.');
        $verify = $input['decision'] === 'verify';
        if ($verify) {
            $this->checkBasis($project, $document);
        }

        DB::table('engineering_bast_reviews')->insert([
            'bast_version_id' => $draft->id, 'reviewed_by' => $user->id, 'decision' => $input['decision'],
            'reason' => $input['reason'] ?? null, 'created_at' => now(),
        ]);
        $document->status = $verify ? 'leader_verified' : 'revision_required';
        $document->version++;
        $document->save();
        $this->audit($user, $document, $verify ? 'verify_bast_draft' : 'return_bast_draft');

        return $document;
    }

    private function writeDraft(User $user, EngineeringProject $project, EngineeringBastDocument $document, array $fields, ?string $reason): void
    {
        [$handover, $snapshot] = $this->checkBasis($project, $document);
        $acceptedOn = Carbon::parse($snapshot['uat']['passed_at'])->setTimezone('Asia/Jakarta')->toDateString();
        if ($fields['document_on'] < $acceptedOn) {
            throw ValidationException::withMessages(['document_on' => 'Tanggal draf tidak boleh sebelum UAT dinyatakan lulus.']);
        }

        $last = EngineeringBastVersion::query()->where('bast_id', $document->id)->orderByDesc('number')->lockForUpdate()->first(['number']);
        $draftNumber = (int) ($last?->number ?? 0) + 1;
        $document->status = 'draft';
        $document->current_draft_number = $draftNumber;
        $document->version++;
        try {
            $document->save();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Nomor BAST sudah tercatat.');
        }
        DB::table('engineering_bast_versions')->insert($fields + [
            'bast_id' => $document->id, 'handover_id' => $handover->id, 'number' => $draftNumber,
            'prepared_by' => $user->id, 'reason' => $reason, 'created_at' => now(),
        ]);
        $this->audit($user, $document, 'prepare_bast_draft');
    }

    private function checkBasis(EngineeringProject $project, EngineeringBastDocument $document): array
    {
        $handover = $this->currentHandover($document);
        $snapshot = $this->basis->snapshot($project);
        abort_unless(hash_equals($handover->basis_hash, hash('sha256', BastBasis::encode($snapshot))),
            409, 'Dasar UAT, scope, atau aset berubah. Leader perlu mengajukan serah terima kembali.');

        return [$handover, $snapshot];
    }

    private function currentHandover(EngineeringBastDocument $document): object
    {
        return DB::table('engineering_bast_handovers')->where('bast_id', $document->id)
            ->where('number', $document->handover_number)->lockForUpdate()->first();
    }

    private function currentDraft(EngineeringBastDocument $document): EngineeringBastVersion
    {
        return EngineeringBastVersion::query()->where('bast_id', $document->id)
            ->where('number', $document->current_draft_number)->lockForUpdate()->firstOrFail();
    }

    private function audit(User $user, EngineeringBastDocument $document, string $action): void
    {
        Audit::record($user->id, $action, 'project', $document->project_id, [
            'bast_id' => $document->id, 'version' => $document->version,
            'handover_number' => $document->handover_number, 'draft_number' => $document->current_draft_number,
        ]);
        if ($action === 'verify_bast_draft') {
            WorkflowNotifications::record($document->project_id, $document->id, $document->version, $user->id, 'bast_ready_for_release');
        }
        WorkflowNotifications::record($document->project_id, $document->id, $document->version, $user->id, $action);
    }
}
