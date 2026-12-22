<?php

namespace App\Engineering;

use App\Models\EngineeringBastDocument;
use App\Models\EngineeringBastVersion;
use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class BastFinal
{
    public const CONSENT = 'engiboard-bast-v1';

    public static function available(): bool
    {
        return Schema::hasTable('engineering_bast_archives');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi BAST final belum diterapkan oleh operator.');
    }

    public static function canRead(User $user): bool
    {
        return $user->active && $user->can('projects.view') && $user->can('bast.view') && (BastAccess::canReadDrafts($user) || $user->hasRole('client'));
    }

    public static function visible(User $user): Builder
    {
        abort_unless(self::canRead($user), 403);
        self::ready();

        return DB::table('engineering_bast_releases as r')->join('engineering_bast_documents as b', 'b.id', 'r.bast_id')
            ->where(function ($q) use ($user) {
                $q->whereRaw('1=0');
                if (BastAccess::canReadDrafts($user)) {
                    $q->orWhereIn('b.id', BastAccess::documents($user)->select('engineering_bast_documents.id'));
                }
                if ($user->hasRole('client')) {
                    $q->orWhere(fn ($s) => $s->where('r.client_id', $user->id)->whereIn('b.project_id', Access::projects($user)->where('client_id', $user->id)->select('id')));
                }
            })->select(['r.*', 'b.project_id', 'b.number as bast_number', 'b.version as document_version']);
    }

    public static function fileIds(User $user): Builder
    {
        $visible = self::visible($user);

        return DB::query()->fromSub($visible, 'release')->join('engineering_documents as file', function ($join) {
            $join->on('file.id', '=', 'release.canonical_document_id')->orOn('file.id', '=', 'release.signed_document_id')
                ->orWhereIn('file.id', DB::table('engineering_bast_archives')->whereColumn('release_id', 'release.id')->select('evidence_document_id'));
        })->select('file.id');
    }

    public static function password(User $user, string $password): void
    {
        $hash = DB::table('users')->where('id', $user->id)->value('password');
        if (! is_string($hash) || ! Hash::check($password, $hash)) {
            throw ValidationException::withMessages(['password' => 'Password saat ini tidak sesuai.']);
        }
    }

    private static function manager(User $user): void
    {
        Access::require($user, 'bast.release');
        abort_unless($user->hasRole('engineering_manager'), 403);
    }

    private static function code(EngineeringBastDocument $doc): array
    {
        return ['id' => (string) $doc->id, 'version' => $doc->version, 'status' => $doc->status];
    }

    private static function minors(int $project): array
    {
        return DB::table('engineering_punch_items as p')->leftJoin('users as owner', 'owner.id', 'p.assignee_id')->where('p.project_id', $project)->where('p.status', '!=', 'resolved')->orderBy('p.id')
            ->get(['p.id', 'p.severity', 'p.description', 'p.assignee_id', 'p.due_on', 'owner.name as assignee_name', 'owner.active'])->map(fn ($p) => (array) $p)->all();
    }

    private static function assertMinor(array $items, string $acceptance, CarbonInterface $released): void
    {
        abort_if($acceptance === 'clean' && count($items) > 0, 409, 'BAST tanpa syarat memerlukan seluruh temuan selesai.');
        foreach ($items as $item) {
            abort_unless($item['severity'] === 'minor' && $item['assignee_id'] && $item['active'] && $item['due_on']
                && $item['due_on'] >= now('Asia/Jakarta')->toDateString() && $item['due_on'] <= $released->copy()->addDays(14)->toDateString(), 409, 'BAST bersyarat hanya untuk minor dengan PIC aktif dan tenggat maksimal 14 hari.');
        }
    }

    private static function locked(User $user, int $id, int $version, bool $pending = true): array
    {
        $visible = self::visible($user)->where('r.id', $id)->first();
        abort_unless($visible, 404);
        $project = EngineeringProject::query()->lockForUpdate()->findOrFail($visible->project_id);
        $doc = EngineeringBastDocument::query()->lockForUpdate()->findOrFail($visible->bast_id);
        $release = DB::table('engineering_bast_releases')->where('id', $id)->lockForUpdate()->first();
        WorkPlan::version($doc, $version);
        abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Proyek sudah ditutup/dibatalkan.');
        if ($pending) {
            abort_unless($release->status === 'released' && $doc->status === 'released', 409, 'Rilis BAST ini tidak lagi menunggu penyelesaian.');
        }

        return [$project, $doc, $release];
    }

    public static function integrity(int $id): EngineeringDocument
    {
        $file = EngineeringDocument::findOrFail($id);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->storagePath()), 409, 'Berkas BAST tidak tersedia.');
        abort_unless(hash_equals($file->sha256, hash_file('sha256', $disk->path($file->storagePath()))), 409, 'Integritas berkas BAST tidak cocok.');

        return $file;
    }

    private static function current(object $release, EngineeringProject $project): array
    {
        abort_unless(hash_equals($release->snapshot_hash, hash('sha256', $release->snapshot)), 409, 'Integritas snapshot rilis tidak cocok.');
        $snapshot = json_decode($release->snapshot, true, 64, JSON_THROW_ON_ERROR);
        abort_unless((int) $project->client_id === (int) $release->client_id && (int) $project->leader_id === (int) $snapshot['leader_id'], 409, 'Penugasan proyek berubah. Rilis ulang BAST dengan pihak yang berlaku.');
        $basis = app(BastBasis::class)->snapshot($project);
        abort_unless(hash_equals(hash('sha256', BastBasis::encode($snapshot['basis'])), hash('sha256', BastBasis::encode($basis))), 409, 'Dasar BAST berubah. Ajukan ulang versi yang benar.');
        $items = self::minors((int) $project->id);
        self::assertMinor($items, $release->acceptance, Carbon::parse($release->created_at)->setTimezone('Asia/Jakarta'));
        $frozen = collect($snapshot['minor_items'])->keyBy('id');
        foreach ($items as $item) {
            $old = $frozen->get($item['id']);
            abort_unless($old && $old['description'] === $item['description'] && (int) $old['assignee_id'] === (int) $item['assignee_id'] && $old['due_on'] === $item['due_on'], 409, 'Temuan atau kewajiban minor berubah; rilis ulang BAST.');
        }
        $file = self::integrity((int) $release->canonical_document_id);
        abort_unless(hash_equals($release->pdf_hash, $file->sha256), 409, 'Hash PDF kanonis berubah.');

        return $snapshot;
    }

    public static function release(User $user, int $bast, array $input): array
    {
        self::manager($user);
        self::ready();

        return DB::transaction(function () use ($user, $bast, $input) {
            [$project,$doc] = BastAccess::lock($user, $bast);
            WorkPlan::version($doc, $input['version']);
            abort_unless($doc->status === 'leader_verified', 409, 'Draf perlu diverifikasi Leader sebelum rilis.');
            self::password($user, $input['password']);
            $draft = EngineeringBastVersion::query()->where('bast_id', $bast)->where('number', $doc->current_draft_number)->firstOrFail();
            $handover = DB::table('engineering_bast_handovers')->where('id', $draft->handover_id)->first();
            $review = DB::table('engineering_bast_reviews')->where('bast_version_id', $draft->id)->first();
            abort_if(in_array((int) $user->id, [(int) $draft->prepared_by, (int) $handover->requested_by, (int) $review?->reviewed_by], true), 403, 'Pengaju/penyusun/peninjau tidak dapat merilis BAST sendiri.');
            $basis = app(BastBasis::class)->snapshot($project);
            abort_unless(hash_equals($handover->basis_hash, hash('sha256', BastBasis::encode($basis))), 409, 'Dasar serah terima berubah. Ajukan ulang.');
            $client = User::find($project->client_id);
            abort_unless($client?->active && $client->hasRole('client') && $client->can('bast.sign') && (int) $client->id !== (int) $user->id, 409, 'Client penerima harus akun aktif dan berbeda dari Manager.');
            $asset = null;
            if ($basis['asset_status'] === 'verified') {
                $asset = User::find($input['asset_officer_id'] ?? 0);
                abort_unless($asset?->active && $asset->hasRole('engineering_fixed_asset') && $asset->can('bast.sign') && AssetAccess::eligibleProjects($asset)->whereKey($project->id)->exists(), 422, 'Pilih petugas Fixed Asset aktif untuk mengetahui BAST.');
            }
            $minors = self::minors((int) $project->id);
            self::assertMinor($minors, $input['acceptance'], now('Asia/Jakarta'));
            $snapshot = ['template' => 'engiboard-bast-v1', 'number' => $doc->number, 'leader_id' => (string) $project->leader_id, 'basis' => $basis,
                'draft' => $draft->only(['document_on', 'work_summary', 'engineering_title', 'client_title']),
                'parties' => ['manager' => ['id' => (string) $user->id, 'name' => $user->name], 'client' => ['id' => (string) $client->id, 'name' => $client->name],
                    'asset' => $asset ? ['id' => (string) $asset->id, 'name' => $asset->name] : null],
                'acceptance' => $input['acceptance'], 'minor_items' => $minors,
                'asset_na_reason' => DB::table('engineering_asset_impacts')->where('project_id', $project->id)->value('reason')];
            $bytes = app(BastPdf::class)->render($snapshot);
            $file = app(PrivateDocument::class)->generated($bytes, 'BAST-'.$draft->id.'.pdf', 'application/pdf', $user->id, ['bast_version_id' => $draft->id]);
            $json = PoCostLedger::encode($snapshot);
            $previous = DB::table('engineering_bast_releases')->where('bast_id', $bast)->where('status', 'archived')->orderByDesc('id')->value('id');
            $id = DB::table('engineering_bast_releases')->insertGetId(['bast_id' => $bast, 'bast_version_id' => $draft->id, 'manager_id' => $user->id, 'client_id' => $client->id,
                'asset_officer_id' => $asset?->id, 'canonical_document_id' => $file->id, 'supersedes_id' => $previous, 'method' => $input['method'], 'acceptance' => $input['acceptance'],
                'status' => 'released', 'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'pdf_hash' => $file->sha256, 'reason' => $input['reason'], 'created_at' => now()]);
            $doc->status = 'released';
            self::event($user, $doc, $id, 'release_bast', $input['reason'], ['pdf_hash' => $file->sha256, 'method' => $input['method']]);

            return self::code($doc) + ['release_id' => (string) $id, 'pdf_hash' => $file->sha256];
        });
    }

    public static function sign(User $user, int $id, array $input): array
    {
        Access::require($user, 'bast.sign');

        return DB::transaction(function () use ($user, $id, $input) {
            [$project,$doc,$r] = self::locked($user, $id, $input['version']);
            self::current($r, $project);
            self::password($user, $input['password']);
            $party = $input['party'];
            $role = match ($party) {
                'manager' => 'engineering_manager','client' => 'client','asset' => 'engineering_fixed_asset'
            };
            $actor = match ($party) {
                'manager' => $r->manager_id,'client' => $r->client_id,'asset' => $r->asset_officer_id
            };
            abort_unless($actor && (int) $actor === (int) $user->id && $user->hasRole($role), 403, 'Akun ini bukan pihak yang ditunjuk.');
            if ($r->method === 'upload') {
                abort_unless($party !== 'manager' && $r->signed_document_id && $r->upload_verified_by, 409, 'PDF unggahan harus diverifikasi sebelum penerimaan/mengetahui.');
            }
            $file = self::integrity((int) ($r->method === 'upload' ? $r->signed_document_id : $r->canonical_document_id));
            abort_unless(hash_equals($file->sha256, $input['document_hash']) && $input['consent_version'] === self::CONSENT, 409, 'Hash dokumen atau versi persetujuan berbeda.');
            abort_if(DB::table('engineering_bast_signatures')->where('release_id', $id)->where('party', $party)->exists(), 409, 'Pihak ini telah menyatakan persetujuan.');
            DB::table('engineering_bast_signatures')->insert(['release_id' => $id, 'actor_id' => $user->id, 'party' => $party, 'actor_name' => $user->name,
                'account_version' => $user->engineering_account_version ?? 1, 'document_hash' => $file->sha256, 'consent_version' => self::CONSENT,
                'ip' => request()->ip(), 'device' => mb_substr((string) request()->userAgent(), 0, 500), 'request_id' => request()->attributes->get('engineering_request_id'), 'created_at' => now()]);
            if ($party === 'client') {
                DB::table('engineering_bast_releases')->where('id', $id)->update(['client_accepted_at' => now()]);
            }
            self::event($user, $doc, $id, 'sign_bast', 'Persetujuan pihak '.$party, ['party' => $party, 'document_hash' => $file->sha256, 'consent_version' => self::CONSENT]);

            return self::code($doc);
        });
    }

    public static function upload(User $user, int $id, array $input, UploadedFile $file, string $digest): array
    {
        Access::require($user, 'bast.upload');

        return DB::transaction(function () use ($user, $id, $input, $file, $digest) {
            [$project,$doc,$r] = self::locked($user, $id, $input['version']);
            self::current($r, $project);
            abort_unless(BastAccess::canPrepare($user) || ($user->hasRole('client') && (int) $r->client_id === (int) $user->id), 403);
            abort_unless($r->method === 'upload' && ! $r->signed_document_id, 409, 'Metode rilis berbeda atau PDF sudah diunggah; koreksi membutuhkan rilis baru.');
            abort_unless(hash_equals($r->pdf_hash, $input['canonical_hash']), 409, 'Versi PDF kanonis berbeda.');
            abort_unless($file->getMimeType() === 'application/pdf' && strtolower($file->getClientOriginalExtension()) === 'pdf', 422, 'Unggah PDF bertanda tangan.');
            $stored = app(PrivateDocument::class)->store($file, $user->id, $digest, ['bast_version_id' => $r->bast_version_id]);
            DB::table('engineering_bast_releases')->where('id', $id)->update(['signed_document_id' => $stored->id]);
            self::event($user, $doc, $id, 'upload_signed_bast', $input['reason'], ['document_id' => (string) $stored->id, 'canonical_hash' => $r->pdf_hash, 'signed_hash' => $stored->sha256]);

            return self::code($doc);
        });
    }

    public static function verifyUpload(User $user, int $id, array $input): array
    {
        abort_unless(BastAccess::canPrepare($user), 403);

        return DB::transaction(function () use ($user, $id, $input) {
            [$project,$doc,$r] = self::locked($user, $id, $input['version']);
            self::current($r, $project);
            self::password($user, $input['password']);
            abort_unless($r->method === 'upload' && $r->signed_document_id && ! $r->upload_verified_by, 409, 'PDF belum diunggah atau sudah diverifikasi.');
            $file = self::integrity((int) $r->signed_document_id);
            abort_if((int) $file->uploaded_by === (int) $user->id, 403, 'Pengunggah tidak dapat memverifikasi PDF sendiri.');
            abort_unless(hash_equals($file->sha256, $input['document_hash']) && hash_equals($r->pdf_hash, $input['canonical_hash']), 409, 'Hash PDF atau versi sumber berbeda.');
            DB::table('engineering_bast_releases')->where('id', $id)->update(['upload_verified_by' => $user->id, 'upload_verified_at' => now()]);
            self::event($user, $doc, $id, 'verify_signed_bast', $input['reason'], ['signed_hash' => $file->sha256, 'canonical_hash' => $r->pdf_hash, 'complete_signatures' => true, 'matches_released_version' => true]);

            return self::code($doc);
        });
    }

    public static function archive(User $user, int $id, array $input): array
    {
        Access::require($user, 'bast.archive');
        abort_unless($user->hasRole('engineering_administration'), 403);

        return DB::transaction(function () use ($user, $id, $input) {
            [$project,$doc,$r] = self::locked($user, $id, $input['version']);
            $snapshot = self::current($r, $project);
            abort_unless($r->method === 'in_app' || ($r->signed_document_id && $r->upload_verified_by), 409, 'PDF bertanda tangan belum lengkap/diverifikasi.');
            $file = self::integrity((int) ($r->method === 'in_app' ? $r->canonical_document_id : $r->signed_document_id));
            $signatures = DB::table('engineering_bast_signatures')->where('release_id', $id)->orderBy('party')->get();
            foreach (($r->method === 'in_app' ? ['manager', 'client'] : ['client']) as $party) {
                $sig = $signatures->firstWhere('party', $party);
                abort_unless($sig && hash_equals($file->sha256, $sig->document_hash), 409, 'Persetujuan pihak belum lengkap atau hash berbeda.');
            }
            if ($r->method === 'upload') {
                abort_unless($r->upload_verified_by, 409, 'Unggahan belum diverifikasi.');
            }
            if ($r->asset_officer_id) {
                $sig = $signatures->firstWhere('party', 'asset');
                abort_unless($sig && hash_equals($file->sha256, $sig->document_hash), 409, 'Pernyataan mengetahui Fixed Asset belum lengkap.');
            }
            $until = now()->addYears(10);
            $evidence = ['release_id' => (string) $id, 'snapshot' => $snapshot, 'snapshot_hash' => $r->snapshot_hash,
                'canonical_pdf_hash' => $r->pdf_hash, 'archived_pdf_hash' => $file->sha256, 'method' => $r->method, 'signatures' => $signatures->map(fn ($s) => (array) $s)->all(),
                'upload_verified_by' => $r->upload_verified_by === null ? null : (string) $r->upload_verified_by, 'archived_by' => (string) $user->id, 'archived_at' => now()->utc()->toISOString(), 'retained_until' => $until->copy()->utc()->toISOString(), 'evidence_standard' => 'Internal audit trail; not certified PSrE'];
            $json = PoCostLedger::encode($evidence);
            $proof = app(PrivateDocument::class)->generated($json, 'BAST-'.$id.'-evidence.json', 'application/json', $user->id, ['bast_version_id' => $r->bast_version_id]);
            DB::table('engineering_bast_archives')->insert(['release_id' => $id, 'pdf_document_id' => $file->id, 'evidence_document_id' => $proof->id, 'archived_by' => $user->id,
                'pdf_hash' => $file->sha256, 'evidence_hash' => $proof->sha256, 'retained_until' => $until, 'created_at' => now()]);
            DB::table('engineering_bast_releases')->where('id', $id)->update(['status' => 'archived']);
            $doc->status = 'archived';
            $project->status = 'handed_over';
            $project->version++;
            $project->save();
            self::event($user, $doc, $id, 'archive_bast', $input['reason'], ['pdf_hash' => $file->sha256, 'evidence_hash' => $proof->sha256, 'retained_until' => $until->utc()->toISOString()]);

            return self::code($doc);
        });
    }

    public static function returnRelease(User $user, int $id, array $input): array
    {
        return DB::transaction(function () use ($user, $id, $input) {
            [$project,$doc,$r] = self::locked($user, $id, $input['version']);
            abort_unless(($user->hasRole('client') && $user->can('bast.accept') && (int) $r->client_id === (int) $user->id) || ($user->hasRole('engineering_manager') && $user->can('bast.release')), 403);
            self::password($user, $input['password']);
            DB::table('engineering_bast_releases')->where('id', $id)->update(['status' => 'abandoned']);
            $doc->status = 'revision_required';
            self::event($user, $doc, $id, 'return_final_bast', $input['reason'], ['retained_pdf_hash' => $r->pdf_hash]);

            return self::code($doc);
        });
    }

    public static function reopen(User $user, int $bast, array $input): array
    {
        self::manager($user);
        self::ready();

        return DB::transaction(function () use ($user, $bast, $input) {
            [$project,$doc] = BastAccess::lock($user, $bast);
            WorkPlan::version($doc, $input['version']);
            abort_unless($doc->status === 'archived' && $project->status === 'handed_over', 409, 'Koreksi formal tersedia setelah arsip dan sebelum penutupan proyek.');
            self::password($user, $input['password']);
            $doc->status = 'revision_required';
            self::event($user, $doc, null, 'reopen_bast', $input['reason'], ['preserve_archives' => true]);

            return self::code($doc);
        });
    }

    private static function event(User $user, EngineeringBastDocument $doc, ?int $release, string $action, string $reason, array $snapshot): void
    {
        $doc->version++;
        $doc->save();
        $json = PoCostLedger::encode($snapshot);
        DB::table('engineering_bast_final_events')->insert(['bast_id' => $doc->id, 'release_id' => $release, 'actor_id' => $user->id, 'version' => $doc->version,
            'action' => $action, 'reason' => $reason, 'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'created_at' => now()]);
        Audit::record($user->id, $action, 'project', $doc->project_id, ['bast_id' => $doc->id, 'release_id' => $release, 'version' => $doc->version]);
        WorkflowNotifications::record($doc->project_id, $release ?? $doc->id, $doc->version, $user->id, $action);
    }
}
