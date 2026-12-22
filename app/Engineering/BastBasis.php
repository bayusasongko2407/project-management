<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringProject;
use App\Models\EngineeringTestingRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BastBasis
{
    public function __construct(private HandoverReadiness $readiness) {}

    public function snapshot(EngineeringProject $project): array
    {
        if (! in_array($project->status, ['handed_over', 'closing'], true)) {
            TestingAccess::openForTesting($project);
        } else {
            abort_unless(filled($project->acceptance_criteria), 409);
        }
        $readiness = $this->readiness->assess((int) $project->id, locking: true);
        abort_unless($readiness['prerequisites_met'], 409, 'Serah terima memerlukan UAT lulus, penyelesaian temuan kritis, dan penetapan aset yang lengkap.');
        $test = EngineeringTestingRecord::query()->where('project_id', $project->id)
            ->where('uat_number', $readiness['uat_number'])->lockForUpdate()->firstOrFail();
        abort_unless((int) $test->uat_client_id === (int) $project->client_id && filled($project->scope)
            && $test->criteria === $project->acceptance_criteria, 409, 'Dasar UAT perlu diselaraskan dengan scope dan Client proyek.');
        $request = DB::table('engineering_requests')->where('id', $project->request_id)->first(['number']);
        $assets = EngineeringAsset::query()->where('project_id', $project->id)->orderBy('id')->lockForUpdate()
            ->get(['id', 'code', 'name', 'location', 'ready_on', 'warranty_until'])->map(fn (EngineeringAsset $asset) => [
                'id' => (string) $asset->id, 'code' => $asset->code, 'name' => $asset->name,
                'location' => $asset->location, 'ready_on' => $asset->ready_on, 'warranty_until' => $asset->warranty_until,
            ])->all();

        return [
            'project_code' => $project->code, 'project_name' => $project->name, 'request_number' => $request->number,
            'scope' => $project->scope, 'criteria' => $test->criteria,
            'uat' => [
                'id' => (string) $test->id, 'number' => $test->uat_number, 'summary' => $test->uat_summary,
                'passed_at' => Carbon::parse($test->uat_decided_at)->utc()->toISOString(),
            ],
            'asset_status' => $readiness['asset_status'], 'assets' => $assets,
        ];
    }

    public static function encode(array $snapshot): string
    {
        return json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
