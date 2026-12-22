<?php

namespace Tests\Feature\Engineering;

use App\Engineering\ProcurementFollowUpReminders;
use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CoreProcurementFixtures;
use Tests\Support\EngineeringCsrfMiddleware;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class SppTest extends TestCase
{
    use CoreProcurementFixtures, EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Process::fake();
        Storage::fake('local');
    }

    public function test_browser_spp_mutations_require_csrf_and_follow_existing_role_scope(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => EngineeringCsrfMiddleware::class]);
        $ea = $this->actor('engineering_administration');
        $leader = $this->actor('project_leader');
        // The approved RAB is explicitly a fixture while D11/D15 remain open.
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $this->actingAs($ea, 'web');
        $this->withCredentials()->withHeader('Referer', 'http://localhost/');
        $this->withSession(['_token' => 'csrf-fixture-spp']);
        $input = $this->entry($project, $code);
        $key = $this->key();
        $this->postJson('/api/v1/spp', $input, $key)->assertStatus(419);
        $this->assertDatabaseCount('engineering_spps', 0);
        $this->withHeader('X-CSRF-TOKEN', 'csrf-fixture-spp');
        $created = $this->postJson('/api/v1/spp', $input, $key)->assertCreated()->json();
        $this->postJson('/api/v1/spp', $input, $key)->assertExactJson($created);
        $id = $created['data']['id'];
        Auth::forgetGuards();
        $this->actingAs($this->actor('project_leader')->assignRole('client'), 'web');
        $this->getJson('/api/v1/spp/'.$id)->assertNotFound();
        $this->postJson('/api/v1/spp', [...$input, 'number' => 'Denied browser fixture'], $this->key())->assertForbidden();
        $this->assertDatabaseCount('engineering_spps', 1);
    }

    public function test_real_bearer_tokens_use_the_same_spp_scope_and_revoke_immediately(): void
    {
        $ea = $this->actor('engineering_administration');
        $leader = $this->actor('project_leader');
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $token = $ea->createToken('Fixture mobile', ['engineering:api']);
        $this->withToken($token->plainTextToken);
        $input = $this->entry($project, $code);
        $key = $this->key();
        $created = $this->postJson('/api/v1/spp', $input, $key)->assertCreated()->json();
        $this->postJson('/api/v1/spp', $input, $key)->assertExactJson($created);
        $id = $created['data']['id'];
        Auth::forgetGuards();
        $this->withToken($leader->createToken('Fixture scoped', ['engineering:api'])->plainTextToken);
        $this->getJson('/api/v1/spp/'.$id)->assertOk()->assertJsonPath('data.items.0.quantity', $input['items'][0]['quantity']);
        $outsider = $this->actor('project_leader');
        Auth::forgetGuards();
        $this->withToken($outsider->createToken('Fixture outsider', ['engineering:api'])->plainTextToken);
        $this->getJson('/api/v1/spp/'.$id)->assertNotFound();
        $this->getJson('/api/v1/spp?project_id='.$project->id)->assertOk()->assertJsonPath('meta.total', 0);
        $token->accessToken->delete();
        Auth::forgetGuards();
        $this->withToken($token->plainTextToken);
        $this->postJson('/api/v1/spp', $input, $key)->assertUnauthorized();
    }

    public function test_registered_spp_handoff_evidence_enters_analyst_queue_once(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        // This approved snapshot is a test fixture while D11 and D15 are open.
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $this->as($ea);
        $this->getJson("/api/v1/projects/$project->id/spp-budget-lines")->assertOk()->assertJsonPath('data.0.id', $code);
        $input = $this->entry($project, $code);
        $key = $this->key();
        $record = $this->postJson('/api/v1/spp', $input, $key)->assertCreated()->assertJsonPath('data.status', 'registered')->json('data');
        $id = $record['id'];
        $this->postJson('/api/v1/spp', $input, $key)->assertCreated()->assertExactJson(['data' => $record]);
        $this->postJson('/api/v1/spp', [...$input, 'number' => 'SPP 001/ENG'], $this->key())->assertConflict();
        $path = '/api/v1/spp/'.$id;
        $detail = $this->getJson($path)->assertOk()->assertJsonPath('data.item_count', 2)
            ->assertJsonPath('data.procurement_received_date', null)->assertJsonPath('data.items.0.quantity', '2.1250')->json('data');
        $this->assertArrayNotHasKey('total_quantity', $detail);
        $this->as($analyst);
        $this->getJson('/api/v1/procurement/follow-up-queue')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson($path.'/submit-to-procurement', ['version' => 1, 'procurement_received_date' => $this->date(-1), 'document_id' => 9999], $this->key())->assertForbidden();

        $this->as($ea);
        $item = $detail['items'][0]['id'];
        $this->patchJson($path, ['version' => 1, 'items' => [[...$input['items'][0], 'id' => $item, 'quantity' => '3.0000']]], $this->key())
            ->assertOk()->assertJsonPath('data.version', 2);
        $this->assertDatabaseCount('engineering_spp_items', 2);
        $this->getJson($path)->assertOk()->assertJsonPath('data.item_count', 1)->assertJsonPath('data.items.0.id', $item);
        $received = $this->date(-1);
        $handoff = $path.'/submit-to-procurement';
        $this->postJson($handoff, ['version' => 2, 'procurement_received_date' => $received, 'document_id' => 9999], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $document = $this->post('/api/v1/files', [
            'subject_type' => 'spp', 'subject_id' => $id, 'version' => 2,
            'file' => UploadedFile::fake()->createWithContent('handoff.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.version', 3)->json('data.id');
        $second = $this->postJson('/api/v1/spp', [...$input, 'number' => 'SPP 002/ENG'], $this->key())
            ->assertCreated()->json('data.id');
        $foreignDocument = $this->post('/api/v1/files', [
            'subject_type' => 'spp', 'subject_id' => $second, 'version' => 1,
            'file' => UploadedFile::fake()->createWithContent('other.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $command = ['version' => 3, 'procurement_received_date' => $received, 'document_id' => $document];
        $this->postJson($handoff, [...$command, 'document_id' => $foreignDocument], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $this->postJson($handoff, [...$command, 'procurement_received_date' => $this->date(-6)], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('procurement_received_date');
        $handoffKey = $this->key();
        $sent = $this->postJson($handoff, $command, $handoffKey)->assertOk()
            ->assertJsonPath('data.status', 'submitted_to_procurement')->json('data');
        $this->postJson($handoff, $command, $handoffKey)->assertOk()->assertExactJson(['data' => $sent]);
        $this->postJson($handoff, $command, $this->key())->assertConflict();
        $this->patchJson($path, ['version' => 4, 'number' => 'Other'], $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_spp_handoffs', 1);
        $this->assertDatabaseHas('engineering_audit', ['entity' => 'project', 'action' => 'handoff_spp', 'entity_id' => $project->id]);

        $this->as($analyst);
        $this->getJson('/api/v1/procurement/follow-up-queue')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.procurement_received_date', $received);
        $this->get('/api/v1/files/'.$document)->assertOk()->assertDownload('handoff.pdf');
        $this->as($manager);
        $this->getJson('/api/v1/procurement/follow-up-queue')->assertForbidden();
        $this->getJson($path)->assertOk()->assertJsonPath('data.status', 'submitted_to_procurement');
    }

    public function test_spp_requires_approved_project_budget_and_read_scope_does_not_follow_client_role(): void
    {
        $ea = $this->actor('engineering_administration');
        $leader = $this->actor('project_leader');
        $otherLeader = $this->actor('project_leader')->assignRole('client');
        [$project, $code] = $this->budget($leader, $otherLeader, 'approved');
        [$pending, $pendingCode] = $this->budget($leader, $otherLeader, 'pending_approval');
        $this->as($ea);
        $this->getJson("/api/v1/projects/$pending->id/spp-budget-lines")->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson('/api/v1/spp', $this->entry($pending, $pendingCode), $this->key())->assertUnprocessable()->assertJsonValidationErrors('items.0.budget_line_id');
        $this->postJson('/api/v1/spp', $this->entry($project, $pendingCode), $this->key())->assertUnprocessable()->assertJsonValidationErrors('items.0.budget_line_id');
        $input = $this->entry($project, $code);
        $this->postJson('/api/v1/spp', [...$input, 'items' => []], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/spp', [...$input, 'items' => [[...$input['items'][0], 'quantity' => '0']]], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/spp', [...$input, 'items' => [[...$input['items'][0], 'onsite_date' => $this->date(-5)]]], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/spp', [...$input, 'items' => [$input['items'][0], [...$input['items'][1], 'budget_line_id' => $pendingCode]]], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items.1.budget_line_id');
        $this->assertDatabaseCount('engineering_spps', 0);
        $this->assertDatabaseCount('engineering_spp_items', 0);
        $id = $this->postJson('/api/v1/spp', $input, $this->key())->assertCreated()->json('data.id');
        $this->as($leader);
        $this->getJson('/api/v1/spp/'.$id)->assertOk();
        $this->postJson('/api/v1/spp', $input, $this->key())->assertForbidden();
        $this->as($otherLeader);
        $this->getJson("/api/v1/projects/$project->id")->assertOk();
        $this->getJson('/api/v1/spp/'.$id)->assertNotFound();
        $this->getJson('/api/v1/spp?project_id='.$project->id)->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_corrections_preserve_original_handoff_and_immutable_versions(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $leader = $this->actor('project_leader');
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $this->as($ea);
        [$path, $original, $handoff] = $this->handedOff($project, $code);
        $draft = $this->postJson('/api/v1/spp', [...$original, 'number' => 'SPP draft'], $this->key())->assertCreated()->json('data.id');
        $foreignProof = $this->upload($draft, 1);
        $proof = $this->upload(basename($path), 3);
        $first = $this->getJson($path)->assertOk()->assertJsonPath('data.version', 4)->json('data.items.0.id');
        $items = [[...$original['items'][0], 'id' => $first, 'name' => 'Material koreksi', 'quantity' => '4.1250']];
        $command = ['version' => 4, 'reason' => 'Konfirmasi kebutuhan lapangan', 'document_id' => $proof, 'items' => $items];
        $this->postJson('/api/v1/spp/'.$draft.'/corrections', $command, $this->key())->assertConflict();

        $this->as($analyst);
        $this->postJson($path.'/corrections', $command, $this->key())->assertForbidden();
        $this->as($ea);
        $this->postJson($path.'/corrections', [...$command, 'version' => 3], $this->key())->assertConflict();
        foreach ([$handoff, $foreignProof] as $invalidProof) {
            $this->postJson($path.'/corrections', [...$command, 'document_id' => $invalidProof], $this->key())
                ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        }
        $this->postJson($path.'/corrections', [...$command, 'spp_date' => $this->date(0)], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('spp_date');
        $this->postJson($path.'/corrections', [...$command, 'items' => null], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson($path.'/corrections', [...$command, 'items' => [...$items, [...$items[0], 'id' => 999999]]], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('items.1.id');
        $this->postJson($path.'/corrections', ['version' => 4, 'reason' => 'Tanpa perubahan', 'document_id' => $proof], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->getJson($path)->assertOk()->assertJsonPath('data.items.0.quantity', '2.1250')->assertJsonPath('data.version', 4);
        $key = $this->key();
        $response = $this->postJson($path.'/corrections', $command, $key)->assertCreated()->assertJsonPath('data.version', 5)->json();
        $this->postJson($path.'/corrections', $command, $key)->assertCreated()->assertExactJson($response);
        $this->postJson($path.'/corrections', ['version' => 5, 'reason' => 'Pembetulan nomor', 'document_id' => $proof, 'number' => 'SPP baru'], $this->key())
            ->assertCreated()->assertJsonPath('data.version', 6);
        $this->assertDatabaseCount('engineering_spp_handoffs', 1);
        $this->assertDatabaseCount('engineering_spp_corrections', 2);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'correct_spp', 'entity_id' => $project->id]);
        $this->getJson($path)->assertOk()->assertJsonPath('data.handoff_document_id', $handoff)
            ->assertJsonPath('data.procurement_received_date', $this->date(-1))
            ->assertJsonPath('data.items.0.id', $first)->assertJsonCount(1, 'data.items');
        $this->as($leader);
        $this->getJson($path.'/corrections?per_page=1&page=2')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.recorded_by.id', (string) $ea->id)->assertJsonPath('data.0.document_id', $proof)
            ->assertJsonPath('data.0.before.number', $original['number'])->assertJsonPath('data.0.before.items.1.name', 'Jasa')
            ->assertJsonPath('data.0.after.number', $original['number'])->assertJsonPath('data.0.after.items.0.id', $first)
            ->assertJsonPath('data.0.after.items.0.quantity', '4.1250')->assertJsonCount(1, 'data.0.after.items');
        $this->as($this->actor('project_leader'));
        $this->getJson($path.'/corrections')->assertNotFound();
    }

    public function test_analyst_appends_follow_up_with_scoped_item_and_evidence(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        [$project, $code] = $this->budget($this->actor('project_leader'), $this->actor('client'), 'approved');
        $this->as($ea);
        [$path, $original] = $this->handedOff($project, $code);
        $draft = $this->postJson('/api/v1/spp', [...$original, 'number' => 'SPP draft'], $this->key())->assertCreated()->json('data.id');
        $foreignProof = $this->upload($draft, 1);
        $otherItem = $this->getJson('/api/v1/spp/'.$draft)->assertOk()->json('data.items.0.id');
        $item = $this->getJson($path)->assertOk()->json('data.items.1.id');
        $log = ['followed_up_on' => $this->date(0), 'method' => 'Telepon', 'result' => 'Dokumen diterima'];
        $this->getJson($path.'/follow-ups')->assertForbidden();
        $this->postJson($path.'/follow-ups', $log, $this->key())->assertForbidden();

        $this->as($analyst);
        $this->postJson('/api/v1/spp/'.$draft.'/follow-ups', $log, $this->key())->assertConflict();
        $this->post('/api/v1/files', [
            'subject_type' => 'spp', 'subject_id' => $draft, 'version' => 2,
            'file' => UploadedFile::fake()->createWithContent('evidence.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertForbidden();
        $proof = $this->upload(basename($path), 3);
        $this->postJson($path.'/follow-ups', [...$log, 'spp_item_id' => $otherItem], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('spp_item_id');
        $this->postJson($path.'/follow-ups', [...$log, 'document_id' => $foreignProof], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $this->postJson($path.'/follow-ups', [...$log, 'followed_up_on' => $this->date(-2)], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('followed_up_on');
        $this->postJson($path.'/follow-ups', [...$log, 'next_follow_up_date' => $this->date(-1)], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('next_follow_up_date');
        $command = [...$log, 'spp_item_id' => $item, 'contact' => 'Kontak Procurement', 'external_status' => 'Dalam proses',
            'issue' => 'Menunggu penawaran', 'expected_po_date' => $this->date(4), 'next_follow_up_date' => $this->date(2), 'document_id' => $proof];
        $key = $this->key();
        $entry = $this->postJson($path.'/follow-ups', $command, $key)->assertCreated()->json();
        $this->postJson($path.'/follow-ups', $command, $key)->assertCreated()->assertExactJson($entry);
        $this->postJson($path.'/follow-ups', [...$command, 'result' => 'Different'], $key)->assertConflict();
        $this->postJson($path.'/follow-ups', [...$log, 'followed_up_on' => $this->date(-1)], $this->key())->assertCreated();
        $this->getJson($path)->assertOk()->assertJsonPath('data.version', 4);

        $this->as($ea);
        $this->postJson($path.'/corrections', [
            'version' => 4, 'reason' => 'Jasa dihapus dengan bukti',
            'document_id' => $proof, 'items' => [[...$original['items'][0], 'id' => $this->getJson($path)->json('data.items.0.id')]],
        ], $this->key())->assertCreated();
        $this->as($analyst);
        $this->postJson($path.'/follow-ups', $command, $this->key())->assertUnprocessable()->assertJsonValidationErrors('spp_item_id');
        $this->getJson($path.'/follow-ups?per_page=1')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.spp_item_id', $item)->assertJsonPath('data.0.item_name', 'Jasa')
            ->assertJsonPath('data.0.recorded_by.id', (string) $analyst->id)->assertJsonPath('data.0.document_id', $proof)
            ->assertJsonPath('data.0.expected_po_date', $this->date(4))->assertJsonPath('data.0.external_status', 'Dalam proses');
        $this->getJson($path.'/follow-ups?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.spp_item_id', null);
        $this->getJson('/api/v1/procurement/follow-up-queue')->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertDatabaseCount('engineering_procurement_follow_ups', 2);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'record_procurement_follow_up', 'entity_id' => $project->id]);
    }

    public function test_spp_cancellation_is_versioned_scoped_and_preserves_history(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        [$project, $code] = $this->budget($this->actor('project_leader'), $this->actor('client'), 'approved');
        $this->as($ea);
        [$path, $original, $handoff] = $this->handedOff($project, $code);
        $proof = $this->upload(basename($path), 3);
        $command = ['version' => 4, 'reason' => 'Kebutuhan dibatalkan di lapangan', 'document_id' => $proof];
        $this->as($analyst);
        $log = ['followed_up_on' => $this->date(0), 'method' => 'Telepon', 'result' => 'Permintaan dibatalkan'];
        $this->postJson($path.'/follow-ups', $log, $this->key())->assertCreated();
        $this->postJson($path.'/cancel', $command, $this->key())->assertForbidden();
        $this->as($ea);
        $this->postJson($path.'/cancel', [...$command, 'version' => 3], $this->key())->assertConflict();
        $this->postJson($path.'/cancel', [...$command, 'document_id' => $handoff], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $this->postJson($path.'/cancel', [...$command, 'reason' => ''], $this->key())->assertUnprocessable();
        $key = $this->key();
        $saved = $this->postJson($path.'/cancel', $command, $key)->assertOk()->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.version', 5)->json();
        $this->postJson($path.'/cancel', $command, $key)->assertOk()->assertExactJson($saved);
        $this->postJson($path.'/cancel', [...$command, 'version' => 5], $this->key())->assertConflict();
        $this->getJson($path)->assertOk()->assertJsonPath('data.handoff_document_id', $handoff)
            ->assertJsonPath('data.cancellation.document_id', $proof)
            ->assertJsonPath('data.cancellation.recorded_by.id', (string) $ea->id)
            ->assertJsonPath('data.cancellation.previous_status', 'submitted_to_procurement')
            ->assertJsonPath('data.items.0.outstanding_quantity', '0.0000')
            ->assertJsonPath('data.items.0.fulfillment_status', null)->assertJsonCount(2, 'data.items');
        $this->getJson('/api/v1/spp?status=cancelled')->assertOk()->assertJsonPath('meta.total', 1);
        $this->patchJson($path, ['version' => 5, 'number' => 'Diubah'], $this->key())->assertConflict();
        $this->postJson($path.'/corrections', [...$command, 'version' => 5, 'number' => 'Diubah'], $this->key())->assertConflict();
        $this->getJson('/api/v1/files/'.$proof)->assertOk();
        $this->as($this->actor('project_leader'));
        $this->getJson($path)->assertNotFound();
        $this->getJson('/api/v1/files/'.$proof)->assertNotFound();
        $this->as($analyst);
        $this->getJson('/api/v1/procurement/follow-up-queue')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson($path.'/follow-ups')->assertOk()->assertJsonPath('data.0.result', $log['result']);
        $this->postJson($path.'/follow-ups', $log, $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_spp_cancellations', 1);
        $this->assertDatabaseCount('engineering_spp_items', 2);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'cancel_spp', 'entity_id' => $project->id]);

        $this->as($ea);
        $id = $this->postJson('/api/v1/spp', [...$original, 'number' => 'SPP draft'], $this->key())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/spp/$id/cancel", [...$command, 'version' => 1], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('document_id');
        $draftProof = $this->upload($id, 1);
        $this->postJson("/api/v1/spp/$id/cancel", [...$command, 'version' => 2, 'document_id' => $draftProof], $this->key())->assertOk();
    }

    public function test_split_manual_po_fulfills_only_allocated_spp_quantities(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $first = $this->coreOrder($f, ['lines' => [['quantity' => '6', 'allocations' => [['quantity' => '6']]]]]);
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.ordered', '6.0000')->assertJsonPath('data.spp_items.0.remaining', '4.0000');
        $second = $this->coreOrder($f, ['number' => 'PO-002', 'lines' => [['quantity' => '4', 'allocations' => [['quantity' => '4']]]]]);
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.remaining', '0.0000')->assertJsonPath('data.actual_idr', '1000');
        $this->coreDecision($f, $first, 'cancel', 2)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.spp_items.0.ordered', '4.0000')->assertJsonPath('data.orders.0.id', $second);
    }

    public function test_manual_po_rejects_invalid_lines_without_partial_writes(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $this->coreAs($f['analyst']);
        foreach ([
            ['lines' => [['unit' => 'BOX']]],
            ['lines' => [['quantity' => '5']]],
            ['lines' => [['allocations' => [['quantity' => '4']]]]],
            ['lines' => [['allocations' => [['spp_item_id' => 999999]]]]],
        ] as $changes) {
            $this->postJson($f['path'].'/orders', array_replace_recursive($f['input'], $changes), $this->coreKey())->assertUnprocessable();
        }
        $this->assertDatabaseCount('engineering_manual_orders', 0);
        $this->assertDatabaseCount('engineering_cost_entries', 0);
    }

    public function test_receipt_rolls_back_when_audit_insert_fails(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $this->coreAs($f['member']);
        $armed = true;
        DB::listen(function ($query) use (&$armed) {
            if ($armed && str_starts_with($query->sql, 'insert into `engineering_audit`')) {
                $armed = false;
                throw new \RuntimeException('Injected receipt audit failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->postJson($f['path']."/orders/$order/receipts", $this->coreMovementInput($f, '2'), $this->coreKey());
            $this->fail('Expected injected failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Injected receipt audit failure', $e->getMessage());
        }
        $armed = false;
        $this->withExceptionHandling();
        $this->assertDatabaseCount('engineering_manual_receipts', 0);
        $this->coreRead($f)->assertJsonPath('data.actual_idr', '1000')->assertJsonPath('data.orders.0.lines.0.received', '0.0000');
        $this->assertDatabaseHas('engineering_documents', ['id' => $f['proof']]);
    }

    public function test_manual_receipts_affect_only_verified_quantities_for_their_project(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $other = $this->coreProcurement();
        $first = $this->coreOrder($f);
        $this->coreOrder($other);
        $receipt = $this->coreMovement($f, $first, $this->coreMovementInput($f, '7'));
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.received', '0.0000');
        $this->coreVerify($f, $first, $receipt)->assertOk();
        $return = $this->coreMovement($f, $first, $this->coreMovementInput($f, '2', 'return', 'RET1'));
        $this->coreVerify($f, $first, $return)->assertOk();
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.received', '5.0000')->assertJsonPath('data.actual_idr', '1000');
        $this->coreRead($other)->assertJsonPath('data.orders.0.lines.0.received', '0.0000');
    }

    public function test_manual_receipt_rechecks_assignment_chronology_and_return_balance(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $input = $this->coreMovementInput($f, '2');
        $this->coreAs($this->coreActor('project_member'));
        $this->postJson($f['path']."/orders/$order/receipts", $input, $this->coreKey())->assertNotFound();
        $this->coreAs($f['member']);
        $this->postJson($f['path']."/orders/$order/receipts", [...$input, 'occurred_on' => '2026-12-01'], $this->coreKey())->assertUnprocessable();
        $ret = $this->coreMovement($f, $order, $this->coreMovementInput($f, '2', 'return', 'RET1'));
        $this->coreVerify($f, $order, $ret)->assertConflict();
        $receipt = $this->coreMovement($f, $order, $input);
        $this->coreAs($f['member']);
        $this->postJson($f['path']."/orders/$order/receipts/$receipt/decision", ['action' => 'verify', 'reason' => 'Self verification'], $this->coreKey())->assertForbidden();
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->coreVerify($f, $order, $ret)->assertConflict(); // Same day, return was recorded first.
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.received', '2.0000');
    }

    public function test_legacy_eta_is_disabled_and_manual_order_history_is_versioned(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f, approve: false);
        $this->coreDecision($f, $order, 'return', 1)->assertOk();
        $this->coreAs($f['analyst']);
        $this->patchJson($f['path']."/orders/$order", [...$f['input'], 'version' => 1], $this->coreKey())->assertConflict();
        $this->patchJson($f['path']."/orders/$order", [...$f['input'], 'version' => 2], $this->coreKey())->assertOk();
        $this->coreDecision($f, $order, 'approve', 3)->assertOk();
        $this->getJson($f['path']."/orders/$order/history")->assertOk()->assertJsonPath('meta.total', 4);
        $this->postJson("/api/v1/purchase-orders/$order/delivery", [], $this->coreKey())->assertServiceUnavailable();
        $this->getJson($f['work'].'/delivery-allocations')->assertStatus(404);
        $this->getJson('/api/v1/projects/'.$f['project'].'/delivery-allocations')->assertServiceUnavailable();
    }

    public function test_disabled_delivery_reminders_do_not_mix_with_manual_receipt_balances(): void
    {
        $this->configureCoreWork();
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f);
        $receipt = $this->coreMovement($f, $order, $this->coreMovementInput($f, '3'));
        $this->coreVerify($f, $order, $receipt)->assertOk();
        $this->artisan('engineering:notifications:delivery-due')->assertSuccessful();
        $this->coreRead($f)->assertJsonPath('data.orders.0.lines.0.remaining', '7.0000')->assertJsonPath('data.actual_idr', '1000');
        $this->getJson('/api/v1/projects/'.$f['project'].'/delivery-allocations')->assertServiceUnavailable();
    }

    public function test_legacy_handoff_is_not_mixed_with_core_aging_and_manual_po_is_disabled(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $leader = $this->actor('project_leader');
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $project->update(['name' => 'Legacy-only fixture']);
        $this->as($ea);
        [$path] = $this->handedOff($project, $code);
        $items = $this->getJson($path)->json('data.items');
        $this->as($analyst);
        $po = $this->order([$this->line('meter', '2.1250', '5.0000', [$this->allocation($items[0]['id'], 3, '2.1250', '5.0000')])]);
        $this->po($po)->assertStatus(503);
        $report = '/api/v1/reports/procurement-aging';
        $this->getJson('/api/v1/reports')->assertOk()->assertJsonPath('data.0.key', 'procurement_aging');
        $this->getJson($report)->assertOk()->assertJsonPath('meta.total', 0)->assertJsonPath('data', []);
        $this->getJson($report.'?follow_up=due')->assertUnprocessable();
        $this->getJson($report.'?received_from='.$this->date(0).'&received_through='.$this->date(-1))->assertUnprocessable()->assertJsonValidationErrors('received_through');
        $export = $this->get($report.'/export')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->streamedContent();
        $this->assertStringNotContainsString('Legacy-only fixture', $export);
        $this->as($leader);
        $this->getJson($report)->assertForbidden();
        $this->get($report.'/export')->assertForbidden();
    }

    public function test_due_procurement_follow_up_notifications_are_scoped_deduplicated_and_readable(): void
    {
        $ea = $this->actor('engineering_administration');
        $analyst = $this->actor('engineering_analyst');
        $secondAnalyst = $this->actor('engineering_analyst');
        $leader = $this->actor('project_leader');
        [$project, $code] = $this->budget($leader, $this->actor('client'), 'approved');
        $this->as($ea);
        [$path] = $this->handedOff($project, $code);
        $sppId = (int) basename($path);
        DB::table('engineering_procurement_follow_ups')->insert([
            'spp_id' => $sppId, 'recorded_by' => $analyst->id, 'followed_up_on' => $this->date(-1),
            'method' => 'email', 'result' => 'Menunggu konfirmasi', 'next_follow_up_date' => $this->date(0),
            'created_at' => now(),
        ]);

        $reminders = app(ProcurementFollowUpReminders::class);
        config(['engineering.workflow_enabled' => false]);
        $this->assertSame(0, $reminders->sendDue());
        config(['engineering.workflow_enabled' => true]);
        $this->assertSame(2, $reminders->sendDue());
        $this->assertSame(0, $reminders->sendDue());
        $this->assertDatabaseCount('engineering_notifications', 2);
        $this->artisan('engineering:notifications:procurement-follow-ups')->assertExitCode(0);
        $this->assertDatabaseCount('engineering_notifications', 2);

        $this->as($analyst);
        $notice = $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.type', 'procurement_follow_up_due')
            ->assertJsonPath('data.0.spp_id', (string) $sppId)->assertJsonPath('data.0.number', 'spp   001/eng')
            ->json('data.0.id');
        $readKey = $this->key();
        $read = $this->postJson('/api/v1/notifications/'.$notice.'/read', [], $readKey)->assertOk()->assertJsonPath('data.id', $notice)->json();
        $this->postJson('/api/v1/notifications/'.$notice.'/read', [], $readKey)->assertOk()->assertExactJson($read);
        $this->postJson('/api/v1/notifications/'.$notice.'/read', [], $this->key())->assertOk()->assertExactJson($read);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 0)
            ->assertJsonStructure(['data' => [['read_at']]]);

        $this->as($secondAnalyst);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 1);
        $this->postJson('/api/v1/notifications/'.$notice.'/read', [], $this->key())->assertNotFound();
        $this->as($leader);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 0)->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/notifications/'.$notice.'/read', [], $this->key())->assertNotFound();

        $this->as($analyst);
        $this->postJson($path.'/follow-ups', [
            'followed_up_on' => $this->date(0), 'method' => 'email', 'result' => 'Jadwal diperbarui',
            'next_follow_up_date' => $this->date(2),
        ], $this->key())->assertCreated();
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 0)->assertJsonCount(0, 'data');
        $this->as($secondAnalyst);
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('meta.unread_count', 0)->assertJsonCount(0, 'data');
    }

    private function po(array $order, array $headers = [])
    {
        return $this->post('/api/v1/purchase-orders', [
            'order' => json_encode($order, JSON_THROW_ON_ERROR),
            'file' => UploadedFile::fake()->createWithContent('po-fixture.pdf', '%PDF-1.4 fixture'),
        ], $headers + $this->key() + ['Accept' => 'application/json']);
    }

    private function order(array $lines): array
    {
        return [
            'issuer' => 'Penerbit fixture', 'number' => 'po 001', 'issued_on' => $this->date(0),
            'vendor' => 'Vendor fixture', 'currency' => 'IDR', 'lines' => $lines,
        ];
    }

    private function line(string $unit, string $quantity, string $documentAmount, array $allocations): array
    {
        return [
            'description' => 'Baris fixture', 'unit' => $unit,
            'quantity' => $quantity, 'document_amount' => $documentAmount, 'allocations' => $allocations,
        ];
    }

    private function allocation(string $itemId, int $version, string $quantity, string $documentAmount): array
    {
        return [
            'spp_item_id' => $itemId, 'spp_version' => $version,
            'quantity' => $quantity, 'document_amount' => $documentAmount,
        ];
    }

    private function handedOff(EngineeringProject $project, string $code): array
    {
        $original = $this->entry($project, $code);
        $id = $this->postJson('/api/v1/spp', $original, $this->key())->assertCreated()->json('data.id');
        $path = '/api/v1/spp/'.$id;
        $proof = $this->upload($id, 1);
        $this->postJson($path.'/submit-to-procurement', [
            'version' => 2, 'procurement_received_date' => $this->date(-1), 'document_id' => $proof,
        ], $this->key())->assertOk()->assertJsonPath('data.version', 3);

        return [$path, $original, $proof];
    }

    private function upload(string $id, int $version): string
    {
        return $this->post('/api/v1/files', [
            'subject_type' => 'spp', 'subject_id' => $id, 'version' => $version,
            'file' => UploadedFile::fake()->createWithContent('evidence.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function date(int $offset): string
    {
        return now('Asia/Jakarta')->addDays($offset)->toDateString();
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function entry(EngineeringProject $project, string $code): array
    {
        $item = ['budget_line_id' => $code, 'name' => 'Material', 'quantity' => '2.1250', 'unit' => 'meter', 'onsite_date' => $this->date(5)];

        return [
            'project_id' => (string) $project->id, 'number' => 'spp   001/eng', 'spp_date' => $this->date(-4),
            'items' => [$item, [...$item, 'name' => 'Jasa', 'quantity' => '1.0000', 'unit' => 'paket']],
        ];
    }

    private function budget(User $leader, User $client, string $status): array
    {
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture', 'request_date' => $this->date(-8), 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Plant', 'priority' => 'normal', 'required_date' => $this->date(10), 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => $this->date(10), 'status' => 'planning',
        ]);
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Fixture']);
        DB::table('engineering_funding_years')->insertOrIgnore(['year' => 2027, 'created_at' => now()]);
        $year = DB::table('engineering_funding_years')->where('year', 2027)->value('id');
        $line = DB::table('engineering_budget_lines')->insertGetId(['project_id' => $project->id, 'funding_year_id' => $year, 'code' => 'A01']);
        $revision = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $project->id, 'number' => 1, 'status' => $status]);
        DB::table('engineering_budget_items')->insert([
            'budget_revision_id' => $revision, 'budget_line_id' => $line, 'wbs_id' => $wbs->id, 'description' => 'Material',
            'unit' => 'meter', 'category' => 'Material', 'classification' => 'capex', 'quantity' => '5.0000',
            'unit_price' => '100.00', 'amount' => '500.00', 'version' => 1,
        ]);

        return [$project, (string) $line];
    }
}
