<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use App\Models\EngineeringSpp;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class SppAccess
{
    public static function scope(User $user): Builder
    {
        Access::require($user, 'spp.view');

        return EngineeringSpp::query()->whereIn('project_id', Access::internalProjects($user)->select('id'));
    }

    public static function outstanding(User $user): Builder
    {
        return self::scope($user)->where('engineering_spps.status', 'submitted_to_procurement')
            ->whereExists(SppFulfillment::outstandingItems());
    }

    public static function locked(User $user, int $id): EngineeringSpp
    {
        $visible = self::scope($user)->findOrFail($id, ['id', 'project_id']);
        $project = Access::internalProjects($user)->lockForUpdate()->findOrFail($visible->project_id);

        return EngineeringSpp::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);
    }

    public static function editable(EngineeringSpp $spp): void
    {
        self::requireNotCancelled($spp);
        abort_unless($spp->status === 'registered', 409, 'SPP sudah diserahkan ke Procurement.');
    }

    public static function handoff(EngineeringSpp $spp): object
    {
        self::requireNotCancelled($spp);
        $handoff = DB::table('engineering_spp_handoffs')->where('spp_id', $spp->id)->lockForUpdate()->first();
        abort_unless($spp->status === 'submitted_to_procurement' && $handoff, 409, 'SPP belum diserahkan ke Procurement.');

        return $handoff;
    }

    private static function requireNotCancelled(EngineeringSpp $spp): void
    {
        abort_if($spp->status === 'cancelled', 409, 'SPP sudah dibatalkan.');
    }

    public static function proof(EngineeringSpp $spp, int $id): EngineeringDocument
    {
        $proof = EngineeringDocument::query()->where('spp_id', $spp->id)->lockForUpdate()->find($id);
        if (! $proof || ! Storage::disk('local')->exists($proof->storagePath())) {
            throw ValidationException::withMessages(['document_id' => 'Pilih bukti yang tersedia pada SPP ini.']);
        }

        return $proof;
    }
}
