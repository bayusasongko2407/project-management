<?php

use App\Http\Controllers\WorkWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/work/{module?}/{record?}', WorkWorkspaceController::class)->where('module', 'overview|ope|project|rab|spp|po|receipts|assets|budget|reports|configuration|accounts|notices|audit|approvals')->where('record', '[0-9]+|create')->name('engineering.work');
});
