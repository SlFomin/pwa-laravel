<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Workbench\App\Http\Controllers\DemoController;

Route::middleware(['web', 'pwa.inertia'])->group(function () {
    Route::get('/', [DemoController::class, 'index'])->name('home');
    Route::get('/offline', [DemoController::class, 'offline'])->name('offline');
});
