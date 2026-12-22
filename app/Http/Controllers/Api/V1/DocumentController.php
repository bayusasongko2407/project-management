<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\AssetAccess;
use App\Engineering\Audit;
use App\Engineering\BastAccess;
use App\Engineering\BastFinal;
use App\Engineering\PlanningAccess;
use App\Engineering\PoCostLedger;
use App\Engineering\PrivateDocument;
use App\Engineering\ProjectCloseout;
use App\Engineering\ReceiptAccess;
use App\Engineering\SppAccess;
use App\Engineering\TestingAccess;
use App\Http\Requests\Engineering\UploadDocument;
use App\Http\Resources\Engineering\DocumentResource;
use App\Models\EngineeringDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class DocumentController
{
    public function index(Request $request)
    {
        $input = $request->validate([
            'subject_type' => ['required', 'in:client_request,project,task,spp,material_receipt,asset,testing_record,punch_item,bast_version'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        [$parents, $key] = $this->parentScope($request->user(), $input['subject_type']);
        $parent = $parents->findOrFail($input['subject_id']);
        $documents = $this->legacyDocuments()->where($key, $parent->id)->latest('id');

        return DocumentResource::collection($documents->paginate($input['per_page'] ?? 25));
    }

    public function store(UploadDocument $request, PrivateDocument $storage): JsonResponse
    {
        $input = $request->validated();
        $user = $request->user();
        if ($input['subject_type'] === 'task') {
            [$project, $parent] = PlanningAccess::taskForUpdate($user, (int) $input['subject_id']);
            PlanningAccess::report($user, $project, $parent);
            $key = 'task_id';
        } elseif ($input['subject_type'] === 'spp') {
            abort_unless($user->can('spp.record') || $user->can('procurement.follow_up'), 403);
            $parent = SppAccess::locked($user, (int) $input['subject_id']);
            if ($parent->status !== 'submitted_to_procurement') {
                Access::require($user, 'spp.record');
                SppAccess::editable($parent);
            }
            $key = 'spp_id';
        } elseif ($input['subject_type'] === 'material_receipt') {
            Access::require($user, 'receipts.documents');
            abort_unless($user->hasRole('engineering_administration'), 403);
            [, $parent] = ReceiptAccess::locked($user, (int) $input['subject_id']);
            abort_unless($parent->status === 'verified', 409, 'Lampiran arsip tersedia setelah dokumen diverifikasi.');
            $key = 'material_receipt_id';
        } elseif ($input['subject_type'] === 'asset') {
            AssetAccess::requireOfficer($user, 'assets.manage');
            $parent = AssetAccess::locked($user, (int) $input['subject_id']);
            AssetAccess::editable($parent);
            $key = 'asset_id';
        } elseif ($input['subject_type'] === 'testing_record') {
            [$project, $parent] = TestingAccess::lockRecord($user, (int) $input['subject_id']);
            TestingAccess::record($user, $project);
            abort_unless((int) $parent->recorded_by === (int) $user->id, 403);
            abort_unless($parent->status === 'recorded', 409, 'Bukti uji sudah dikunci.');
            $key = 'testing_record_id';
        } elseif ($input['subject_type'] === 'punch_item') {
            [$project, $parent] = TestingAccess::lockPunch($user, (int) $input['subject_id']);
            TestingAccess::resolve($user, $project, $parent);
            $key = 'punch_item_id';
        } elseif ($input['subject_type'] === 'bast_version') {
            $parent = BastAccess::lockDraftForUpload($user, (int) $input['subject_id']);
            $key = 'bast_version_id';
        } else {
            [$parents, $key] = $this->parentScope($user, $input['subject_type']);
            $parent = $parents->lockForUpdate()->findOrFail($input['subject_id']);
            Gate::authorize($key === 'request_id' ? 'update' : 'attachDocument', $parent);
        }
        abort_unless((int) $parent->version === (int) $input['version'], 409, 'Versi data berubah. Muat ulang sebelum mengunggah.');

        $attachmentParent = $key === 'bast_version_id' ? (int) $input['subject_id'] : $parent->id;
        $document = $storage->store($input['file'], $user->id, $request->attributes->get('engineering_file_digest'), [$key => $attachmentParent]);
        $parent->version++;
        $parent->save();
        $nested = in_array($key, ['task_id', 'spp_id', 'material_receipt_id', 'asset_id', 'testing_record_id', 'punch_item_id', 'bast_version_id'], true);
        Audit::record($user->id, 'upload_document', $nested ? 'project' : $input['subject_type'],
            $nested ? $parent->project_id : $parent->id, ['version' => $parent->version]);

        return response()->json(['data' => ['id' => (string) $document->id, 'version' => $parent->version]], 201);
    }

    public function download(Request $request, int $id)
    {
        $user = $request->user();
        $document = $this->legacyDocuments()->where(function (Builder $query) use ($user): void {
            $query->whereRaw('1 = 0');
            if (BastFinal::available() && BastFinal::canRead($user)) {
                $query->orWhereIn('id', BastFinal::fileIds($user));
            }
            if (ProjectCloseout::available() && $user->can('closeout.view')) {
                $query->orWhereIn('id', ProjectCloseout::fileIds($user));
            }
            if (Access::canViewFullPurchaseOrders($user)) {
                $query->orWhereIn('id', DB::table('engineering_purchase_orders')->select('document_id'));
                if (PoCostLedger::available()) {
                    $query->orWhereIn('id', DB::table('engineering_po_cost_revisions')->select('document_id'))
                        ->orWhereIn('id', DB::table('engineering_po_cost_events')->whereNotNull('document_id')->select('document_id'));
                }
            }
            if (ReceiptAccess::canRead($user)) {
                $query->orWhereIn('material_receipt_id', ReceiptAccess::receipts($user)->select('engineering_material_receipts.id'));
            }
            if ($user->can('assets.view') && $user->can('projects.view')) {
                $query->orWhereIn('asset_id', AssetAccess::assets($user)->select('engineering_assets.id'));
            }
            if (TestingAccess::canReadTechnical($user)) {
                $query->orWhereIn('testing_record_id', TestingAccess::records($user)->select('engineering_testing_records.id'));
                $query->orWhereIn('punch_item_id', TestingAccess::punchItems($user)->select('engineering_punch_items.id'));
            }
            if (BastAccess::canReadDrafts($user)) {
                $query->orWhereIn('bast_version_id', BastAccess::versions($user)->select('id'));
            }
            if ($user->can('requests.view')) {
                $query->orWhereIn('request_id', Access::requests($user)->select('id'));
            }
            if ($user->can('projects.view')) {
                $query->orWhereIn('project_id', Access::internalProjects($user)->select('id'));
                $query->orWhereIn('task_id', PlanningAccess::tasks($user)->select('id'));
                if ($user->can('spp.view')) {
                    $query->orWhereIn('spp_id', SppAccess::scope($user)->select('id'));
                }
            }
        })->findOrFail($id);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->storagePath()), 404);
        if (BastFinal::available() && BastFinal::canRead($user) && BastFinal::fileIds($user)->where('file.id', $id)->exists()) {
            BastFinal::integrity($id);
        }

        return $disk->download($document->storagePath(), $document->original_name, [
            'Content-Type' => $document->mime,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $document->original_name,
                str_replace(['%', '/', '\\'], '_', Str::ascii($document->original_name)),
            ),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function legacyDocuments(): Builder
    {
        $query = EngineeringDocument::query();
        // Classified core attachments have a separate endpoint with scope, hash and audit checks.
        if (Schema::hasColumn('engineering_documents', 'purpose')) {
            $query->whereNull('purpose');
        }

        return $query;
    }

    private function parentScope(User $user, string $type): array
    {
        return match ($type) {
            'client_request' => [Access::requests($user), 'request_id'],
            'project' => [Access::internalProjects($user), 'project_id'],
            'task' => [PlanningAccess::tasks($user), 'task_id'],
            'spp' => [SppAccess::scope($user), 'spp_id'],
            'material_receipt' => [ReceiptAccess::receipts($user), 'material_receipt_id'],
            'asset' => [AssetAccess::assets($user), 'asset_id'],
            'testing_record' => [TestingAccess::records($user), 'testing_record_id'],
            'punch_item' => [TestingAccess::punchItems($user), 'punch_item_id'],
            'bast_version' => [BastAccess::versions($user), 'bast_version_id'],
        };
    }
}
