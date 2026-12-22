<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringDocument;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Support\ProjectInitiativeFixtures;
use Tests\Support\WorkManagementDatabase;
use Tests\TestCase;

final class ProjectSummaryTest extends TestCase
{
    use ProjectInitiativeFixtures;
    use WorkManagementDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        Storage::fake('local');
    }

    public function test_template_and_source_snapshots_survive_new_generations(): void
    {
        $admin = $this->actor('administrator');
        $leader = $this->actor('project_leader');
        $manager = $this->actor('engineering_manager');
        $path = $this->project($leader);
        $project = (int) basename($path);
        $base = "$path/summary";
        $templates = '/api/v1/core/project-summary/templates';

        $draft = $this->preview($base);
        $this->assertDatabaseCount('engineering_number_issues', 0);
        $this->assertDatabaseCount('engineering_documents', 0);
        $key = $this->key();
        $first = $this->postJson($base, ['basis' => $draft->headers->get('X-Project-Summary-Basis')], $key)->assertCreated()->assertJsonPath('data.generation', 1)->json('data');
        $this->postJson($base, ['basis' => $draft->headers->get('X-Project-Summary-Basis')], $key)->assertCreated()->assertJsonPath('data.id', $first['id']);
        $archivedDraft = $this->get("$base/{$first['id']}")->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $archivedDraft);
        $this->assertSame(1, (int) DB::table('engineering_projects')->where('id', $project)->value('version'));
        $this->getJson($base)->assertOk()->assertJsonPath('data.history.0.draft', true)->assertJsonPath('data.history.0.template_version', 1);
        $this->getJson($templates)->assertForbidden();

        $this->asUser($admin);
        $this->getJson($templates)->assertOk()->assertJsonPath('data.current.version', 1);
        $publish = ['version' => 1, 'title' => 'Ringkasan teknis', 'footer' => 'Khusus Engineering', 'fields' => ['area', 'target_date'], 'reason' => 'Fokus area dan tanggal'];
        $this->postJson($templates, [...$publish, 'footer' => "Satu\nDua"], $this->key())->assertUnprocessable();
        $this->postJson($templates, [...$publish, 'fields' => ['location', 'private_note']], $this->key())->assertUnprocessable();
        $this->postJson($templates, $publish, $this->key())->assertCreated()->assertJsonPath('data.version', 2);
        $this->postJson($templates, $publish, $this->key())->assertConflict();
        $this->getJson($templates)->assertOk()->assertJsonPath('data.history.0.reason', 'Fokus area dan tanggal')
            ->assertJsonPath('data.initial.version', 1)->assertJsonPath('data.initial.title', 'Ringkasan Project');
        $this->getJson('/api/v1/audit/system?subject_type=settings')->assertOk()
            ->assertJsonPath('data.0.action', 'configure_project_summary_template')
            ->assertJsonPath('data.0.version', 2)->assertJsonPath('data.0.reason', 'Fokus area dan tanggal');
        $this->getJson($base)->assertOk()->assertJsonPath('data.can_read_pdf', false);
        $this->postJson('/api/v1/core/numbering', ['kind' => 'project', 'format' => 'PRJ/{year}/{sequence}', 'scope' => 'year', 'digits' => 4, 'start' => 1, 'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture penomoran'], $this->key())->assertCreated();

        $this->asUser($leader);
        $this->postJson($base, ['basis' => $draft->headers->get('X-Project-Summary-Basis')], $this->key())->assertConflict();
        $this->postJson("$path/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $approval = $this->postJson("$path/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk()->json('data');
        $this->assertDatabaseCount('engineering_number_issues', 1);

        $this->asUser($leader);
        $official = $this->preview($base);
        $second = $this->postJson($base, ['basis' => $official->headers->get('X-Project-Summary-Basis')], $this->key())->assertCreated()->assertJsonPath('data.generation', 2)->json('data.id');
        $this->assertDatabaseCount('engineering_number_issues', 1);
        $this->getJson($base)->assertOk()->assertJsonPath('data.history.0.previous_id', $first['id'])
            ->assertJsonPath('data.history.0.template_version', 2)->assertJsonPath('data.history.0.draft', false);
        $this->getJson("$base/{$first['id']}/snapshot")->assertOk()->assertJsonPath('data.template.version', 1)
            ->assertJsonPath('data.source.draft', true)->assertJsonPath('data.source.name', 'Project (saluran) \\ 2027');
        $this->assertSame($archivedDraft, $this->get("$base/{$first['id']}")->assertOk()->getContent());
        $entry = DB::table('engineering_audit')->where('action', 'project_summary_generated')->where('entity_id', $second)->value('changes');
        $snapshot = json_decode($entry, true, 512, JSON_THROW_ON_ERROR)['snapshot'];
        $this->assertSame($approval['number'], $snapshot['source']['reference']);
        $this->assertSame(['Project Area (Tujuan Client)', 'Target selesai'], array_column($snapshot['rows'], 'label'));
        $this->getJson("$path/files/$second")->assertNotFound();
        $this->postJson("/api/v1/core/completion/$project/tests", [
            'type' => 'technical', 'title' => 'Pemeriksaan', 'criteria' => 'Ada bukti', 'result' => 'Lulus',
            'performed_on' => '2026-12-01', 'document_id' => $second, 'passed' => true,
        ], $this->key())->assertUnprocessable();

        $file = EngineeringDocument::findOrFail($second);
        Storage::disk('local')->put($file->storagePath(), '%PDF-tampered');
        $this->getJson("$base/$second")->assertServiceUnavailable();
    }

    public function test_preview_and_archive_apply_current_project_scope_and_document_privileges(): void
    {
        $author = $this->actor('project_leader');
        $path = $this->project($author);
        $id = (int) basename($path);
        $base = "$path/summary";
        $preview = $this->preview($base);
        $file = $this->postJson($base, ['basis' => $preview->headers->get('X-Project-Summary-Basis')], $this->key())->assertCreated()->json('data.id');

        $member = $this->actor('project_member');
        DB::table('engineering_work_members')->insert(['kind' => 'project', 'subject_id' => $id, 'user_id' => $member->id, 'assigned_by' => $author->id, 'created_at' => now()]);
        $this->asUser($member);
        $this->getJson($base)->assertOk()->assertJsonPath('data.can_generate', false);
        $this->preview($base);
        $this->get("$base/$file")->assertOk();
        $this->postJson($base, ['basis' => $preview->headers->get('X-Project-Summary-Basis')], $this->key())->assertForbidden();
        DB::table('engineering_work_members')->where('user_id', $member->id)->update(['revoked_at' => now()]);
        $this->getJson("$base/$file")->assertNotFound();
        $this->getJson("$base/$file/snapshot")->assertNotFound();
        $this->getJson("$base/preview")->assertNotFound();

        $other = $this->actor('project_leader');
        $otherPath = $this->project($other);
        $this->getJson("$otherPath/summary/$file")->assertNotFound();
        $this->getJson("$base/$file")->assertNotFound();

        $this->asUser($this->actor('administrator'));
        $this->getJson($base)->assertOk()->assertJsonPath('data.can_read_pdf', false)
            ->assertJsonPath('data.can_generate', false)->assertJsonPath('data.history.0.id', (int) $file);
        $this->getJson("$base/preview")->assertForbidden();
        $this->getJson("$base/$file")->assertForbidden();
        $this->getJson("$base/$file/snapshot")->assertForbidden();

        $client = $this->actor('client');
        $client->givePermissionTo(['projects.view', 'reports.view', 'documents.manage', 'settings.manage']);
        $this->asUser($client);
        $this->getJson("$base/preview")->assertForbidden();
        $this->getJson('/api/v1/core/project-summary/templates')->assertForbidden();
    }

    public function test_failed_pdf_render_creates_no_archive_and_stale_project_requires_new_preview(): void
    {
        $leader = $this->actor('project_leader');
        $path = $this->project($leader);
        $id = (int) basename($path);
        $base = "$path/summary";
        $first = $this->preview($base);
        DB::table('engineering_projects')->where('id', $id)->increment('version', 1, ['name' => 'Project 工程']);
        $this->postJson($base, ['basis' => $first->headers->get('X-Project-Summary-Basis')], $this->key())->assertConflict();
        $second = $this->preview($base);

        config(['engineering.project_summary_unicode_font' => '/engiboard-fixture/font-not-available.ttf']);
        $this->postJson($base, ['basis' => $second->headers->get('X-Project-Summary-Basis')], $this->key())->assertServiceUnavailable();
        $this->assertDatabaseCount('engineering_documents', 0);
        $this->assertDatabaseMissing('engineering_audit', ['action' => 'project_summary_generated']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true, 'engineering_department_id' => DB::table('engineering_departments')->where('code', 'ENG')->value('id')])->assignRole($role);
    }

    private function asUser(User $user): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function project(User $author): string
    {
        $this->asUser($author);
        $project = $this->seedInitiatedProject([
            'name' => 'Project (saluran) \\ 2027', 'classification' => 'capex', 'budget_year' => 2027, 'location' => 'Area pilot',
            'area_department_id' => $author->engineering_department_id, 'target_date' => '2027-06-01',
            'scope' => str_repeat('Panjang lingkup untuk menguji pergantian halaman. ', 110),
        ]);

        return '/api/v1/core/project/'.$project->id;
    }

    private function preview(string $base): TestResponse
    {
        return $this->get("$base/preview")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Project-Summary-Basis');
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }
}
