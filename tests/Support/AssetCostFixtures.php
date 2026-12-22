<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait AssetCostFixtures
{
    private function assetsFixture(bool $approvedPo = true, bool $technical = true): array
    {
        $f = $this->fixture();
        $this->assertSame(2, $this->propose($f)['version']);
        if ($approvedPo) {
            $this->assertSame('approved', $this->decide($f, 2)['status']);
        }
        $this->as($f['leader']);
        $this->postJson('/api/v1/projects/'.$f['project']->id.'/asset-impact', ['version' => 0, 'status' => 'applicable'], $this->key())->assertOk();
        $f['officer'] = $this->assignedAssetOfficer($f);
        $f['verifier'] = $this->assignedAssetOfficer($f);
        $f += $this->createAsset($f, $technical);
        $f['event'] = DB::table('engineering_po_cost_events')->where('action', 'approve')->value('id') ?? 999999;

        return $f;
    }

    private function assignedAssetOfficer(array $f): User
    {
        $officer = $this->actor('engineering_fixed_asset');
        DB::table('engineering_project_members')->insert(['project_id' => $f['project']->id, 'user_id' => $officer->id]);

        return $officer;
    }

    private function createAsset(array $f, bool $technical = true): array
    {
        $this->as($f['officer']);
        $asset = $this->postJson('/api/v1/assets', ['project_id' => $f['project']->id, 'code' => (string) Str::uuid(), 'name' => 'Labelled allocation fixture', 'category' => 'Fixture', 'location' => 'Fixture', 'department' => 'Fixture', 'ready_on' => '2026-12-14'], $this->key())->assertCreated()->json('data.id');
        $proof = $this->post('/api/v1/files', ['subject_type' => 'asset', 'subject_id' => $asset, 'version' => 1, 'file' => UploadedFile::fake()->createWithContent('asset-fixture.pdf', '%PDF-1.4 fixture')], $this->key() + ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $asset_version = 2;
        if ($technical) {
            $this->as($f['verifier']);
            $this->postJson('/api/v1/assets/'.$asset.'/verify', ['version' => 2, 'document_id' => $proof], $this->key())->assertOk();
            $asset_version = 3;
        }

        return compact('asset', 'asset_version', 'proof');
    }

    private function allocationInput(array $f, ?string $amount, int $version = 0): array
    {
        return ['asset_version' => $f['asset_version'], 'cost_version' => $version, 'reason' => 'Labelled allocation fixture', 'allocations' => $amount === null ? [] : [['allocation_id' => $f['allocation'], 'source_event_id' => $f['event'], 'amount_idr' => $amount]]];
    }

    private function allocate(array $f, ?string $amount, int $version = 0)
    {
        $this->as($f['officer']);

        return $this->postJson('/api/v1/assets/'.$f['asset'].'/costs', $this->allocationInput($f, $amount, $version), $this->key());
    }

    private function review(array $f)
    {
        $this->as($f['officer']);

        return $this->getJson('/api/v1/assets/'.$f['asset'].'/costs');
    }

    private function verificationInput(array $f, array $r): array
    {
        return ['asset_version' => $r['asset_version'], 'cost_version' => $r['cost_version'], 'basis_hash' => $r['basis_hash'], 'reason' => 'Independent value fixture', 'document_id' => $f['proof']];
    }

    private function verifyCosts(array $f, array $r, User $actor)
    {
        $this->as($actor);

        return $this->postJson('/api/v1/assets/'.$f['asset'].'/costs/verify', $this->verificationInput($f, $r), $this->key());
    }
}
