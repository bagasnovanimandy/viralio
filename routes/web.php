<?php

declare(strict_types=1);

use App\Http\Controllers\MediaController;
use App\Http\Controllers\YouTubeOAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::middleware(['web', 'auth'])->prefix('media')->name('media.')->group(function (): void {
    Route::get('clips/{clip}/preview', [MediaController::class, 'clipPreview'])->name('clips.preview');
    Route::get('clips/{clip}/download', [MediaController::class, 'clipDownload'])->name('clips.download');
    Route::get('clips/{clip}/thumbnail', [MediaController::class, 'clipThumbnail'])->name('clips.thumbnail');
});

// Google OAuth2 connect flow for linking YouTube channels.
Route::middleware(['web', 'auth'])->prefix('oauth/youtube')->name('oauth.youtube.')->group(function (): void {
    Route::get('connect', [YouTubeOAuthController::class, 'connect'])->name('connect');
    Route::get('callback', [YouTubeOAuthController::class, 'callback'])->name('callback');
});
