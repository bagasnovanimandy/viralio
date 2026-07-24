<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ClipController;
use App\Http\Controllers\Api\GeneratedClipController;
use App\Http\Controllers\Api\HighlightController;
use App\Http\Controllers\Api\VideoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request) => $request->user());

    Route::get('videos', [VideoController::class, 'index']);
    Route::post('videos', [VideoController::class, 'store']);
    Route::get('videos/{video}', [VideoController::class, 'show']);

    Route::get('generated-clips', [GeneratedClipController::class, 'index']);

    Route::post('regenerate-highlight', [HighlightController::class, 'regenerate']);
    Route::post('generate-clip', [ClipController::class, 'generate']);
});
