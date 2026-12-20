<?php

use Illuminate\Support\Facades\Route;
use WebduoNederland\BackboneAgent\Controllers\ComposerOutdatedController;
use WebduoNederland\BackboneAgent\Controllers\DatabaseDumpController;
use WebduoNederland\BackboneAgent\Controllers\InfoController;
use WebduoNederland\BackboneAgent\Controllers\ServerUsageController;
use WebduoNederland\BackboneAgent\Middleware\VerifyApiTokenMiddleware;

Route::prefix('v1')->middleware(VerifyApiTokenMiddleware::class)->group(function (): void {
    Route::get('info', [InfoController::class, 'get']);

    Route::get('composer-outdated', [ComposerOutdatedController::class, 'get']);

    Route::get('server-usage', [ServerUsageController::class, 'get']);

    Route::post('database-dump/start', [DatabaseDumpController::class, 'start']);
});
