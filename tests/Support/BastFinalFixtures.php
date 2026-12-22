<?php

namespace Tests\Support;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

trait BastFinalFixtures
{
    private function readyRequest(EngineeringProject $project, User $leader, User $client, bool $asset = false): string
    {
        $this->uat($project, $leader, $client, 1);
        if ($asset) {
            DB::table('engineering_asset_impacts')->insert(['project_id' => $project->id, 'recorded_by' => $leader->id, 'status' => 'applicable', 'version' => 1, 'recorded_at' => now()]);
            DB::table('engineering_assets')->insert(['project_id' => $project->id, 'recorded_by' => $leader->id, 'verified_by' => $leader->id, 'code' => 'ASSET FIXTURE', 'code_key' => hash('sha256', (string) $project->id), 'name' => 'Labelled BAST asset fixture', 'category' => 'Fixture', 'location' => 'Plant', 'department' => 'Engineering', 'status' => 'verified', 'version' => 3, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $this->notApplicable($project, $leader);
        }
        $this->as($leader);

        return $this->postJson("/api/v1/projects/$project->id/handover", ['version' => 0], $this->key())
            ->assertCreated()->json('data.id');
    }

    private function notApplicable(EngineeringProject $project, User $leader): void
    {
        $this->as($leader);
        $this->postJson("/api/v1/projects/$project->id/asset-impact", [
            'version' => 0, 'status' => 'not_applicable', 'reason' => 'Pekerjaan fixture tanpa perubahan aset',
        ], $this->key())->assertOk();
    }

    private function uat(EngineeringProject $project, User $leader, User $client, int $number, string $status = 'passed'): int
    {
        return DB::table('engineering_testing_records')->insertGetId([
            'project_id' => $project->id, 'recorded_by' => $leader->id, 'reviewed_by' => $leader->id,
            'title' => 'Prasyarat UAT fixture', 'tested_on' => now('Asia/Jakarta')->toDateString(),
            'criteria' => $project->acceptance_criteria, 'result' => 'Rincian internal fixture',
            'outcome' => 'passed', 'status' => 'verified', 'version' => 4,
            'uat_number' => $number, 'uat_status' => $status, 'uat_summary' => 'Ringkasan UAT fixture',
            'uat_client_id' => $client->id, 'uat_submitted_by' => $leader->id,
            'uat_submitted_at' => now(), 'uat_decided_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function draft(EngineeringProject $project): array
    {
        return [
            'project_id' => $project->id, 'version' => 1, 'number' => 'BAST FIXTURE 001',
            'document_on' => now('Asia/Jakarta')->toDateString(), 'work_summary' => 'Lingkup pekerjaan fixture',
            'engineering_representative' => 'Perwakilan teknik fixture', 'engineering_title' => 'Leader teknik',
            'client_representative' => 'Perwakilan pengguna fixture', 'client_title' => 'Pemilik proses',
        ];
    }

    private function fixture(): array
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $date = now('Asia/Jakarta')->toDateString();
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture serah terima', 'request_date' => $date, 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Plant',
            'priority' => 'normal', 'required_date' => $date, 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id, 'leader_id' => $leader->id,
            'name' => 'Fixture proyek serah terima', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => $date, 'status' => 'planning',
            'scope' => 'Ruang lingkup terkonfirmasi fixture', 'acceptance_criteria' => 'Lulus uji fungsi fixture',
        ]);

        return [$project, $leader, $client];
    }

    private function upload(string $id, int $version)
    {
        return $this->post('/api/v1/files', [
            'subject_type' => 'bast_version', 'subject_id' => $id, 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent('fixture-bast.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json']);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function finalFixture(string $method = 'in_app', string $acceptance = 'clean', bool $minor = false, bool $asset = false): array
    {
        [$project,$leader,$client] = $this->fixture();
        $ea = $this->actor('engineering_administration');
        $manager = $this->actor('engineering_manager');
        $bast = $this->readyRequest($project, $leader, $client, $asset);
        $member = null;
        $punch = null;
        if ($minor) {
            $member = $this->actor('project_member');
            DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
            $punch = DB::table('engineering_punch_items')->insertGetId(['project_id' => $project->id, 'testing_record_id' => DB::table('engineering_testing_records')->where('project_id', $project->id)->value('id'),
                'recorded_by' => $leader->id, 'severity' => 'minor', 'description' => 'Minor labelled fixture', 'status' => 'open', 'assignee_id' => $member->id, 'due_on' => now('Asia/Jakarta')->addDays(10)->toDateString(), 'version' => 1]);
        }
        $this->as($ea);
        $this->postJson('/api/v1/bast', $this->draft($project), $this->key())->assertCreated();
        $this->as($leader);
        $this->postJson('/api/v1/bast/'.$bast.'/verify', ['version' => 2, 'decision' => 'verify'], $this->key())->assertOk();
        $officer = $asset ? $this->actor('engineering_fixed_asset') : null;
        $this->as($manager);
        $release = $this->postJson('/api/v1/bast/'.$bast.'/release', ['version' => 3, 'method' => $method, 'acceptance' => $acceptance, 'password' => 'password', 'reason' => 'Labelled final BAST fixture', 'asset_officer_id' => $officer?->id], $this->key())->assertCreated()->json('data');
        $id = $release['release_id'];

        return compact('project', 'leader', 'client', 'ea', 'manager', 'bast', 'id', 'member', 'punch', 'officer');
    }

    private function finalState(array $f): array
    {
        $this->as($f['manager']);

        return $this->getJson('/api/v1/bast-releases/'.$f['id'])->assertOk()->json('data');
    }

    private function signParty(array $f, User $actor, string $party, array $overrides = [])
    {
        $r = $this->finalState($f);
        $this->as($actor);

        return $this->postJson('/api/v1/bast-releases/'.$f['id'].'/sign', array_replace(['version' => $r['document_version'], 'party' => $party, 'document_hash' => $r['method'] === 'upload' ? $r['signed_document_hash'] : $r['pdf_hash'], 'consent_version' => 'engiboard-bast-v1', 'consent' => true, 'password' => 'password'], $overrides), $this->key());
    }

    private function archiveFinal(array $f)
    {
        $r = $this->finalState($f);
        $this->as($f['ea']);

        return $this->postJson('/api/v1/bast-releases/'.$f['id'].'/archive', ['version' => $r['document_version'], 'reason' => 'Archive fixture'], $this->key());
    }

    private function archivedFixture(): array
    {
        $f = $this->finalFixture();
        $this->signParty($f, $f['manager'], 'manager')->assertOk();
        $this->signParty($f, $f['client'], 'client')->assertOk();
        $this->archiveFinal($f)->assertOk();

        return $f;
    }
}
