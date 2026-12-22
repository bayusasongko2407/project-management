<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        abort_unless(app()->environment(['local', 'testing']) && auth()->user()->active, 403);

        return redirect('/work');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/engineering-web.php';
