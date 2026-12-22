<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class MaterialPlanning
{
    public static function project(User $actor, int $projectId, bool $write = false): object
    {
        $project = WorkScope::record($actor, 'project', $projectId, $write);
        abort_if($actor->hasRole('client'), 403);
        if ($write) {
            abort_unless($project->approval_status === 'approved' && ! in_array($project->work_status, ['completed', 'cancelled'], true), 409, 'Project belum disetujui atau sudah dikunci.');
        }

        return $project;
    }

    public static function rab(User $actor, int $projectId, int $year): object
    {
        self::project($actor, $projectId, true);
        Access::require($actor, 'rab.manage');
        DB::table('engineering_material_rabs')->insertOrIgnore(['project_id' => $projectId, 'year' => $year, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('engineering_material_rabs')->where('project_id', $projectId)->where('year', $year)->lockForUpdate()->firstOrFail();
    }

    public static function item(User $actor, int $projectId, int $year, array $input, ?int $itemId = null): array
    {
        [$rab, $units, $codes] = self::itemWriteContext($actor, $projectId, $year);

        return self::saveItem($actor, $projectId, (int) $rab->id, $units, $codes, $input, $itemId);
    }

    public static function items(User $actor, int $projectId, int $year, array $rows): array
    {
        return DB::transaction(function () use ($actor, $projectId, $year, $rows): array {
            [$rab, $units, $codes] = self::itemWriteContext($actor, $projectId, $year);
            $results = [];
            foreach ($rows as $index => $row) {
                try {
                    $itemId = isset($row['id']) ? (int) $row['id'] : null;
                    $results[] = self::saveItem($actor, $projectId, (int) $rab->id, $units, $codes, $row, $itemId);
                } catch (ValidationException $error) {
                    $fields = [];
                    foreach ($error->errors() as $field => $messages) {
                        $fields["items.$index.$field"] = $messages;
                    }

                    throw ValidationException::withMessages($fields);
                } catch (HttpExceptionInterface $error) {
                    if ($error->getStatusCode() === 409) {
                        abort(409, 'Baris '.($index + 1).' ('.$row['code'].'): '.$error->getMessage());
                    }

                    throw $error;
                }
            }

            return $results;
        });
    }

    private static function itemWriteContext(User $actor, int $projectId, int $year): array
    {
        Access::require($actor, 'rab.manage');
        Organization::ready();
        $units = MaterialUnits::lockCatalog();
        $rab = self::rab($actor, $projectId, $year);

        return [$rab, $units, self::budgetCodes($projectId, $year)];
    }

    private static function saveItem(User $actor, int $projectId, int $rabId, object $units, ?array $codes, array $input, ?int $itemId): array
    {
        $item = $itemId ? DB::table('engineering_material_items')->where('rab_id', $rabId)->where('id', $itemId)->lockForUpdate()->firstOrFail() : null;
        if ($item) {
            WorkScope::version($item, (int) $input['version']);
            if ($input['code'] !== $item->code) {
                throw ValidationException::withMessages(['code' => 'Kode item RAB yang sudah dibuat tidak dapat diubah.']);
            }
            abort_if(DB::table('engineering_material_versions')->where('item_id', $itemId)->where('status', 'awaiting_impact')->exists(), 409, 'Masih ada usulan revisi yang menunggu review dampak.');
        } else {
            abort_if(DB::table('engineering_material_items')->where('rab_id', $rabId)->where('code', $input['code'])->exists(), 409, 'Kode item RAB sudah digunakan.');
            $itemId = DB::table('engineering_material_items')->insertGetId(['rab_id' => $rabId, 'code' => $input['code']]);
        }
        if (! BigDecimal::of($input['quantity'])->isPositive()) {
            throw ValidationException::withMessages(['quantity' => 'Kuantitas harus positif.']);
        }
        $current = $item ? DB::table('engineering_material_versions')->where('id', $item->active_version_id)->first() : null;
        $input['unit'] = MaterialUnits::code($units, $input['unit'], $current->unit ?? null);
        $processes = DB::table('engineering_spp_processes')->where('item_id', $itemId)->get();
        $spps = DB::table('engineering_external_spp_items as i')->join('engineering_external_spps as h', 'h.id', '=', 'i.spp_id')->where('i.item_id', $itemId)->get(['i.*', 'h.number', 'h.status as spp_status']);
        $affected = $item && ($processes->where('status', 'in_process')->isNotEmpty() || $spps->isNotEmpty());
        $number = (int) DB::table('engineering_material_versions')->where('item_id', $itemId)->max('number') + 1;
        $previousCode = $current->budget_code ?? null;
        $budgetCode = array_key_exists('budget_code', $input) ? $input['budget_code'] : $previousCode;
        if ($budgetCode !== null && $budgetCode !== $previousCode && ! in_array($budgetCode, $codes ?? [], true)) {
            throw ValidationException::withMessages(['budget_code' => 'Pilih Kode Budget aktif untuk Project dan tahun RAB ini.']);
        }
        if ($codes !== null) {
            $input['budget_code'] = $budgetCode;
        } else {
            unset($input['budget_code']);
        }
        $data = array_intersect_key($input, array_flip(['budget_code', 'description', 'vendor', 'specification', 'required_date', 'priority', 'quantity', 'unit', 'estimate_price', 'reason']));
        if ($item && ! $affected) {
            DB::table('engineering_material_versions')->where('id', $item->active_version_id)->update(['status' => 'superseded']);
        }
        $versionId = DB::table('engineering_material_versions')->insertGetId($data + ['item_id' => $itemId, 'number' => $number, 'status' => $affected ? 'awaiting_impact' : 'active', 'created_by' => $actor->id, 'impact_snapshot' => json_encode(['active_version_id' => $item->active_version_id ?? null, 'processes' => $processes, 'spps' => $spps], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('engineering_material_items')->where('id', $itemId)->update(['version' => (int) ($item->version ?? 0) + 1] + ($affected ? [] : ['active_version_id' => $versionId]));
        self::event($actor, $projectId, 'rab_item', $itemId, $affected ? 'revision_proposed' : 'item_saved', $input['reason'], ['version_id' => $versionId, 'before' => $item, 'after' => $data]);

        return ['id' => (string) $itemId, 'version_id' => (string) $versionId, 'version' => (int) ($item->version ?? 0) + 1, 'status' => $affected ? 'awaiting_impact' : 'active'];
    }

    public static function resolve(User $actor, int $projectId, int $versionId, array $input): array
    {
        self::project($actor, $projectId, true);
        Access::require($actor, 'spp.impact.review');
        abort_unless(in_array((int) $actor->id, array_map('intval', Organization::setting('spp_reviewers', [])), true), 403, 'Akun belum ditunjuk sebagai pemeriksa dampak SPP.');
        $version = DB::table('engineering_material_versions as v')->join('engineering_material_items as i', 'i.id', '=', 'v.item_id')->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')->where('r.project_id', $projectId)->where('v.id', $versionId)->select('v.*')->lockForUpdate()->firstOrFail();
        abort_unless($version->status === 'awaiting_impact', 409);
        abort_if((int) $version->created_by === (int) $actor->id, 403, 'Pemeriksa dampak harus berbeda dari pengaju revisi.');
        $item = DB::table('engineering_material_items')->where('id', $version->item_id)->lockForUpdate()->firstOrFail();
        WorkScope::version($item, (int) $input['version']);
        $snapshot = json_decode($version->impact_snapshot, true);
        abort_unless((int) $snapshot['active_version_id'] === (int) $item->active_version_id, 409, 'Basis revisi berubah.');
        $currentImpact = ['active_version_id' => $item->active_version_id,
            'processes' => DB::table('engineering_spp_processes')->where('item_id', $item->id)->get(),
            'spps' => DB::table('engineering_external_spp_items as i')->join('engineering_external_spps as h', 'h.id', '=', 'i.spp_id')->where('i.item_id', $item->id)->get(['i.*', 'h.number', 'h.status as spp_status'])];
        if ($input['accept']) {
            DB::table('engineering_material_versions')->where('id', $item->active_version_id)->update(['status' => 'superseded']);
            DB::table('engineering_material_items')->where('id', $item->id)->update(['active_version_id' => $versionId, 'version' => (int) $item->version + 1]);
        } else {
            DB::table('engineering_material_items')->where('id', $item->id)->increment('version');
        }
        DB::table('engineering_material_versions')->where('id', $versionId)->update(['status' => $input['accept'] ? 'active' : 'returned', 'reviewed_by' => $actor->id, 'external_resolution' => $input['resolution'], 'external_reference' => $input['external_reference'], 'updated_at' => now()]);
        self::event($actor, $projectId, 'rab_item', $item->id, $input['accept'] ? 'impact_resolved' : 'revision_returned', $input['resolution'], ['version_id' => $versionId, 'reference' => $input['external_reference'], 'reviewed_impact' => $currentImpact]);

        return ['id' => (string) $item->id, 'version' => (int) $item->version + 1];
    }

    public static function process(User $actor, int $projectId, int $itemId, array $input): array
    {
        self::project($actor, $projectId, true);
        Access::require($actor, 'spp.record');
        $item = self::lockedItem($projectId, $itemId);
        WorkScope::version($item, (int) $input['version']);
        if ($input['action'] === 'start') {
            abort_if(DB::table('engineering_material_versions')->where('item_id', $itemId)->where('status', 'awaiting_impact')->exists(), 409, 'Selesaikan review revisi sebelum memulai SPP baru.');
            abort_if(DB::table('engineering_spp_processes')->where('item_id', $itemId)->where('status', 'in_process')->exists(), 409, 'Item sedang diproses SPP.');
            $active = DB::table('engineering_material_versions')->where('id', $item->active_version_id)->firstOrFail();
            $id = DB::table('engineering_spp_processes')->insertGetId(['item_id' => $itemId, 'item_version_id' => $active->id, 'started_by' => $actor->id, 'snapshot' => json_encode($active, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $process = DB::table('engineering_spp_processes')->where('item_id', $itemId)->where('status', 'in_process')->lockForUpdate()->firstOrFail();
            DB::table('engineering_spp_processes')->where('id', $process->id)->update(['status' => 'cancelled', 'reason' => $input['reason'], 'updated_at' => now()]);
            $id = $process->id;
        }
        DB::table('engineering_material_items')->where('id', $itemId)->increment('version');
        self::event($actor, $projectId, 'rab_item', $itemId, 'process_'.$input['action'], $input['reason'], ['process_id' => $id]);

        return ['id' => (string) $id, 'version' => (int) $item->version + 1];
    }

    private static function budgetCodes(int $projectId, int $year): ?array
    {
        if (! Schema::hasColumn('engineering_material_versions', 'budget_code')) {
            return null;
        }

        return DB::table('engineering_official_budgets as b')
            ->join('engineering_funding_years as y', 'y.id', '=', 'b.funding_year_id')
            ->where('b.project_id', $projectId)->where('y.year', $year)->where('b.active', true)->where('b.status', 'approved')
            ->whereNotNull('b.code')->orderBy('b.code')->pluck('b.code')->all();
    }

    public static function read(User $actor, int $projectId, int $year): array
    {
        WorkScope::readRecord($actor, 'project', $projectId);
        Access::requireRead($actor, 'rab.view');
        $rabs = DB::table('engineering_material_rabs')->where('project_id', $projectId);
        $rab = (clone $rabs)->where('year', $year)->first();
        $items = [];
        $priced = 0;
        $unpriced = 0;
        $subtotal = BigDecimal::zero();
        $operational = WorkScope::hasOperationalAccess($actor, 'project', $projectId);
        $canReviewImpact = $operational && $actor->can('spp.impact.review') && in_array((int) $actor->id, array_map('intval', Organization::setting('spp_reviewers', [])), true);
        if ($rab) {
            foreach (DB::table('engineering_material_items')->where('rab_id', $rab->id)->orderBy('code')->get() as $item) {
                $versions = DB::table('engineering_material_versions')->where('item_id', $item->id)->orderByDesc('number')->get()->map(function ($version) use ($item, $canReviewImpact, $actor) {
                    $version = self::versionResource($version);
                    $version->is_current = (int) $version->id === (int) $item->active_version_id;
                    $version->can_resolve = $canReviewImpact && $version->status === 'awaiting_impact' && (int) $version->created_by !== (int) $actor->id;

                    return $version;
                });
                $active = $versions->firstWhere('is_current', true);
                if ($active?->estimate_subtotal !== null) {
                    $priced++;
                    $subtotal = $subtotal->plus($active->estimate_subtotal);
                } else {
                    $unpriced++;
                }
                $lines = DB::table('engineering_external_spp_items as i')->join('engineering_external_spps as s', 's.id', '=', 'i.spp_id')
                    ->join('engineering_material_versions as v', 'v.id', '=', 'i.item_version_id')->where('i.item_id', $item->id)
                    ->orderBy('s.document_date')->orderBy('i.id')->get(['i.id', 'i.quantity', 'i.item_version_id', 'v.unit', 'v.number as item_version_number', 's.number', 's.status', 's.document_date', 'i.snapshot']);
                $totals = [];
                foreach ($lines as $line) {
                    $line->quantity = BudgetAmounts::value($line->quantity, 4);
                    $line->active = ExternalSpp::lineActive(json_decode($line->snapshot, true, 512, JSON_THROW_ON_ERROR));
                    unset($line->snapshot);
                    if ($line->active && $line->status !== 'cancelled') {
                        $totals[$line->unit] = ($totals[$line->unit] ?? BigDecimal::zero())->plus($line->quantity);
                    }
                }
                $comparable = $active && (empty($totals) || (count($totals) === 1 && isset($totals[$active->unit])));
                $used = $comparable ? ($totals[$active->unit] ?? BigDecimal::zero()) : null;
                $remaining = $used === null ? null : BigDecimal::of($active->quantity)->minus($used);
                $coverage = match (true) {
                    $used === null => 'unit_mismatch',
                    $used->isZero() => 'not_recorded',
                    $remaining->isNegative() => 'over_recorded',
                    $remaining->isZero() => 'covered',
                    default => 'partial',
                };
                $byUnit = [];
                foreach ($totals as $unit => $quantity) {
                    $byUnit[] = ['unit' => (string) $unit, 'quantity' => BudgetAmounts::value($quantity, 4)];
                }
                $items[] = ['id' => (string) $item->id, 'code' => $item->code, 'version' => (int) $item->version, 'active' => $active,
                    'used' => $used === null ? null : BudgetAmounts::value($used, 4), 'remaining' => $remaining === null ? null : BudgetAmounts::value($remaining, 4),
                    'used_by_unit' => $byUnit, 'coverage_status' => $coverage, 'spps' => $lines, 'versions' => $versions, 'processes' => DB::table('engineering_spp_processes')->where('item_id', $item->id)->get()];
            }
        }
        $sppIds = DB::table('engineering_external_spp_items as si')->join('engineering_material_items as mi', 'mi.id', '=', 'si.item_id')->where('mi.rab_id', $rab?->id)->select('si.spp_id');
        $spps = DB::table('engineering_external_spps')->whereIn('id', $sppIds)->orderByDesc('id')->get();

        $events = DB::table('engineering_material_events')->where('project_id', $projectId)->orderByDesc('id')->limit(100)->get();
        if (! $operational) {
            $events->each(function (object $event): void {
                $snapshot = json_decode($event->snapshot, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($snapshot) && array_key_exists('evidence', $snapshot)) {
                    unset($snapshot['evidence']);
                    $event->snapshot = json_encode($snapshot, JSON_THROW_ON_ERROR);
                }
            });
        }

        return ['budget_codes' => self::budgetCodes($projectId, $year) ?? [], 'rab' => $rab, 'rab_years' => $rabs->orderByDesc('year')->pluck('year'), 'year' => $year, 'items' => $items, 'spps' => $spps, 'material_units' => MaterialUnits::active(),
            'estimate_summary' => ['priced_items' => $priced, 'unpriced_items' => $unpriced, 'known_subtotal' => $priced ? BudgetAmounts::value($subtotal) : null,
                'total' => $priced && ! $unpriced ? BudgetAmounts::value($subtotal) : null],
            'events' => $events, 'actual' => null, 'integration_available' => false];
    }

    private static function versionResource(object $row): object
    {
        $row->quantity = BudgetAmounts::value($row->quantity, 4);
        $row->estimate_price = $row->estimate_price === null ? null : BudgetAmounts::value($row->estimate_price);
        $row->estimate_subtotal = $row->estimate_price === null ? null : BudgetAmounts::value(BigDecimal::of($row->quantity)->multipliedBy($row->estimate_price));

        return $row;
    }

    private static function lockedItem(int $projectId, int $id): object
    {
        return DB::table('engineering_material_items as i')->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')->where('r.project_id', $projectId)->where('i.id', $id)->select('i.*')->lockForUpdate()->firstOrFail();
    }

    public static function event(User $actor, int $projectId, string $entity, int $id, string $event, string $reason, array $snapshot): void
    {
        DB::table('engineering_material_events')->insert(['project_id' => $projectId, 'entity' => $entity, 'entity_id' => $id, 'event' => $event, 'actor_id' => $actor->id, 'reason' => $reason, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        Audit::record($actor->id, $event, $entity, $id, ['project_id' => $projectId, 'reason' => $reason]);
        $recipients = match (true) {
            $entity === 'rab_item' && $event === 'revision_proposed' => Organization::setting('spp_reviewers', []),
            $entity === 'external_spp' && $event === 'handoff' => User::role('engineering_analyst')->where('active', true)
                ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'client'))
                ->permission('projects.view')->permission('procurement.follow_up')->pluck('id')->all(),
            $event === 'budget_proposed', $entity === 'external_spp' && in_array($event, ['recorded', 'corrected'], true), $event === 'closeout_submitted' => User::role('engineering_manager')->where('active', true)->pluck('id')->all(),
            default => [],
        };
        WorkManagement::activity($actor, 'project', $projectId, $event, $reason, ['recipient_ids' => $recipients, 'related_type' => $entity, 'related_id' => $id]);
    }
}
