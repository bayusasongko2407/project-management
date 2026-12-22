<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringDocument;
use App\Models\User;
use Brick\Math\BigDecimal as D;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class AssetCosts
{
    public static function available(): bool
    {
        return PoCostLedger::available() && Schema::hasTable('engineering_asset_cost_verifications') && Schema::hasTable('engineering_asset_cost_source_events');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi alokasi nilai aset belum diterapkan oleh operator.');
    }

    public static function canRead(User $user): bool
    {
        return $user->active && $user->can('assets.costs.view') && $user->can('assets.view') && $user->can('projects.view')
            && $user->hasAnyRole(['engineering_fixed_asset', 'engineering_manager', 'engineering_analyst', 'project_leader']);
    }

    public static function project(User $user, int $id, bool $lock = false, ?int $assetId = null): void
    {
        abort_unless(self::canRead($user), 403);
        self::ready();
        $project = AssetAccess::eligibleProjects($user)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
        if ($lock) {
            abort_if($project->status === 'cancelled' || ($project->status === 'closed' && ! ProjectCloseout::assetAllowed($id, $assetId)), 409, 'Proyek sudah ditutup/dibatalkan atau tidak mempunyai pengecualian aset yang disetujui.');
        }
    }

    public static function sourceQuery(int $projectId): Builder
    {
        return DB::table('engineering_po_allocations as a')->join('engineering_po_lines as l', 'l.id', 'a.po_line_id')
            ->join('engineering_purchase_orders as po', 'po.id', 'l.purchase_order_id')
            ->join('engineering_spp_items as i', 'i.id', 'a.spp_item_id')->join('engineering_spps as s', 's.id', 'i.spp_id')
            ->join('engineering_budget_lines as b', 'b.id', 'a.budget_line_id')->where('s.project_id', $projectId)
            ->select(['a.id', 'a.budget_line_id', 'po.id as purchase_order_id', 'po.number as po_number', 'po.issued_on', 'b.code as budget_code']);
    }

    /** Financial projection only: no shared PO proof, vendor, other projects or raw document amounts. */
    public static function sources(int $projectId, array $ids): array
    {
        $rows = self::sourceQuery($projectId)->whereIn('a.id', $ids)->orderBy('a.id')->get();
        $balances = PoCostLedger::balances($rows->pluck('id')->all());
        $assigned = DB::table('engineering_asset_cost_allocations')->whereIn('po_allocation_id', $ids)
            ->selectRaw('po_allocation_id, SUM(amount_idr) as amount')->groupBy('po_allocation_id')->pluck('amount', 'po_allocation_id');
        $events = [];
        foreach ($rows->pluck('purchase_order_id')->unique()->sort() as $po) {
            $event = DB::table('engineering_po_cost_events')->where('purchase_order_id', $po)->whereIn('action', ['approve', 'cancel'])->orderByDesc('version')->first();
            $expected = [];
            if ($event) {
                $snapshot = json_decode($event->snapshot, true, 64, JSON_THROW_ON_ERROR);
                if ($event->action === 'cancel') {
                    foreach ($snapshot['allocations'] as $a) {
                        $expected[(int) $a['allocation_id']] = $a['retained_actual_idr'];
                    }
                } else {
                    foreach ($snapshot['values'] as $id => $value) {
                        $expected[(int) $id] = $value['idr'];
                    }
                }
            }
            $events[$po] = [$event, $expected];
        }
        $result = [];
        foreach ($rows as $row) {
            [$event, $expected] = $events[$row->purchase_order_id];
            $actual = D::of($balances[$row->id] ?? '0');
            $allocated = D::of((string) ($assigned[$row->id] ?? '0'));
            $valid = $event !== null && hash_equals($event->snapshot_hash, hash('sha256', $event->snapshot))
                && isset($expected[$row->id]) && $actual->isEqualTo($expected[$row->id]);
            $result[(int) $row->id] = ['allocation_id' => (string) $row->id, 'purchase_order_id' => (string) $row->purchase_order_id,
                'po_number' => $row->po_number, 'issued_on' => $row->issued_on, 'budget_line_id' => (string) $row->budget_line_id,
                'budget_code' => $row->budget_code, 'actual_idr' => (string) $actual, 'allocated_idr' => (string) $allocated,
                'available_idr' => (string) $actual->minus($allocated), 'reconciled' => $valid,
                'eligible' => $valid && $actual->isPositive(), 'overallocated' => $allocated->isGreaterThan($actual),
                'source_event_id' => $event === null ? null : (string) $event->id,
                'source_hash' => $event?->snapshot_hash];
        }

        return $result;
    }

    public static function rows(int $assetId)
    {
        return DB::table('engineering_asset_cost_allocations')->where('asset_id', $assetId)->orderBy('po_allocation_id')->get();
    }

    public static function independent(User $user, EngineeringAsset $asset): bool
    {
        return $user->hasRole('engineering_fixed_asset') && $user->can('assets.verify')
            && (int) $asset->recorded_by !== (int) $user->id
            && ! DB::table('engineering_asset_revisions')->where('asset_id', $asset->id)->where('recorded_by', $user->id)->exists()
            && ! DB::table('engineering_asset_cost_events')->where('asset_id', $asset->id)->where('actor_id', $user->id)->exists();
    }

    public static function review(EngineeringAsset $asset): array
    {
        $rows = self::rows((int) $asset->id);
        $sources = self::sources((int) $asset->project_id, $rows->pluck('po_allocation_id')->all());
        $total = D::zero();
        $invalid = false;
        $over = false;
        $allocations = [];
        $basis = [];
        foreach ($rows as $row) {
            $source = $sources[$row->po_allocation_id] ?? null;
            $invalid = $invalid || ! ($source['eligible'] ?? false);
            $over = $over || ($source['overallocated'] ?? false);
            $total = $total->plus($row->amount_idr);
            $allocations[] = ['allocation_id' => (string) $row->po_allocation_id, 'amount_idr' => (string) $row->amount_idr, 'source' => $source];
            $basis[] = ['allocation_id' => (string) $row->po_allocation_id, 'amount_idr' => (string) $row->amount_idr,
                'source_event_id' => $source['source_event_id'] ?? null, 'source_hash' => $source['source_hash'] ?? null,
                'eligible_idr' => $source['actual_idr'] ?? null];
        }
        $snapshot = ['asset_id' => (string) $asset->id, 'project_id' => (string) $asset->project_id,
            'asset_version' => (int) $asset->version, 'cost_version' => (int) $asset->cost_version, 'currency' => 'IDR', 'allocations' => $basis];
        $hash = hash('sha256', PoCostLedger::encode($snapshot));
        $last = DB::table('engineering_asset_cost_verifications')->where('asset_id', $asset->id)->orderByDesc('id')->first();
        $matched = $last !== null && hash_equals($last->basis_hash, $hash) && hash_equals($last->basis_hash, hash('sha256', $last->snapshot));
        $status = $rows->isEmpty() ? 'unallocated' : ($invalid ? 'invalid_source' : ($over ? 'overallocated'
            : ($matched ? 'verified' : ($last && (int) $last->cost_version === (int) $asset->cost_version ? 'source_changed' : 'pending_verification'))));

        return ['available' => true, 'cost_version' => (int) $asset->cost_version, 'asset_version' => (int) $asset->version,
            'status' => $status, 'total_idr' => (string) $total, 'basis_hash' => $hash, 'allocations' => $allocations,
            'last_verification' => $last ? ['id' => (string) $last->id, 'actor_id' => (string) $last->actor_id,
                'created_at' => Carbon::parse($last->created_at)->utc()->toISOString(), 'basis_hash' => $last->basis_hash] : null,
            'snapshot' => $snapshot];
    }

    public static function allocate(User $user, int $id, array $input): array
    {
        AssetAccess::requireOfficer($user, 'assets.allocate');

        return DB::transaction(function () use ($user, $id, $input) {
            $visible = AssetAccess::assets($user)->findOrFail($id);
            self::project($user, (int) $visible->project_id, true, $id);
            $asset = EngineeringAsset::query()->lockForUpdate()->findOrFail($id);
            WorkPlan::version($asset, $input['asset_version']);
            abort_unless((int) $asset->cost_version === (int) $input['cost_version'], 409, 'Versi nilai aset berubah. Muat ulang.');
            $before = self::review($asset);
            $ids = collect($input['allocations'])->pluck('allocation_id')->map(fn ($v) => (int) $v)->sort()->values()->all();
            DB::table('engineering_po_allocations')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
            $sources = self::sources((int) $asset->project_id, $ids);
            abort_unless(count($sources) === count($ids), 404);
            $own = self::rows($id)->pluck('amount_idr', 'po_allocation_id');
            $after = [];
            foreach ($input['allocations'] as $index => $allocation) {
                $source = $sources[(int) $allocation['allocation_id']];
                abort_unless($source['eligible'], 409, 'Alokasi harus berasal dari actual PO approved yang masih dapat direkonsiliasi.');
                abort_unless($source['source_event_id'] === (string) $allocation['source_event_id'], 409, 'Versi sumber PO berubah. Muat ulang sebelum mengalokasikan.');
                $amount = D::of($allocation['amount_idr']);
                $other = D::of($source['allocated_idr'])->minus($own[(int) $allocation['allocation_id']] ?? 0);
                if (! $amount->isPositive() || $other->plus($amount)->isGreaterThan($source['actual_idr'])) {
                    throw ValidationException::withMessages(["allocations.$index.amount_idr" => 'Nilai harus positif dan total seluruh aset tidak boleh melebihi nilai sumber PO.']);
                }
                $after[] = ['allocation_id' => $source['allocation_id'], 'amount_idr' => (string) $amount, 'source_event_id' => $source['source_event_id']];
            }
            usort($after, fn ($a, $b) => (int) $a['allocation_id'] <=> (int) $b['allocation_id']);
            $current = self::rows($id)->map(fn ($r) => ['allocation_id' => (string) $r->po_allocation_id, 'amount_idr' => (string) $r->amount_idr])->all();
            $nextValues = array_map(fn ($r) => ['allocation_id' => $r['allocation_id'], 'amount_idr' => $r['amount_idr']], $after);
            abort_if($current === $nextValues, 422, 'Ubah nilai alokasi sebelum menyimpan. Verifikasi ulang dapat dilakukan tanpa mengubah alokasi.');
            DB::table('engineering_asset_cost_allocations')->where('asset_id', $id)->delete();
            foreach ($after as $row) {
                DB::table('engineering_asset_cost_allocations')->insert(['asset_id' => $id,
                    'po_allocation_id' => $row['allocation_id'], 'amount_idr' => $row['amount_idr']]);
            }
            $asset->cost_version++;
            $asset->save();
            $afterSnapshot = self::review($asset);
            $encoded = PoCostLedger::encode($afterSnapshot['snapshot']);
            $event = DB::table('engineering_asset_cost_events')->insertGetId(['asset_id' => $id, 'actor_id' => $user->id,
                'cost_version' => $asset->cost_version, 'reason' => $input['reason'],
                'before_snapshot' => PoCostLedger::encode($before['snapshot']), 'after_snapshot' => $encoded,
                'snapshot_hash' => hash('sha256', $encoded), 'created_at' => now()]);
            self::audit($user, $asset, 'allocate_asset_cost', $event);

            return ['id' => (string) $id, 'cost_version' => $asset->cost_version, 'status' => $afterSnapshot['status']];
        });
    }

    public static function verify(User $user, int $id, array $input): array
    {
        AssetAccess::requireOfficer($user, 'assets.verify');

        return DB::transaction(function () use ($user, $id, $input) {
            $visible = AssetAccess::assets($user)->findOrFail($id);
            self::project($user, (int) $visible->project_id, true, $id);
            $asset = EngineeringAsset::query()->lockForUpdate()->findOrFail($id);
            WorkPlan::version($asset, $input['asset_version']);
            abort_unless((int) $asset->cost_version === (int) $input['cost_version'], 409, 'Versi nilai aset berubah.');
            abort_unless(self::independent($user, $asset), 403, 'Verifikator nilai harus berbeda dari pencatat/pengoreksi teknis dan pengalokasi nilai.');
            abort_unless($asset->status === 'verified', 409, 'Selesaikan verifikasi teknis aset lebih dahulu.');
            $review = self::review($asset);
            abort_unless(in_array($review['status'], ['pending_verification', 'source_changed'], true), 409, 'Nilai belum dialokasikan, sudah diverifikasi, atau memerlukan rekonsiliasi.');
            abort_unless(hash_equals($review['basis_hash'], $input['basis_hash']), 409, 'Dasar nilai PO berubah. Muat ulang sebelum memverifikasi.');
            $proof = EngineeringDocument::query()->where('asset_id', $id)->find($input['document_id']);
            if (! $proof || ! Storage::disk('local')->exists($proof->storagePath())) {
                throw ValidationException::withMessages(['document_id' => 'Pilih bukti privat yang tersedia pada aset ini.']);
            }
            $verification = DB::table('engineering_asset_cost_verifications')->insertGetId(['asset_id' => $id, 'actor_id' => $user->id,
                'document_id' => $proof->id, 'cost_version' => $asset->cost_version, 'asset_version' => $asset->version,
                'reason' => $input['reason'], 'snapshot' => PoCostLedger::encode($review['snapshot']), 'basis_hash' => $review['basis_hash'], 'created_at' => now()]);
            self::audit($user, $asset, 'verify_asset_cost', $verification);

            return ['id' => (string) $verification, 'cost_version' => $asset->cost_version, 'status' => 'verified'];
        });
    }

    public static function sourceChanged(array $projects, int $po, int $event, User $actor): void
    {
        if (! self::available()) {
            return;
        }
        $ids = DB::table('engineering_asset_cost_allocations as c')->join('engineering_po_allocations as a', 'a.id', 'c.po_allocation_id')
            ->join('engineering_po_lines as l', 'l.id', 'a.po_line_id')->where('l.purchase_order_id', $po)->distinct()->pluck('c.asset_id');
        foreach (EngineeringAsset::query()->whereIn('project_id', $projects)->whereIn('id', $ids)->orderBy('id')->get() as $asset) {
            $review = self::review($asset);
            if ($review['status'] !== 'verified') {
                $json = PoCostLedger::encode($review['snapshot'] + ['status' => $review['status']]);
                $created = DB::table('engineering_asset_cost_source_events')->insertOrIgnore(['asset_id' => $asset->id,
                    'actor_id' => $actor->id, 'po_event_id' => $event, 'cost_version' => $asset->cost_version,
                    'status' => $review['status'], 'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'created_at' => now()]);
                if ($created) {
                    self::audit($actor, $asset, 'asset_cost_source_changed', $event);
                }
            }
        }
    }

    private static function audit(User $user, EngineeringAsset $asset, string $action, int $event): void
    {
        Audit::record($user->id, $action, 'project', (int) $asset->project_id, ['asset_id' => $asset->id, 'version' => $asset->cost_version, 'event_id' => $event]);
        WorkflowNotifications::record((int) $asset->project_id, (int) $asset->id, $event, (int) $user->id, $action);
    }
}
