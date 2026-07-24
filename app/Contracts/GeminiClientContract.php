<?php

declare(strict_types=1);

namespace App\Contracts;

interface GeminiClientContract
{
    /**
     * @return array<string, mixed>
     */
    public function generateJson(string $prompt): array;

    /**
     * Upload a media file via the Gemini Files API and return its ACTIVE file URI.
     * Handles the resumable upload and waits until Google finishes processing it.
     */
    public function uploadFile(string $contents, string $mimeType, string $displayName): string;

    /**
     * Generate JSON from an instruction plus a previously uploaded file URI.
     *
     * @return array<string, mixed>
     */
    public function generateJsonFromFile(string $instruction, string $fileUri, string $mimeType): array;
}
