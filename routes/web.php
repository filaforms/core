<?php

use FilaForms\Core\Http\Controllers\FileDownloadController;
use FilaForms\Core\Http\Controllers\PublicFormController;
use FilaForms\Core\Support\Utils;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FilaForms Routes
|--------------------------------------------------------------------------
*/

// Signed file download route (works for both local and S3 disks)
Route::middleware('web')
    ->prefix(Utils::getRoutePrefix())
    ->name('filaforms.')
    ->group(function () {
        Route::get('files/{path}', FileDownloadController::class)
            ->where('path', '.*')
            ->name('files.download');
    });

if (Utils::areRoutesEnabled()) {
    Route::domain(Utils::getRouteDomain())
        ->middleware(Utils::getRouteMiddleware())
        ->prefix(Utils::getRoutePrefix())
        ->name('filaforms.public.')
        ->group(function () {
            // ULID-based access - globally unique form identification
            Route::get('{ulid}', [PublicFormController::class, 'show'])
                ->where('ulid', '[0-9A-Za-z]{26}')  // Standard ULID format
                ->name('show');
        });
}
