<?php

use App\Http\Controllers\Api\Public\BlogController;
use App\Http\Controllers\Api\Public\CategoryController;
use App\Http\Controllers\Api\Public\FaqController;
use App\Http\Controllers\Api\Public\InquiryController;
use App\Http\Controllers\Api\Public\LegalPageController;
use App\Http\Controllers\Api\Public\RedirectController;
use App\Http\Controllers\Api\Public\ServiceController;
use App\Http\Controllers\Api\Public\SettingsController;
use App\Http\Controllers\Api\Public\SitemapController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
|--------------------------------------------------------------------------
| Public read-only API (Phase 7)
|--------------------------------------------------------------------------
| Anonymous, throttled and cache-friendly. No authentication or CSRF token is
| needed; only visible (active / published) content is ever returned.
*/
Route::withoutMiddleware([EnsureFrontendRequestsAreStateful::class])->group(function () {
    Route::middleware(['throttle:public-api', 'public.cache'])->group(function () {
        Route::get('/settings', [SettingsController::class, 'show']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{categorySlug}', [CategoryController::class, 'show']);

        Route::get('/services', [ServiceController::class, 'index']);
        Route::get('/categories/{categorySlug}/services/{serviceSlug}', [ServiceController::class, 'show']);

        Route::get('/faqs', [FaqController::class, 'index']);

        Route::get('/blogs', [BlogController::class, 'index']);
        Route::get('/blogs/{slug}', [BlogController::class, 'show']);

        Route::get('/legal-pages/{slug}', [LegalPageController::class, 'show']);

        Route::get('/sitemap', [SitemapController::class, 'index']);
        Route::get('/redirects', [RedirectController::class, 'show']);
    });

    // Guest inquiry (Phase 8): JSON only, strictly throttled, stateless (no session/CSRF).
    Route::post('/inquiries', [InquiryController::class, 'store'])
        ->middleware(['throttle:inquiries', 'json.only']);
});
