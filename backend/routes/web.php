<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AiStudioImagePreviewController;
use App\Http\Controllers\Admin\FeatureImagePreviewController;
use App\Http\Controllers\GoogleOAuthController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->prefix('auth/google')->name('google.oauth.')->group(function () {
    Route::get('/', [GoogleOAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('redirect');
    Route::get('/callback', [GoogleOAuthController::class, 'callback'])->middleware('throttle:10,1')->name('callback');
    Route::get('/status', [GoogleOAuthController::class, 'status'])->middleware('throttle:30,1')->name('status');
    Route::delete('/', [GoogleOAuthController::class, 'disconnect'])->middleware('throttle:5,1')->name('disconnect');
});

Route::get('/admin/ai-studio/jobs/{job}/preview', AiStudioImagePreviewController::class)
    ->middleware([\Filament\Http\Middleware\SetUpPanel::class.':admin', \Filament\Http\Middleware\Authenticate::class, 'throttle:60,1'])
    ->name('ai-studio.preview');

Route::get('/admin/feature-images/{job}/preview', FeatureImagePreviewController::class)
    ->middleware([\Filament\Http\Middleware\SetUpPanel::class.':admin', \Filament\Http\Middleware\Authenticate::class, 'throttle:60,1'])
    ->name('feature-images.preview');
