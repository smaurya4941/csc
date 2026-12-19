<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

require __DIR__.'/api/public.php';
require __DIR__.'/api/admin.php';
