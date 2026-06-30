<?php

use Illuminate\Support\Facades\Route;
use Nawasara\Uptime\Livewire\Monitor\Index as MonitorIndex;
use Spatie\Permission\Middleware\PermissionMiddleware;

Route::middleware(['web', 'auth'])->prefix('nawasara-uptime')->group(function () {
    Route::get('monitors', MonitorIndex::class)
        ->middleware(PermissionMiddleware::using('uptime.monitor.view'))
        ->name('nawasara-uptime.monitors');
});
