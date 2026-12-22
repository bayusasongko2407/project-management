<?php

namespace Tests\Support;

use App\Engineering\Organization;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

trait CoreProcurementFixtures
{
    use CoreWorkFixtures;

    private function coreProcurement(bool $approveSpp = true): array
    {
        $manager = $this->coreActor('engineering_manager');
        $leader = $this->coreActor('project_leader');
        $member = $this->coreActor('project_member');
        $analyst = $this->coreActor('engineering_analyst');
        $recorder = $this->coreActor('engineering_administration');
        $this->coreAs($manager);
        $project = $this->postJson('/api/v1/core/project', ['name' => 'Procurement fixture', 'leader_id' => $leader->id,
            'budget_year' => 2027, 'classification' => 'capex', 'location' => 'Plant', 'target_date' => '2027-03-01',
            'area_department_id' => Organization::setting('default_department_id')], $this->coreKey())->assertCreated()->json('data.id');
        $work = "/api/v1/core/project/$project";
        $this->postJson("$work/actions/approve", ['version' => 1], $this->coreKey())->assertOk();
        $this->coreAs($leader);
        foreach ([$member] as $actor) {
            $version = DB::table('engineering_projects')->where('id', $project)->value('version');
            $this->postJson("$work/members", ['version' => $version, 'user_id' => $actor->id, 'active' => true, 'reason' => 'Fixture member'], $this->coreKey())->assertOk();
        }
        $proof = $this->post("$work/files", ['version' => DB::table('engineering_projects')->where('id', $project)->value('version'),
            'purpose' => 'operation', 'reason' => 'Official document fixture', 'file' => UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\n%%EOF\n")], $this->coreKey() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $materials = "/api/v1/core/materials/$project";
        $path = "/api/v1/core/procurement/$project";
        $item = $this->postJson("$materials/items", ['year' => 2027, 'code' => 'M-001', 'description' => 'Bearing', 'required_date' => '2027-03-01', 'priority' => 'normal', 'quantity' => '10', 'unit' => 'PCS', 'reason' => 'Fixture RAB'], $this->coreKey())->assertCreated()->json('data');
        $this->coreAs($recorder);
        $spp = $this->postJson("$materials/spp", ['number' => 'SPP-001', 'document_date' => '2026-12-01', 'reason' => 'Official SPP',
            'items' => [['item_id' => $item['id'], 'item_version_id' => $item['version_id'], 'quantity' => '10']]], $this->coreKey())->assertCreated()->json('data.id');
        $this->coreAs($manager);
        $detail = $this->getJson("$materials/spp/$spp")->assertOk()->json('data');
        if ($approveSpp) {
            $this->postJson("$materials/spp/$spp/action", ['version' => 1, 'action' => 'approve', 'content_hash' => $detail['content_hash'], 'reason' => 'Approved SPP'], $this->coreKey())->assertOk();
        }
        $sppItem = $detail['lines'][0]['id'];
        $input = ['number' => 'PO-001', 'ordered_on' => '2026-12-02', 'vendor' => 'Fixture vendor', 'currency' => 'IDR', 'rate' => '1', 'evidence_id' => $proof, 'reason' => 'Official PO',
            'lines' => [['reference' => '1', 'description' => 'Bearing', 'unit' => 'PCS', 'quantity' => '10', 'unit_price' => '100', 'allocations' => [['spp_item_id' => $sppItem, 'quantity' => '10']]]]];

        return compact('project', 'manager', 'leader', 'member', 'analyst', 'recorder', 'proof', 'item', 'spp', 'sppItem', 'path', 'materials', 'input', 'work');
    }

    private function coreOrder(array $f, array $changes = [], bool $approve = true): int
    {
        $this->coreAs($f['analyst']);
        $order = $this->postJson($f['path'].'/orders', array_replace_recursive($f['input'], $changes), $this->coreKey())->assertCreated()->json('data.id');
        if ($approve) {
            $this->coreDecision($f, $order, 'approve', 1)->assertOk();
        }

        return (int) $order;
    }

    private function coreDecision(array $f, int $order, string $action, int $version, ?array $key = null)
    {
        $this->coreAs($f['manager']);

        return $this->postJson($f['path']."/orders/$order/decision", ['action' => $action, 'version' => $version, 'reason' => 'Manager decision'], $key ?? $this->coreKey());
    }

    private function coreMovementInput(array $f, string $quantity, string $kind = 'receipt', string $reference = 'R1'): array
    {
        return ['line' => 0, 'kind' => $kind, 'quantity' => $quantity, 'reference' => $reference, 'evidence_id' => $f['proof'], 'occurred_on' => '2026-12-03', 'reason' => 'Movement evidence'];
    }

    private function coreMovement(array $f, int $order, array $input): int
    {
        $this->coreAs($f['member']);

        return (int) $this->postJson($f['path']."/orders/$order/receipts", $input, $this->coreKey())->assertCreated()->json('data.id');
    }

    private function coreVerify(array $f, int $order, int $movement, string $action = 'verify', ?array $key = null)
    {
        $this->coreAs($f['leader']);

        return $this->postJson($f['path']."/orders/$order/receipts/$movement/decision", ['action' => $action, 'reason' => 'Independent verification'], $key ?? $this->coreKey());
    }

    private function coreRead(array $f)
    {
        $this->coreAs($f['manager']);

        return $this->getJson($f['path'])->assertOk();
    }
}
