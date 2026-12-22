<?php

use App\Engineering\MasterTransfer;
use App\Http\Controllers\Api\V1\ManualProcurementController;
use App\Http\Controllers\Api\V1\MasterTransferController;
use App\Http\Controllers\Api\V1\MaterialPlanningController;
use App\Http\Controllers\Api\V1\ProjectInitiativeController;
use App\Http\Controllers\Api\V1\ProjectSummaryController as Summary;
use App\Http\Controllers\Api\V1\WorkCompletionController;
use App\Http\Controllers\Api\V1\WorkController as W;
use App\Http\Controllers\Api\V1\WorkDocumentController;
use App\Http\Controllers\Api\V1\WorkSettingsController as S;
use Illuminate\Support\Facades\Route;

Route::prefix('core')->group(function () {
    Route::put('project/{id}/task-plan', [W::class, 'saveProjectTask'])->whereNumber('id');
    Route::get('approvals', [W::class, 'approvals']);
    Route::get('notices', [W::class, 'notices']);
    Route::post('notices/{notice}/read', [W::class, 'readNotice'])->whereNumber('notice');
    Route::post('project/{id}/revisions/{revision}/decision', [W::class, 'decideRevision'])->whereNumber(['id', 'revision']);
    Route::get('project-summary/templates', [Summary::class, 'templates']);
    Route::post('project-summary/templates', [Summary::class, 'publish']);
    Route::prefix('project/{id}/summary')->whereNumber('id')->group(function () {
        Route::get('', [Summary::class, 'index']);
        Route::get('preview', [Summary::class, 'preview']);
        Route::post('', [Summary::class, 'generate'])->middleware('throttle:6,1,engineering-project-summary:');
        Route::get('{file}', [Summary::class, 'download'])->whereNumber('file');
        Route::get('{file}/snapshot', [Summary::class, 'snapshot'])->whereNumber('file');
    });
    Route::get('project-initiatives', [ProjectInitiativeController::class, 'index']);
    Route::post('project-initiatives', [ProjectInitiativeController::class, 'store']);
    Route::get('project-initiatives/{initiative}', [ProjectInitiativeController::class, 'show'])->whereNumber('initiative');
    Route::patch('project-initiatives/{initiative}', [ProjectInitiativeController::class, 'update'])->whereNumber('initiative');
    Route::get('options', [W::class, 'options']);
    Route::get('dashboard', [W::class, 'dashboard']);
    Route::prefix('master/{type}')->whereIn('type', array_keys(MasterTransfer::COLUMNS))->group(function () {
        Route::get('{kind}', [MasterTransferController::class, 'csv'])->whereIn('kind', ['template', 'export']);
        Route::post('preview', [MasterTransferController::class, 'preview']);
        Route::post('import', [MasterTransferController::class, 'apply']);
    });
    Route::get('organizations', [S::class, 'organizations']);
    Route::post('organizations/{type}', [S::class, 'organization'])->whereIn('type', ['plants', 'divisions', 'departments']);
    Route::patch('organizations/{type}/{id}', [S::class, 'organization'])->whereIn('type', ['plants', 'divisions', 'departments'])->whereNumber('id');
    Route::get('settings', [S::class, 'settings']);
    Route::put('settings/{key}', [S::class, 'setting'])->whereIn('key', ['default_department_id', 'attachment_policy', 'spp_reviewers', 'ope_types', 'po_integration_enabled', 'material_units', 'currencies', 'quantity_format']);
    Route::post('numbering', [S::class, 'configureNumber']);
    Route::post('numbering/preview', [S::class, 'previewNumber']);
    Route::prefix('completion/{project}')->whereNumber('project')->group(function () {
        $c = WorkCompletionController::class;
        Route::get('', [$c, 'index']);
        Route::post('tests', [$c, 'test']);
        Route::post('tests/{test}/verify', [$c, 'verifyTest'])->whereNumber('test');
        Route::post('findings', [$c, 'finding']);
        Route::post('findings/{finding}/action', [$c, 'resolveFinding'])->whereNumber('finding');
        Route::post('handovers', [$c, 'handover']);
        Route::post('handovers/{handover}/action', [$c, 'handoverAction'])->whereNumber('handover');
        Route::post('closeouts', [$c, 'closeout']);
        Route::post('closeouts/{closeout}/decision', [$c, 'decideCloseout'])->whereNumber('closeout');
        Route::post('closeouts/{closeout}/followups', [$c, 'followup'])->whereNumber('closeout');
        Route::post('closeouts/{closeout}/followups/{followup}/decision', [$c, 'reviewFollowup'])->whereNumber(['closeout', 'followup']);
    });
    Route::prefix('procurement/{project}')->whereNumber('project')->group(function () {
        $c = ManualProcurementController::class;
        Route::get('', [$c, 'index']);
        Route::post('orders', [$c, 'save']);
        Route::patch('orders/{order}', [$c, 'save'])->whereNumber('order');
        Route::post('orders/{order}/decision', [$c, 'decide'])->whereNumber('order');
        Route::get('orders/{order}/history', [$c, 'history'])->whereNumber('order');
        Route::post('orders/{order}/receipts', [$c, 'receipt'])->whereNumber('order');
        Route::post('orders/{order}/receipts/{receipt}/decision', [$c, 'verify'])->whereNumber(['order', 'receipt']);
    });
    Route::get('budget/projects', [MaterialPlanningController::class, 'budgetCatalog']);
    Route::prefix('materials/{project}')->whereNumber('project')->group(function () {
        $c = MaterialPlanningController::class;
        Route::get('', [$c, 'index']);
        Route::post('items', [$c, 'item']);
        Route::post('items/batch', [$c, 'items']);
        Route::patch('items/{item}', [$c, 'item'])->whereNumber('item');
        Route::post('items/{item}/process', [$c, 'process'])->whereNumber('item');
        Route::post('revisions/{revision}/resolve', [$c, 'resolve'])->whereNumber('revision');
        Route::post('spp', [$c, 'spp']);
        Route::get('spp/{spp}', [$c, 'sppDetail'])->whereNumber('spp');
        Route::patch('spp/{spp}', [$c, 'sppCorrect'])->whereNumber('spp');
        Route::post('spp/{spp}/action', [$c, 'sppAction'])->whereNumber('spp');
        Route::get('budgets', [$c, 'budgets']);
        Route::get('budgets/preview', [$c, 'budgetPreview']);
        Route::post('budgets', [$c, 'budget']);
        Route::post('budgets/approve', [$c, 'approveBudgets']);
        Route::post('budgets/{budget}/action', [$c, 'budgetAction'])->whereNumber('budget');
    });
    Route::prefix('{kind}')->whereIn('kind', ['ope', 'project'])->group(function () {
        Route::get('', [W::class, 'index']);
        Route::post('', [W::class, 'create']);
        Route::get('{id}', [W::class, 'show'])->whereNumber('id');
        Route::patch('{id}', [W::class, 'update'])->whereNumber('id');
        Route::post('{id}/actions/{action}', [W::class, 'transition'])->whereNumber('id')->whereIn('action', ['submit', 'review', 'approve', 'return', 'reject', 'assign', 'work-status', 'cancel-own', 'request-return', 'request-cancellation', 'approve-cancellation', 'reject-cancellation', 'set-target', 'revision-propose', 'revision-manager-approve', 'revision-client-approve', 'revision-reject', 'carry-over', 'progress-update', 'postpone', 'resume', 'cancel-draft']);
        Route::post('{id}/members', [W::class, 'member'])->whereNumber('id');
        Route::get('{id}/files', [WorkDocumentController::class, 'index'])->whereNumber('id');
        Route::post('{id}/files', [WorkDocumentController::class, 'upload'])->whereNumber('id')->middleware('throttle:6,1,engineering-uploads:')->name('engineering.work.files.store');
        Route::get('{id}/files/{file}', [WorkDocumentController::class, 'download'])->whereNumber(['id', 'file']);
        Route::get('{id}/plan', [W::class, 'plan'])->whereNumber('id');
        Route::get('{id}/plan/history', [W::class, 'planHistory'])->whereNumber('id');
        Route::get('{id}/plan/history/{version}', [W::class, 'planHistory'])->whereNumber(['id', 'version']);
        Route::get('{id}/client-progress', [W::class, 'clientProgress'])->whereNumber('id');
        Route::put('{id}/plan', [W::class, 'savePlan'])->whereNumber('id');
        Route::post('{id}/milestones/{key}', [W::class, 'milestone'])->whereNumber('id')->where('key', '[A-Za-z0-9_.-]+');
        Route::post('{id}/tasks/{task}/{action}', [W::class, 'task'])->whereNumber(['id', 'task'])->whereIn('action', ['report', 'verify']);
    });
});
