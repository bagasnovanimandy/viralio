<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GeneratedClip;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves clip artifacts from the (private) storage disk behind auth, so the UI
 * can preview/download without exposing the disk publicly.
 */
class MediaController extends Controller
{
    public function clipPreview(GeneratedClip $clip): StreamedResponse
    {
        return $this->stream($clip->video_path, 'video/mp4');
    }

    public function clipDownload(GeneratedClip $clip): StreamedResponse
    {
        abort_if($clip->video_path === null || ! $this->disk()->exists($clip->video_path), 404);

        $name = str($clip->title)->slug()->append('.mp4')->toString();

        return $this->disk()->download($clip->video_path, $name);
    }

    public function clipThumbnail(GeneratedClip $clip): StreamedResponse
    {
        return $this->stream($clip->thumbnail_path, 'image/jpeg');
    }

    private function stream(?string $path, string $contentType): StreamedResponse
    {
        abort_if($path === null || ! $this->disk()->exists($path), 404);

        return $this->disk()->response($path, null, ['Content-Type' => $contentType]);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
