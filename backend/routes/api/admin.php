<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\BlogController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\FaqController;
use App\Http\Controllers\Api\Admin\InquiryController;
use App\Http\Controllers\Api\Admin\LegalPageController;
use App\Http\Controllers\Api\Admin\MediaController;
use App\Http\Controllers\Api\Admin\ServiceController;
use App\Http\Controllers\Api\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API (Phase 9)
|--------------------------------------------------------------------------
| First-party SPA only: Sanctum's stateful middleware supplies the session and
| CSRF validation for requests from the configured frontend origin. Every route
| except login requires an authenticated, explicitly authorised admin. There is
| no registration and no password-reset route.
*/
Route::prefix('admin')->middleware('admin.private')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:admin-login');

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::patch('/password', [AuthController::class, 'changePassword'])->middleware('throttle:admin-password');
        Route::get('/dashboard', DashboardController::class);

        // Management modules (Phase 10).
        Route::middleware('throttle:admin-api')->group(function () {
            Route::apiResource('categories', CategoryController::class)->whereNumber('category');
            Route::apiResource('services', ServiceController::class)->whereNumber('service');
            Route::apiResource('faqs', FaqController::class)->whereNumber('faq');
            Route::apiResource('blogs', BlogController::class)->whereNumber('blog');

            Route::get('/legal-pages', [LegalPageController::class, 'index']);
            Route::get('/legal-pages/{slug}', [LegalPageController::class, 'show']);
            Route::patch('/legal-pages/{slug}', [LegalPageController::class, 'update']);

            Route::get('/settings', [SettingsController::class, 'show']);
            Route::patch('/settings', [SettingsController::class, 'update']);

            Route::get('/media', [MediaController::class, 'index']);
            Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:admin-upload');
            Route::get('/media/{media}', [MediaController::class, 'show'])->whereNumber('media');
            Route::patch('/media/{media}', [MediaController::class, 'update'])->whereNumber('media');
            Route::delete('/media/{media}', [MediaController::class, 'destroy'])->whereNumber('media');

            Route::get('/inquiries', [InquiryController::class, 'index']);
            Route::get('/inquiries/{inquiry}', [InquiryController::class, 'show'])->whereNumber('inquiry');
            Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->whereNumber('inquiry');
            Route::get('/inquiries/{inquiry}/notes', [InquiryController::class, 'notes'])->whereNumber('inquiry');
            Route::post('/inquiries/{inquiry}/notes', [InquiryController::class, 'storeNote'])->whereNumber('inquiry');
        });
    });
});
