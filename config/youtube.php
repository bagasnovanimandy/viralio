<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | OAuth client credentials
    |--------------------------------------------------------------------------
    | These are the env fallbacks. The runtime source of truth is the DB-backed
    | Settings (group `youtube`), resolved by App\Services\Youtube\YouTubeConfig,
    | so operators can change them in-admin without a redeploy.
    */
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/oauth/youtube/callback'),

    /*
    |--------------------------------------------------------------------------
    | OAuth scopes
    |--------------------------------------------------------------------------
    | upload      → publish videos. readonly/force-ssl → read channel + analytics
    | and manage (delete) uploaded videos.
    */
    'scopes' => [
        'https://www.googleapis.com/auth/youtube.upload',
        'https://www.googleapis.com/auth/youtube.readonly',
        'https://www.googleapis.com/auth/youtube.force-ssl',
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload defaults
    |--------------------------------------------------------------------------
    | YouTube categoryId 22 = "People & Blogs". Privacy defaults to private so an
    | accidental upload is never public.
    */
    'defaults' => [
        'category' => (string) env('YOUTUBE_DEFAULT_CATEGORY', '22'),
        'privacy' => env('YOUTUBE_DEFAULT_PRIVACY', 'private'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Resumable upload behaviour
    |--------------------------------------------------------------------------
    | Videos are streamed to YouTube in chunks so progress can be reported and
    | large files never buffer fully in memory.
    */
    'upload' => [
        'chunk_size' => (int) env('YOUTUBE_CHUNK_SIZE', 1024 * 1024 * 5),
        'retry' => (int) env('YOUTUBE_RETRY_COUNT', 3),
    ],
];
