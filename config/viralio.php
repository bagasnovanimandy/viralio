<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    | Disk used for every generated artifact. Switching to S3 is a matter of
    | pointing this at an S3 disk in config/filesystems.php — no code changes.
    */
    'disk' => env('VIRALIO_STORAGE_DISK', 'local'),

    'paths' => [
        'videos' => 'videos',
        'audio' => 'audio',
        'clips' => 'clips',
        'thumbnails' => 'thumbnails',
        'subtitles' => 'subtitles',
    ],

    /*
    |--------------------------------------------------------------------------
    | External binaries
    |--------------------------------------------------------------------------
    */
    'binaries' => [
        'ffmpeg' => env('FFMPEG_PATH', '/usr/bin/ffmpeg'),
        'ffprobe' => env('FFPROBE_PATH', '/usr/bin/ffprobe'),
        'yt_dlp' => env('YTDLP_PATH', '/usr/local/bin/yt-dlp'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Gemini
    |--------------------------------------------------------------------------
    */
    'gemini' => [
        'api_key' => env('GOOGLE_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 180),
        // Transcribing an audio chunk can take a few minutes, well beyond the
        // quick text (highlight) requests — give file-based calls their own budget.
        'file_timeout' => (int) env('GEMINI_FILE_TIMEOUT', 600),
        // Upload + server-side processing window for large audio via the Files API.
        'upload_timeout' => (int) env('GEMINI_UPLOAD_TIMEOUT', 900),
        // Output-token budget per request (Gemini 2.5 Flash supports up to 65536).
        'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 65536),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transcription
    |--------------------------------------------------------------------------
    | Swap the driver without touching the pipeline. Implementations live in
    | App\Services\Transcription and are resolved by TranscriptionManager.
    */
    'transcription' => [
        // whisper = audio-derived timestamps (subtitles stay in sync).
        // gemini  = LLM transcription (timings are approximate).
        'driver' => env('TRANSCRIPTION_DRIVER', 'whisper'),

        // faster-whisper (CPU) — the default, sync-accurate backend.
        'whisper' => [
            'python' => env('WHISPER_PYTHON', 'python3'),
            'script' => env('WHISPER_SCRIPT', '/usr/local/bin/transcribe.py'),
            'model' => env('WHISPER_MODEL', 'small'),
            'compute_type' => env('WHISPER_COMPUTE_TYPE', 'int8'),
            'download_root' => env('WHISPER_DOWNLOAD_ROOT', '/usr/local/share/whisper'),
        ],

        // Gemini driver only: long audio is split into chunks of this length.
        'chunk_seconds' => (int) env('TRANSCRIPTION_CHUNK_SECONDS', 600),
        // Per-chunk transcription attempts before the chunk is skipped.
        'chunk_attempts' => (int) env('TRANSCRIPTION_CHUNK_ATTEMPTS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Clip generation defaults
    |--------------------------------------------------------------------------
    */
    'clips' => [
        'min_duration' => (int) env('VIRALIO_CLIP_MIN_DURATION', 20),
        'target_duration' => (int) env('VIRALIO_CLIP_TARGET_DURATION', 30),
        'max_duration' => (int) env('VIRALIO_CLIP_MAX_DURATION', 45),
        'max_count' => (int) env('VIRALIO_CLIP_MAX_COUNT', 10),
        'resolution' => env('VIRALIO_CLIP_RESOLUTION', '1080x1920'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Vertical reframing (speaker-aware crop)
    |--------------------------------------------------------------------------
    | When enabled, clips are cropped to 9:16 following the active speaker via
    | the Python reframer. Falls back to blurred-pad automatically on failure or
    | when no faces are found (e.g. slides / screen-share).
    */
    'reframe' => [
        'enabled' => (bool) env('REFRAME_ENABLED', true),
        'python' => env('REFRAME_PYTHON', 'python3'),
        'script' => env('REFRAME_SCRIPT', '/usr/local/bin/reframe.py'),
        'model' => env('REFRAME_MODEL', '/usr/local/share/mediapipe/face_landmarker.task'),
        'analysis_fps' => (int) env('REFRAME_ANALYSIS_FPS', 8),
        // Per-frame low-pass factor for the crop pan (lower = smoother/slower).
        'smoothing' => (float) env('REFRAME_SMOOTHING', 0.12),
        'timeout' => (int) env('REFRAME_TIMEOUT', (int) env('VIRALIO_JOB_TIMEOUT', 3600)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Subtitle styling (ffmpeg subtitles filter / ASS force_style)
    |--------------------------------------------------------------------------
    */
    'subtitles' => [
        // Rendered via ASS at the clip resolution, so sizes are in output pixels.
        'font' => env('VIRALIO_SUBTITLE_FONT', 'Bebas Neue'),
        'font_size' => (int) env('VIRALIO_SUBTITLE_SIZE', 72),
        // ASS colours are &HAABBGGRR. Yellow text, black outline.
        'primary_color' => env('VIRALIO_SUBTITLE_COLOR', '&H0000FFFF'),
        'outline_color' => env('VIRALIO_SUBTITLE_OUTLINE', '&H00000000'),
        'outline' => (int) env('VIRALIO_SUBTITLE_OUTLINE_WIDTH', 5),
        'shadow' => (int) env('VIRALIO_SUBTITLE_SHADOW', 1),
        'bold' => (int) env('VIRALIO_SUBTITLE_BOLD', 1),
        'alignment' => (int) env('VIRALIO_SUBTITLE_ALIGNMENT', 2),
        // Distance (px) of the subtitle from the bottom edge — higher = further up.
        // Kept clear of the YouTube Shorts bottom overlay (channel handle, title,
        // description, action buttons). Tune it on the Settings page.
        'margin_v' => (int) env('VIRALIO_SUBTITLE_MARGIN_V', 320),
        'uppercase' => (bool) env('VIRALIO_SUBTITLE_UPPERCASE', true),
        // Max characters per caption line (0 = auto from width + font size).
        // Captions are split into short single-line cues so they never wrap.
        'max_line_chars' => (int) env('VIRALIO_SUBTITLE_MAX_CHARS', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | API cost estimation
    |--------------------------------------------------------------------------
    | Gemini is billed per token. Prices are USD per 1,000,000 tokens for the
    | configured model (defaults suit Gemini 2.5 Flash) and are editable on the
    | Settings page. `avg_*` values estimate cost for legacy usage recorded before
    | token tracking existed. `usd_to_idr` converts the estimate to Rupiah.
    */
    'cost' => [
        'gemini' => [
            'input_per_million' => (float) env('GEMINI_PRICE_INPUT', 0.30),
            'output_per_million' => (float) env('GEMINI_PRICE_OUTPUT', 2.50),
            'avg_input_tokens' => (int) env('GEMINI_AVG_INPUT_TOKENS', 8000),
            'avg_output_tokens' => (int) env('GEMINI_AVG_OUTPUT_TOKENS', 1500),
        ],
        'usd_to_idr' => (float) env('USD_TO_IDR', 16000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue behaviour for the processing pipeline
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'connection' => env('VIRALIO_QUEUE_CONNECTION', 'redis'),
        'name' => env('VIRALIO_QUEUE_NAME', 'video-processing'),
        'tries' => (int) env('VIRALIO_JOB_TRIES', 3),
        'backoff' => (int) env('VIRALIO_JOB_BACKOFF', 30),
        'timeout' => (int) env('VIRALIO_JOB_TIMEOUT', 3600),
    ],
];
