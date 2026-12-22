<?php

namespace Tests\Feature\Engineering;

use App\Engineering\Audit;
use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class PrivateDocumentsAuditTest extends TestCase
{
    use EngineeringRefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";

    private array $uploadedFixtures = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Storage::fake('local');
    }

    public function test_owned_request_upload_replays_and_download_rechecks_parent_scope(): void
    {
        Process::fake();
        $client = $this->actor('client');
        $outsider = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $request = $this->requestFor($client);
        $key = (string) Str::uuid();
        $query = '/api/v1/files?subject_type=client_request&subject_id='.$request->id;

        $this->asUser($client);
        $upload = fn (string $contents = self::PDF) => $this->upload('client_request', $request->id, 1, $this->file($contents), $key);
        $created = $upload()->assertCreated()->assertJsonPath('data.version', 2)->json('data');
        $upload()->assertCreated()->assertJsonPath('data.id', $created['id']);
        $upload(self::PDF.'changed')->assertConflict();
        $this->upload('client_request', $request->id, 1, $this->file())->assertConflict();
        $this->assertDatabaseCount('engineering_documents', 1);
        $document = EngineeringDocument::findOrFail($created['id']);
        $this->assertSame(hash('sha256', self::PDF), $document->sha256);
        Storage::disk('local')->assertExists($document->storagePath());
        Process::assertRanTimes(fn ($process) => true, 1);

        $this->getJson($query)->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'evidence.pdf')->assertJsonMissingPath('data.0.storage_key');
        $path = '/api/v1/files/'.$created['id'];
        $download = $this->get($path)->assertOk()->assertDownload('evidence.pdf')
            ->assertHeader('Content-Type', 'application/pdf')->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertSame(self::PDF, $download->streamedContent());

        $this->asUser($outsider);
        $this->getJson($query)->assertNotFound();
        $this->getJson($path)->assertNotFound();
        $this->asUser($manager);
        $this->getJson($path)->assertNotFound();

        $this->asUser($client);
        $this->postJson('/api/v1/client-requests/'.$request->id.'/submit', ['version' => 2], $this->key())->assertOk();
        $this->upload('client_request', $request->id, 3, $this->file())->assertForbidden();
        $this->asUser($manager);
        $this->getJson($query)->assertOk()->assertJsonPath('meta.total', 1);
        $this->get($path)->assertOk();
        $this->asUser($this->actor('administrator'));
        $this->getJson($path)->assertNotFound();
    }

    public function test_type_scan_and_rollback_failures_leave_no_attachment(): void
    {
        $client = $this->actor('client');
        $request = $this->requestFor($client);
        $this->asUser($client);
        Process::fake();
        $this->upload('client_request', $request->id, 1, $this->file('Plain text', 'pretend.pdf'))->assertUnprocessable();
        Process::assertNothingRan();

        Process::fake(['*' => Process::result(exitCode: 1)]);
        $this->upload('client_request', $request->id, 1, $this->file())->assertUnprocessable();
        Process::fake(['*' => Process::result(exitCode: 2)]);
        $this->upload('client_request', $request->id, 1, $this->file())->assertStatus(503);

        Process::fake();
        Event::listen('eloquent.creating: '.EngineeringDocument::class, static function (): never {
            throw new RuntimeException('Simulated write failure');
        });
        $this->upload('client_request', $request->id, 1, $this->file())->assertInternalServerError();
        $this->assertDatabaseCount('engineering_documents', 0);
        $this->assertDatabaseCount('engineering_audit', 0);
        $this->assertSame(1, $request->fresh()->version);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_project_documents_follow_leader_assignment_and_stay_internal(): void
    {
        Process::fake();
        $client = $this->actor('client');
        $client->assignRole('project_leader');
        $leader = $this->actor('project_leader');
        $project = $this->projectFor($this->requestFor($client, 'approved'), $leader);
        $member = $this->actor('project_member');
        DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
        $query = '/api/v1/files?subject_type=project&subject_id='.$project->id;

        $this->asUser($leader);
        $created = $this->upload('project', $project->id, 1, $this->file())->assertCreated()->json('data.id');
        $path = '/api/v1/files/'.$created;
        foreach ([$client, $member] as $user) {
            $this->asUser($user);
            $this->getJson('/api/v1/projects/'.$project->id)->assertOk();
            $this->getJson($query)->assertNotFound();
            $this->getJson($path)->assertNotFound();
        }
        $this->asUser($this->actor('engineering_analyst'));
        $this->getJson($query)->assertOk()->assertJsonPath('meta.total', 1);
        $this->upload('project', $project->id, 2, $this->file())->assertForbidden();
        $this->asUser($this->actor('engineering_administration'));
        $this->upload('project', $project->id, 2, $this->file())->assertCreated();
        $project->update(['leader_id' => $this->actor('project_leader')->id]);
        $this->asUser($leader);
        $this->getJson($path)->assertNotFound();
    }

    public function test_business_audit_paginates_only_visible_workflow_fields(): void
    {
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $analyst = $this->actor('engineering_analyst');
        $admin = $this->actor('administrator');
        $draft = $this->requestFor($client);
        $submitted = $this->requestFor($client, 'submitted');
        $project = $this->projectFor($this->requestFor($client, 'approved'), $this->actor('project_leader'));
        Audit::record($client->id, 'create', 'client_request', $draft->id);
        Audit::record($client->id, 'submit', 'client_request', $submitted->id, [
            'from' => 'draft', 'to' => 'submitted', 'version' => 2, 'reason' => 'private decision note',
        ]);
        Audit::record($manager->id, 'register', 'project', $project->id);
        Audit::record($admin->id, 'create', 'user', $client->id);
        $path = '/api/v1/audit/business';

        foreach ([$client, $admin] as $denied) {
            $this->asUser($denied);
            $this->getJson($path)->assertForbidden();
        }
        $this->asUser($manager);
        $this->getJson($path.'?per_page=1')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.subject_type', 'project');
        $this->getJson($path.'?per_page=1&page=2')->assertOk()
            ->assertJsonPath('data.0.subject_id', (string) $submitted->id)
            ->assertJsonPath('data.0.status_change', ['from' => 'draft', 'to' => 'submitted'])
            ->assertJsonMissingPath('data.0.changes')->assertDontSee('private decision note');
        $this->asUser($analyst);
        $this->getJson($path.'?subject_type=client_request&subject_id='.$draft->id)->assertOk()->assertJsonPath('meta.total', 0);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true, 'department' => 'Engineering'])->assignRole($role);
    }

    private function asUser(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function requestFor(User $client, string $status = 'draft'): EngineeringRequest
    {
        return EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture', 'request_date' => '2026-12-11', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Plant A', 'priority' => 'normal', 'required_date' => '2027-03-01',
            'status' => $status, 'version' => 1,
        ]);
    }

    private function projectFor(EngineeringRequest $request, User $leader): EngineeringProject
    {
        return EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $request->requester_id,
            'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Engineering',
            'location' => 'Plant A', 'classification' => 'capex', 'target_date' => '2027-03-01',
            'status' => 'planning', 'version' => 1,
        ]);
    }

    private function file(string $contents = self::PDF, string $name = 'evidence.pdf'): UploadedFile
    {
        $fixture = UploadedFile::fake()->createWithContent($name, $contents);
        $this->uploadedFixtures[] = $fixture;

        return new UploadedFile($fixture->getPathname(), $name, 'application/pdf', UPLOAD_ERR_OK, true);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function upload(string $type, int $id, int $version, UploadedFile $file, ?string $key = null)
    {
        return $this->post('/api/v1/files', [
            'subject_type' => $type, 'subject_id' => (string) $id, 'version' => (string) $version, 'file' => $file,
        ], ['Idempotency-Key' => $key ?? (string) Str::uuid(), 'Accept' => 'application/json']);
    }
}
