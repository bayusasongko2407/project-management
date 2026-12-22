<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\DocumentNumbering;
use App\Engineering\PrivateDocument;
use App\Engineering\ProjectCompletion;
use App\Engineering\ProjectSummary;
use App\Engineering\WorkScope;
use App\Models\EngineeringDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class WorkDocumentController
{
    private const PURPOSES = ['submission', 'operation', 'ope_bast', 'project_bast', 'closeout_followup'];

    public function index(Request $r, string $kind, int $id): JsonResponse
    {
        $user = $r->user();
        WorkScope::readRecord($user, $kind, $id);
        $monitor = Access::monitorsBusiness($user);
        $operational = WorkScope::hasOperationalAccess($user, $kind, $id);
        $documents = $this->documents($kind, $id)->whereIn('purpose', self::PURPOSES);
        if ($r->user()->hasRole('client')) {
            $documents->where('purpose', 'submission');
        } elseif (! $monitor && $kind === 'ope' && ! $user->can('ope_bast.view')) {
            $documents->where('purpose', '!=', 'ope_bast');
        }

        $fields = ['engineering_documents.id', 'engineering_documents.original_name', 'engineering_documents.mime', 'engineering_documents.size_bytes', 'engineering_documents.sha256', 'engineering_documents.purpose', 'engineering_documents.supersedes_id', 'engineering_documents.uploaded_by', 'uploader.name as uploaded_by_name', 'engineering_documents.created_at', 'engineering_documents.attachment_policy_version', 'engineering_documents.retain_until'];
        if (Schema::hasColumn('engineering_documents', 'ope_category')) {
            $fields[] = 'engineering_documents.ope_category';
        }
        $rows = $documents->leftJoin('users as uploader', 'uploader.id', '=', 'engineering_documents.uploaded_by')
            ->orderByDesc('engineering_documents.id')
            ->get($fields);
        $uploadHistory = DB::table('engineering_audit')
            ->where('action', 'work_file_uploaded')
            ->where('entity', $kind)
            ->where('entity_id', $id)
            ->orderByDesc('id')
            ->get(['changes']);
        $reasons = [];
        foreach ($uploadHistory as $entry) {
            $changes = json_decode($entry->changes, true);
            if (is_array($changes) && isset($changes['file_id'], $changes['reason'])) {
                $reasons[(string) $changes['file_id']] ??= $changes['reason'];
            }
        }

        return response()->json(['data' => $rows->map(function ($doc) use ($id, $reasons, $r, $operational) {
            $doc->can_download = $operational && ($doc->purpose !== 'ope_bast' || $r->user()->can('ope_bast.view'));
            if (! $doc->can_download) {
                $doc->sha256 = null;
            }
            $doc->upload_reason = ! $doc->can_download || $r->user()->hasRole('client') && (int) $doc->uploaded_by !== (int) $r->user()->id
                ? null : ($reasons[(string) $doc->id] ?? null);
            $doc->bast_number = $doc->purpose === 'ope_bast' ? DB::table('engineering_number_issues')->where('kind', 'ope_bast')->where('subject_id', $id)->value('number') : null;

            return $doc;
        })]);
    }

    public function upload(Request $r, string $kind, int $id, PrivateDocument $storage): JsonResponse
    {
        $work = WorkScope::record($r->user(), $kind, $id, true);
        $v = $r->validate(['purpose' => 'required|in:'.implode(',', self::PURPOSES), 'reason' => 'required|string|max:2000', 'version' => 'required|integer|min:1', 'supersedes_id' => 'nullable|integer|min:1', 'ope_category' => 'nullable|string|max:100', 'file' => 'required|file']);
        if (filled($v['ope_category'] ?? null)) {
            abort_unless($kind === 'ope' && $v['purpose'] === 'submission' && Schema::hasColumn('engineering_documents', 'ope_category'), 422, 'Kategori OPE hanya untuk lampiran pengajuan.');
        }
        WorkScope::version($work, (int) $v['version']);
        abort_if($v['purpose'] === 'project_bast' && $kind !== 'project', 422);
        $closed = $kind === 'project' && $work->status === 'closed';
        abort_if($kind === 'project' && $work->status === 'cancelled', 409, 'Project dibatalkan.');
        if ($v['purpose'] === 'closeout_followup') {
            abort_unless($closed, 409, 'Bukti tindak lanjut hanya untuk Project yang sudah ditutup.');
            abort_unless(ProjectCompletion::canUploadFollowup($r->user(), $id), 403);
        } elseif ($closed) {
            abort(409, 'Gunakan kategori bukti tindak lanjut penutupan.');
        } elseif ($v['purpose'] === 'ope_bast') {
            abort_unless($kind === 'ope' && ! $r->user()->hasRole('client'), 403);
            Access::require($r->user(), 'ope_bast.upload');
        } elseif ($r->user()->hasRole('client')) {
            abort_unless($kind === 'ope' && $v['purpose'] === 'submission' && in_array($work->approval_status, ['draft', 'revision_required'], true), 403);
        } else {
            abort_unless($work->approval_status === 'approved' || (int) ($work->created_by ?? 0) === (int) $r->user()->id, 403);
        }
        $setting = DB::table('engineering_settings')->where('key', 'attachment_policy')->first(['version', 'value']);
        $policy = $setting ? json_decode($setting->value, true, 512, JSON_THROW_ON_ERROR) : null;
        abort_unless(is_array($policy) && ! empty($policy['types']), 409, 'Admin perlu mengonfigurasi kebijakan lampiran sebelum unggah.');
        $file = $r->file('file');
        $mime = $file->getMimeType();
        $type = collect($policy['types'])->firstWhere('mime', $mime);
        abort_unless($type && $file->getSize() > 0 && $file->getSize() <= (int) $type['max_mb'] * 1024 * 1024, 422, 'Jenis atau ukuran berkas tidak sesuai konfigurasi Admin.');
        $key = $kind === 'ope' ? 'ope_id' : 'project_id';
        $all = $this->documents($kind, $id)->where(fn (Builder $q) => $q->whereNull('purpose')->orWhere('purpose', '!=', ProjectSummary::PURPOSE));
        // Aggregate limits include historical versions; no hidden deletion to make room.
        abort_if((clone $all)->count() >= (int) $policy['max_files'] || (clone $all)->sum('size_bytes') + $file->getSize() > (int) $policy['aggregate_mb'] * 1024 * 1024, 422, 'Jumlah/agregat lampiran melampaui konfigurasi.');
        if (! empty($v['supersedes_id'])) {
            $previous = (clone $all)->where('purpose', $v['purpose'])->findOrFail($v['supersedes_id']);
            if ($kind === 'ope' && Schema::hasColumn('engineering_documents', 'ope_category')) {
                abort_unless(($previous->ope_category ?? null) === ($v['ope_category'] ?? null), 422, 'Dokumen pengganti harus memiliki kategori OPE yang sama.');
            }
        }
        $digest = $r->attributes->get('engineering_file_digest');
        abort_unless(is_string($digest) && hash_equals($digest, hash_file('sha256', $file->getPathname())), 409, 'Berkas berubah selama unggah.');
        $retainUntil = now('Asia/Jakarta')->addDays((int) $policy['retention_days'])->toDateString();
        $metadata = [
            $key => $id, 'purpose' => $v['purpose'], 'supersedes_id' => $v['supersedes_id'] ?? null,
            'attachment_policy_version' => $setting->version, 'retain_until' => $retainUntil,
        ];
        if ($kind === 'ope' && Schema::hasColumn('engineering_documents', 'ope_category')) {
            $metadata['ope_category'] = $v['ope_category'] ?? null;
        }
        $document = $storage->store($file, $r->user()->id, $digest, $metadata);
        if ($v['purpose'] === 'ope_bast') {
            $org = json_decode($work->organization, true);
            DocumentNumbering::issue('ope_bast', $id, DocumentNumbering::workContext($org, null, $work->ope_type_key ?? null), $r->user()->id);
        }
        DB::table($kind === 'ope' ? 'engineering_opes' : 'engineering_projects')->where('id', $id)->increment('version');
        Audit::record($r->user()->id, 'work_file_uploaded', $kind, $id, ['file_id' => $document->id, 'purpose' => $v['purpose'], 'reason' => $v['reason'], 'version' => (int) $work->version + 1, 'attachment_policy_version' => $setting->version, 'retain_until' => $retainUntil]);

        return response()->json(['data' => ['id' => (string) $document->id, 'version' => (int) $work->version + 1]], 201);
    }

    public function download(Request $r, string $kind, int $id, int $file): StreamedResponse
    {
        WorkScope::record($r->user(), $kind, $id);
        $doc = $this->documents($kind, $id)->whereIn('purpose', self::PURPOSES)->findOrFail($file);
        if ($r->user()->hasRole('client')) {
            abort_unless($doc->purpose === 'submission', 403);
        }
        if ($doc->purpose === 'ope_bast') {
            abort_unless($kind === 'ope' && ! $r->user()->hasRole('client'), 403);
            Access::require($r->user(), 'ope_bast.view');
        }
        $disk = Storage::disk('local');
        abort_unless($disk->exists($doc->storagePath()), 404);
        abort_unless(hash_equals($doc->sha256, hash_file('sha256', $disk->path($doc->storagePath()))), 503, 'Integritas berkas tidak sesuai.');
        Audit::record($r->user()->id, 'work_file_downloaded', $kind, $id, ['file_id' => $doc->id, 'purpose' => $doc->purpose]);

        return $disk->download($doc->storagePath(), $doc->original_name, ['Content-Type' => $doc->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @return Builder<EngineeringDocument> */
    private function documents(string $kind, int $id): Builder
    {
        return EngineeringDocument::query()->where($kind === 'ope' ? 'ope_id' : 'project_id', $id);
    }
}
