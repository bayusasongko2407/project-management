<?php

namespace Tests\Support;

use App\Engineering\PoCostLedger;
use App\Engineering\RecordOfficialPurchaseOrder;
use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringSpp;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

trait PoCostFixtures
{
    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $actor): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($actor, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function summary(array $f)
    {
        $this->as($f['manager']);

        return $this->getJson('/api/v1/projects/'.$f['project']->id.'/cost-summary?year=2026');
    }

    private function terms(array $f, string $amount = '120', string $rate = '1'): array
    {
        return ['rate' => $rate, 'allocations' => [['id' => (string) $f['allocation'], 'gross' => $amount, 'discount' => '0', 'extra' => '0', 'vat' => '0', 'vat_noncreditable' => false]]];
    }

    // Historical facts are built through the real ledger services. The public PO
    // API remains Disabled under D39; no application middleware is bypassed.
    private function propose(array $f, string $amount = '120', int $version = 1): array
    {
        $file = UploadedFile::fake()->createWithContent('cost-fixture.pdf', '%PDF-1.4 fixture');

        return PoCostLedger::propose($f['analyst'], (int) $f['po'], ['version' => $version, 'reason' => 'Labelled cost fixture', 'terms' => $this->terms($f, $amount)], $file, hash_file('sha256', $file->getRealPath()));
    }

    private function decide(array $f, int $version, string $decision = 'approve'): array
    {
        return PoCostLedger::decide($f['manager'], (int) $f['po'], ['version' => $version, 'decision' => $decision, 'reason' => 'Manager cost fixture']);
    }

    private function cancel(array $f, int $version): array
    {
        $file = UploadedFile::fake()->createWithContent('cancel-fixture.pdf', '%PDF-1.4 fixture');

        return PoCostLedger::cancel($f['manager'], (int) $f['po'], ['version' => $version, 'reason' => 'Cancellation fixture'], $file, hash_file('sha256', $file->getRealPath()));
    }

    private function fixture(string $currency = 'IDR', int $budgetYear = 2026, bool $approveSpp = true): array
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $manager = $this->actor('engineering_manager');
        $analyst = $this->actor('engineering_analyst');
        $ea = $this->actor('engineering_administration');
        $member = $this->actor('project_member');
        $request = EngineeringRequest::create(['number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Fixture', 'title' => 'Ledger fixture', 'request_date' => '2026-12-01', 'background' => 'Fixture', 'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Fixture', 'priority' => 'normal', 'required_date' => '2027-01-01', 'status' => 'approved']);
        $project = EngineeringProject::create(['code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id, 'leader_id' => $leader->id, 'name' => 'Ledger fixture', 'department' => 'Fixture', 'location' => 'Fixture', 'classification' => 'capex', 'target_date' => '2027-01-01', 'status' => 'planning']);
        DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Fixture']);
        $year = DB::table('engineering_funding_years')->insertGetId(['year' => $budgetYear, 'cap_amount' => '1000', 'created_at' => now()]);
        $line = DB::table('engineering_budget_lines')->insertGetId(['project_id' => $project->id, 'funding_year_id' => $year, 'code' => 'F01']);
        // Approved budget/allocation fixture; no production approval is forged by migrations.
        $revision = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $project->id, 'number' => 1, 'status' => 'approved', 'created_by' => $leader->id]);
        $budgetItem = DB::table('engineering_budget_items')->insertGetId(['budget_revision_id' => $revision, 'budget_line_id' => $line, 'wbs_id' => $wbs->id, 'description' => 'Labelled budget fixture', 'unit' => 'unit', 'category' => 'Fixture', 'classification' => 'capex', 'quantity' => '10', 'unit_price' => '50', 'amount' => '500', 'version' => 1]);
        DB::table('engineering_budget_allocations')->insert(['project_id' => $project->id, 'funding_year_id' => $year, 'budget_revision_id' => $revision, 'amount' => '500']);
        $spp = EngineeringSpp::create(['project_id' => $project->id, 'created_by' => $ea->id, 'number' => 'SPP fixture', 'number_key' => hash('sha256', (string) Str::uuid()), 'spp_date' => '2026-12-01', 'status' => 'submitted_to_procurement', 'version' => 1]);
        $item = DB::table('engineering_spp_items')->insertGetId(['spp_id' => $spp->id, 'budget_line_id' => $line, 'approved_budget_item_id' => $budgetItem, 'line_no' => 1, 'name' => 'Fixture', 'quantity' => '2', 'unit' => 'unit', 'onsite_date' => '2027-01-01', 'estimate_unit_price' => '50', 'active' => true]);
        $order = ['issuer' => 'Fixture', 'number' => (string) Str::uuid(), 'issued_on' => '2026-12-14', 'vendor' => 'Fixture', 'currency' => $currency, 'lines' => [['description' => 'Fixture', 'unit' => 'unit', 'quantity' => '2', 'document_amount' => '120', 'allocations' => [['spp_item_id' => $item, 'spp_version' => 1, 'quantity' => '2', 'document_amount' => '120']]]]];
        $file = UploadedFile::fake()->createWithContent('original-fixture.pdf', '%PDF-1.4 fixture');
        $po = DB::transaction(fn () => app(RecordOfficialPurchaseOrder::class)->record($analyst, $order, $file, hash_file('sha256', $file->getRealPath())));
        $allocation = DB::table('engineering_po_allocations as a')->join('engineering_po_lines as l', 'l.id', 'a.po_line_id')->where('l.purchase_order_id', $po)->value('a.id');
        if ($approveSpp) {
            PoCostLedger::approveSpp($manager, (int) $spp->id, 2, 'Labelled SPP approval fixture');
        }

        return compact('project', 'leader', 'manager', 'analyst', 'ea', 'member', 'spp', 'item', 'po', 'allocation');
    }
}
