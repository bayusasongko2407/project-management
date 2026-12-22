<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal as D;
use Brick\Math\RoundingMode as R;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class PoCostLedger
{
    public static function available(): bool
    {
        return BudgetApproval::available() && Schema::hasTable('engineering_cost_entries');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi ledger biaya PO belum diterapkan oleh operator.');
    }

    public static function manager(User $actor): void
    {
        Access::require($actor, 'po.approve');
        abort_unless($actor->hasRole('engineering_manager'), 403);
    }

    public static function allocations(int $id)
    {
        return DB::table('engineering_po_allocations as a')->join('engineering_po_lines as l', 'l.id', 'a.po_line_id')
            ->join('engineering_spp_items as i', 'i.id', 'a.spp_item_id')->join('engineering_spps as s', 's.id', 'i.spp_id')
            ->where('l.purchase_order_id', $id)->orderBy('a.id')
            ->select(['a.*', 's.project_id', 's.id as spp_id']);
    }

    // Same project mutex as RAB, receipt, NCR and operational PO registration; PO lock follows all projects.
    public static function locked(User $actor, int $id, int $version): array
    {
        self::ready();
        abort_unless(Access::canViewFullPurchaseOrders($actor), 403);
        $projects = self::allocations($id)->pluck('s.project_id')->unique()->sort()->values();
        abort_if($projects->isEmpty(), 404);
        $visible = Access::internalProjects($actor)->whereIn('id', $projects)->orderBy('id')->lockForUpdate()->get();
        abort_unless($visible->count() === $projects->count(), 404);
        foreach ($visible as $project) {
            abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Proyek sudah ditutup/dibatalkan.');
        }
        $po = DB::table('engineering_purchase_orders')->where('id', $id)->lockForUpdate()->first();
        abort_unless($po && (int) $po->financial_version === $version, 409, 'Versi finansial PO berubah. Muat ulang PO.');
        abort_if($po->cancelled, 409, 'PO sudah dibatalkan.');

        return [$po, self::allocations($id)->lockForUpdate()->get(), $projects->all()];
    }

    public static function sppContent(object $spp): array
    {
        $items = DB::table('engineering_spp_items')->where('spp_id', $spp->id)->where('active', true)->orderBy('id')
            ->get(['id', 'budget_line_id', 'approved_budget_item_id', 'name', 'description', 'quantity', 'unit', 'onsite_date', 'estimate_unit_price'])->map(fn ($i) => (array) $i)->all();

        return ['spp_id' => (string) $spp->id, 'project_id' => (string) $spp->project_id, 'number' => $spp->number,
            'spp_date' => (string) $spp->spp_date, 'items' => $items];
    }

    public static function encode(array $snapshot): string
    {
        return json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function approveSpp(User $actor, int $id, int $version, string $reason): array
    {
        self::manager($actor);
        self::ready();

        return DB::transaction(function () use ($actor, $id, $version, $reason) {
            $spp = SppAccess::locked($actor, $id);
            WorkPlan::version($spp, $version);
            abort_unless(in_array($spp->status, ['registered', 'submitted_to_procurement'], true), 409);
            $authors = DB::table('engineering_spp_corrections')->where('spp_id', $id)->pluck('recorded_by')->push($spp->created_by)->map(fn ($v) => (int) $v);
            abort_if($authors->contains((int) $actor->id), 403, 'Pembuat/pengoreksi tidak dapat menyetujui SPP sendiri.');
            $snapshot = self::sppContent((object) $spp->getRawOriginal());
            $hash = hash('sha256', self::encode($snapshot));
            abort_if(DB::table('engineering_spp_approvals')->where('spp_id', $id)->where('content_hash', $hash)->exists(), 409, 'Isi SPP ini sudah disetujui.');
            $approval = DB::table('engineering_spp_approvals')->insertGetId(['spp_id' => $id, 'actor_id' => $actor->id,
                'content_hash' => $hash, 'snapshot' => self::encode($snapshot), 'reason' => $reason, 'created_at' => now()]);
            self::audit($actor, [$spp->project_id], $id, 'approve_spp', $approval);

            return ['id' => (string) $approval, 'content_hash' => $hash];
        });
    }

    public static function propose(User $actor, int $id, array $input, UploadedFile $file, string $digest): array
    {
        Access::require($actor, 'po.revise');
        abort_unless($actor->hasRole('engineering_analyst'), 403);

        return DB::transaction(function () use ($actor, $id, $input, $file, $digest) {
            [$po, $allocations, $projects] = self::locked($actor, $id, $input['version']);
            abort_if(DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->where('status', 'pending')->exists(), 409, 'Masih ada revisi menunggu keputusan Manager.');
            $terms = $input['terms'];
            foreach ($terms['allocations'] as &$term) {
                $term['id'] = (string) $term['id'];
                $term['vat_noncreditable'] = (bool) $term['vat_noncreditable'];
            }
            unset($term);
            $ids = collect($terms['allocations'])->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all();
            abort_unless($ids === $allocations->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all(), 422, 'Rincian wajib mencakup tepat seluruh alokasi PO.');
            self::amounts($po, $terms); // Validate before storing private evidence.
            $proof = app(PrivateDocument::class)->store($file, $actor->id, $digest);
            $number = (int) DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->max('number') + 1;
            $revision = DB::table('engineering_po_cost_revisions')->insertGetId(['purchase_order_id' => $id, 'number' => $number,
                'proposed_by' => $actor->id, 'document_id' => $proof->id, 'status' => 'pending', 'terms' => self::encode($terms), 'reason' => $input['reason'], 'created_at' => now()]);
            $next = $input['version'] + 1;
            DB::table('engineering_purchase_orders')->where('id', $id)->update(['financial_version' => $next]);
            self::event($actor, $po, $next, 'propose', $input['reason'], ['revision_id' => (string) $revision, 'terms' => $terms], $proof->id);
            self::audit($actor, $projects, $id, 'propose_po_cost', $next);

            return ['id' => (string) $revision, 'version' => $next];
        });
    }

    public static function amounts(object $po, array $terms): array
    {
        $rate = D::of($terms['rate']);
        if (! $rate->isPositive() || ($po->currency === 'IDR' && ! $rate->isEqualTo(1))) {
            throw ValidationException::withMessages(['terms.rate' => 'Kurs harus positif; kurs IDR wajib 1.']);
        }
        $values = [];
        foreach ($terms['allocations'] as $i => $a) {
            $net = D::of($a['gross'])->minus($a['discount'])->plus($a['extra']);
            if ($net->isNegative() || D::of($a['discount'])->isGreaterThan($a['gross'])) {
                throw ValidationException::withMessages(["terms.allocations.$i.discount" => 'Diskon tidak boleh melebihi nilai bruto.']);
            }
            if ($a['vat_noncreditable']) {
                $net = $net->plus($a['vat']);
            }
            $document = $net->toScale($po->currency === 'IDR' ? 0 : 2, R::HalfUp);
            $idr = $document->multipliedBy($rate)->toScale(0, R::HalfUp);
            abort_if($idr->isGreaterThan('99999999999999999999999'), 422, 'Nilai PO melampaui kapasitas ledger.');
            $values[(int) $a['id']] = ['document_net' => (string) $document, 'idr' => (string) $idr];
        }
        ksort($values, SORT_NUMERIC);

        return $values;
    }

    public static function decide(User $actor, int $id, array $input): array
    {
        self::manager($actor);

        return DB::transaction(function () use ($actor, $id, $input) {
            [$po, $allocations, $projects] = self::locked($actor, $id, $input['version']);
            $revision = DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->where('status', 'pending')->lockForUpdate()->first();
            abort_unless($revision, 409, 'Tidak ada revisi menunggu keputusan.');
            abort_if(in_array((int) $actor->id, [(int) $revision->proposed_by, (int) $po->recorded_by], true), 403, 'Pembuat/pengaju tidak dapat memutuskan PO sendiri.');
            $approve = $input['decision'] === 'approve';
            $values = self::amounts($po, json_decode($revision->terms, true, 32, JSON_THROW_ON_ERROR));
            $sppHashes = [];
            if ($approve) {
                foreach ($allocations->pluck('spp_id')->unique()->sort() as $sppId) {
                    $spp = DB::table('engineering_spps')->where('id', $sppId)->lockForUpdate()->first();
                    abort_unless($spp->status === 'submitted_to_procurement', 409, 'SPP harus aktif dan sudah diserahkan.');
                    $hash = hash('sha256', self::encode(self::sppContent($spp)));
                    abort_unless(DB::table('engineering_spp_approvals')->where('spp_id', $sppId)->where('content_hash', $hash)->exists(), 409, 'SPP belum disetujui Manager untuk isi terkini.');
                    $sppHashes[(string) $sppId] = $hash;
                }
                abort_if(DB::table('engineering_punch_items')->whereIn('project_id', $projects)->where('severity', 'critical')->where('status', '!=', 'resolved')->exists(), 409, 'NCR kritis proyek belum selesai; actual baru ditahan.');
            }
            $next = $input['version'] + 1;
            $year = (int) substr($po->issued_on, 0, 4);
            $overbudget = false;
            $deltas = [];
            $balances = self::balances($allocations->pluck('id')->all());
            foreach ($allocations as $a) {
                $deltas[$a->id] = D::of($values[$a->id]['idr'])->minus($balances[$a->id] ?? 0);
            }
            if ($approve) {
                foreach ($projects as $projectId) {
                    $delta = D::zero();
                    foreach ($allocations->where('project_id', $projectId) as $a) {
                        $delta = $delta->plus($deltas[$a->id]);
                    }
                    $b = self::budget($projectId, $year);
                    $actual = self::actual($projectId, $year)->plus($delta);
                    if ($actual->isGreaterThan($b)) {
                        $overbudget = true;
                    }
                }
            }
            $snapshot = ['purchase_order_id' => (string) $id, 'revision_id' => (string) $revision->id, 'fiscal_year' => $year,
                'currency' => $po->currency, 'locked_rate' => json_decode($revision->terms, true)['rate'],
                'allocations' => $allocations->map(fn ($a) => ['id' => (string) $a->id, 'quantity' => (string) $a->quantity, 'project_id' => (string) $a->project_id, 'budget_line_id' => (string) $a->budget_line_id])->all(),
                'values' => $values, 'spp_hashes' => $sppHashes, 'overbudget' => $overbudget,
                'actor_id' => (string) $actor->id, 'decision' => $input['decision'], 'at' => now()->utc()->toISOString()];
            $json = self::encode($snapshot);
            DB::table('engineering_po_cost_revisions')->where('id', $revision->id)->update(['status' => $approve ? 'approved' : 'rejected',
                'decided_by' => $actor->id, 'decision_reason' => $input['reason'], 'decided_at' => now(),
                'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'overbudget' => $overbudget]);
            $event = self::event($actor, $po, $next, $approve ? 'approve' : 'reject', $input['reason'], $snapshot);
            if ($approve) {
                self::post($event, $revision->id, $allocations, $deltas, $year);
                AssetCosts::sourceChanged($projects, $id, $event, $actor);
            }
            DB::table('engineering_purchase_orders')->where('id', $id)->update(['financial_version' => $next]);
            self::audit($actor, $projects, $id, $approve ? 'approve_po_cost' : 'reject_po_cost', $next);
            if ($approve && $overbudget) {
                self::audit($actor, $projects, $id, 'overbudget_po', $next);
            }

            return ['id' => (string) $revision->id, 'version' => $next, 'status' => $approve ? 'approved' : 'rejected', 'overbudget' => $overbudget];
        });
    }

    public static function cancel(User $actor, int $id, array $input, UploadedFile $file, string $digest): array
    {
        self::manager($actor);

        return DB::transaction(function () use ($actor, $id, $input, $file, $digest) {
            [$po, $allocations, $projects] = self::locked($actor, $id, $input['version']);
            abort_if((int) $po->recorded_by === (int) $actor->id || DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->where('proposed_by', $actor->id)->exists(), 403, 'Pembuat/pengaju tidak dapat membatalkan PO sendiri.');
            // A pending receipt must be decided first so a later verification cannot resurrect released demand.
            abort_if(DB::table('engineering_material_receipts')->where('purchase_order_id', $id)->where('status', 'pending_review')->exists(), 409, 'Selesaikan review penerimaan/retur terlebih dahulu.');
            $revision = DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->where('status', 'approved')->orderByDesc('number')->first();
            $balances = self::balances($allocations->pluck('id')->all());
            $net = DeliveryQuantities::balances($allocations->pluck('id')->all(), lock: true)['net'];
            abort_if($revision === null && collect($net)->contains(fn ($quantity) => $quantity->isPositive()), 409,
                'Setujui biaya PO untuk bagian yang sudah diterima sebelum membatalkan sisa.');
            $deltas = [];
            $snapshot = [];
            foreach ($allocations as $a) {
                $received = $net[$a->id] ?? D::zero();
                $current = D::of($balances[$a->id] ?? 0);
                $retained = $current->multipliedBy($received)->dividedBy($a->quantity, 0, R::HalfUp);
                $deltas[$a->id] = $retained->minus($current);
                $snapshot[] = ['allocation_id' => (string) $a->id, 'previous_quantity' => (string) $a->quantity,
                    'retained_quantity' => BudgetAmounts::value($received, 4), 'previous_actual_idr' => (string) $current, 'retained_actual_idr' => (string) $retained];
                DB::table('engineering_po_allocations')->where('id', $a->id)->update(['quantity' => BudgetAmounts::value($received, 4)]);
            }
            foreach ($allocations->pluck('spp_id')->unique()->sort() as $sppId) {
                DB::table('engineering_spps')->where('id', $sppId)->increment('version');
            }
            $proof = app(PrivateDocument::class)->store($file, $actor->id, $digest);
            $next = $input['version'] + 1;
            $event = self::event($actor, $po, $next, 'cancel', $input['reason'], ['allocations' => $snapshot], $proof->id);
            if ($revision) {
                self::post($event, $revision->id, $allocations, $deltas, (int) substr($po->issued_on, 0, 4));
            }
            DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $id)->where('status', 'pending')->update(['status' => 'withdrawn']);
            DB::table('engineering_purchase_orders')->where('id', $id)->update(['financial_version' => $next, 'cancelled' => true]);
            AssetCosts::sourceChanged($projects, $id, $event, $actor);
            self::audit($actor, $projects, $id, 'cancel_po', $next);

            return ['id' => (string) $id, 'version' => $next, 'status' => 'cancelled'];
        });
    }

    public static function balances(array $ids): array
    {
        return DB::table('engineering_cost_entries')->whereIn('allocation_id', $ids)->selectRaw('allocation_id, SUM(delta_idr) as amount')->groupBy('allocation_id')->pluck('amount', 'allocation_id')->all();
    }

    public static function actual(int $projectId, int $year): D
    {
        return D::of((string) DB::table('engineering_cost_entries')->where('project_id', $projectId)->where('fiscal_year', $year)->sum('delta_idr'));
    }

    public static function budget(int $projectId, int $year): D
    {
        return D::of((string) DB::table('engineering_budget_allocations as a')->join('engineering_funding_years as y', 'y.id', 'a.funding_year_id')->where('a.project_id', $projectId)->where('y.year', $year)->sum('a.amount'));
    }

    private static function post(int $event, int $revision, $allocations, array $deltas, int $year): void
    {
        foreach ($allocations as $a) {
            DB::table('engineering_cost_entries')->insert(['event_id' => $event, 'revision_id' => $revision, 'allocation_id' => $a->id,
                'project_id' => $a->project_id, 'budget_line_id' => $a->budget_line_id, 'fiscal_year' => $year,
                'delta_idr' => (string) $deltas[$a->id], 'created_at' => now()]);
        }
    }

    private static function event(User $actor, object $po, int $version, string $action, string $reason, array $snapshot, ?int $document = null): int
    {
        $json = self::encode($snapshot);

        return DB::table('engineering_po_cost_events')->insertGetId(['purchase_order_id' => $po->id, 'actor_id' => $actor->id,
            'document_id' => $document, 'version' => $version, 'action' => $action, 'reason' => $reason,
            'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'created_at' => now()]);
    }

    private static function audit(User $actor, array $projects, int $id, string $action, int $version): void
    {
        foreach ($projects as $project) {
            Audit::record($actor->id, $action, 'project', (int) $project, ['subject_id' => $id, 'version' => $version]);
            $noticeVersion = $action === 'approve_spp' ? $version : (int) DB::table('engineering_po_cost_events')->where('purchase_order_id', $id)->where('version', $version)->value('id');
            WorkflowNotifications::record((int) $project, (int) $project, $noticeVersion, $actor->id, $action);
        }
    }
}
