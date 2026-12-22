<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringDocument;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class AssetRegister
{
    public function assess(User $user, int $id, array $input): array
    {
        Access::require($user, 'projects.plan');
        $project = AssetAccess::projects($user)->lockForUpdate()->findOrFail($id);
        abort_unless(AssetAccess::canAssess($user, $project), 403);
        abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Proyek sudah ditutup/dibatalkan.');
        $query = DB::table('engineering_asset_impacts')->where('project_id', $id);
        $previous = $query->lockForUpdate()->first();
        $version = (int) ($previous?->version ?? 0);
        abort_unless($version === (int) $input['version'], 409, 'Versi penetapan dampak aset berubah.');
        $reason = $input['reason'] ?? null;
        $status = $input['status'];
        if ($status === $previous?->status && $reason === $previous?->reason) {
            throw ValidationException::withMessages(['status' => 'Ubah status atau alasan sebelum menyimpan.']);
        }
        if ($status === 'not_applicable') {
            abort_if(EngineeringAsset::query()->where('project_id', $id)->lockForUpdate()->first(['id']),
                409, 'Proyek ini sudah memiliki catatan aset.');
        }
        $changes = [
            'status' => $status, 'reason' => $reason, 'version' => $version + 1,
            'recorded_by' => $user->id, 'recorded_at' => now(),
        ];
        if ($previous) {
            $query->update($changes);
        } else {
            DB::table('engineering_asset_impacts')->insert(['project_id' => $id] + $changes);
        }
        Audit::record($user->id, 'assess_asset_impact', 'project', $id, [
            'from' => $previous?->status, 'to' => $status, 'reason' => $reason, 'version' => $version + 1,
        ]);

        return ['status' => $status, 'version' => $version + 1];
    }

    public function create(User $user, array $input): EngineeringAsset
    {
        AssetAccess::requireOfficer($user, 'assets.manage');
        $project = AssetAccess::lockEligibleProject($user, (int) $input['project_id']);
        $asset = new EngineeringAsset;
        $asset->fill(Arr::only($input, $asset->getFillable()));
        $asset->project_id = $project->id;
        $asset->recorded_by = $user->id;
        $asset->status = 'identified';
        $asset->version = 1;

        if (isset($input['improves_asset_id'])) {
            $source = AssetAccess::assets($user)->where('status', 'verified')->find($input['improves_asset_id'], ['id']);
            if (! $source) {
                throw ValidationException::withMessages(['improves_asset_id' => 'Pilih aset proyek asal yang sudah terverifikasi.']);
            }
            $asset->improves_asset_id = $source->id;
        }

        $this->validateTechnicalData($asset);
        $this->save($asset);
        $this->audit($user, $asset, 'register_project_asset');

        return $asset;
    }

    public function revise(User $user, int $id, array $input): EngineeringAsset
    {
        AssetAccess::requireOfficer($user, 'assets.manage');
        $asset = AssetAccess::locked($user, $id);
        AssetAccess::editable($asset);
        WorkPlan::version($asset, $input['version']);
        $before = $this->snapshot($asset);
        $asset->fill(Arr::only($input, $asset->getFillable()));
        $this->validateTechnicalData($asset);
        if (! $asset->isDirty($asset->getFillable())) {
            throw ValidationException::withMessages(['reason' => 'Ubah data teknis aset sebelum menyimpan koreksi.']);
        }

        $asset->version++;
        $this->save($asset);
        DB::table('engineering_asset_revisions')->insert([
            'asset_id' => $id, 'recorded_by' => $user->id, 'version' => $asset->version, 'reason' => $input['reason'],
            'previous_snapshot' => json_encode($before, JSON_THROW_ON_ERROR),
            'corrected_snapshot' => json_encode($this->snapshot($asset), JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        $this->audit($user, $asset, 'revise_project_asset');

        return $asset;
    }

    public function verify(User $user, int $id, array $input): EngineeringAsset
    {
        AssetAccess::requireOfficer($user, 'assets.verify');
        $asset = AssetAccess::locked($user, $id);
        AssetAccess::editable($asset);
        WorkPlan::version($asset, $input['version']);
        abort_unless(AssetAccess::canVerify($user, $asset, locking: true), 403,
            'Verifikasi membutuhkan petugas yang tidak mencatat atau mengoreksi aset ini.');
        if ($asset->ready_on === null || $asset->ready_on > now('Asia/Jakarta')->toDateString()) {
            throw ValidationException::withMessages(['ready_on' => 'Catat tanggal aset sudah siap digunakan sebelum memverifikasi.']);
        }
        $proof = EngineeringDocument::query()->where('asset_id', $id)->lockForUpdate()->find($input['document_id']);
        if (! $proof || ! Storage::disk('local')->exists($proof->storagePath())) {
            throw ValidationException::withMessages(['document_id' => 'Pilih bukti privat yang tersedia pada aset ini.']);
        }

        $asset->status = 'verified';
        $asset->verified_by = $user->id;
        $asset->verified_at = now();
        $asset->verification_document_id = $proof->id;
        $asset->version++;
        $asset->save();
        $this->audit($user, $asset, 'verify_project_asset');

        return $asset;
    }

    private function validateTechnicalData(EngineeringAsset $asset): void
    {
        if ($asset->wbs_id !== null && ! DB::table('engineering_wbs_nodes')->where('project_id', $asset->project_id)
            ->where('id', $asset->wbs_id)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['wbs_id' => 'Pilih WBS yang berasal dari proyek aset ini.']);
        }
        if ($asset->ready_on && $asset->warranty_until && $asset->warranty_until < $asset->ready_on) {
            throw ValidationException::withMessages(['warranty_until' => 'Akhir garansi tidak boleh sebelum tanggal siap digunakan.']);
        }
        $normalized = trim(preg_replace('/\s+/u', ' ', $asset->code) ?? '');
        if ($normalized === '') {
            throw ValidationException::withMessages(['code' => 'Kode aset wajib diisi.']);
        }
        $asset->code_key = hash('sha256', mb_strtoupper($normalized));
    }

    private function snapshot(EngineeringAsset $asset): array
    {
        return ['wbs_id' => $asset->wbs_id === null ? null : (string) $asset->wbs_id] + $asset->only($asset->getFillable());
    }

    private function save(EngineeringAsset $asset): void
    {
        try {
            $asset->save();
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Kode aset sudah tercatat.');
        }
    }

    private function audit(User $user, EngineeringAsset $asset, string $action): void
    {
        Audit::record($user->id, $action, 'project', $asset->project_id, [
            'asset_id' => $asset->id, 'version' => $asset->version,
        ]);
        WorkflowNotifications::record($asset->project_id, $asset->id, $asset->version, $user->id, $action);
    }
}
