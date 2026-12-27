# Viralio — AI Video Clipper CMS

Turn long YouTube videos into scored vertical short clips (Shorts / Reels / TikTok) automatically.
Paste a URL → Viralio downloads it, transcribes the audio, asks Google Gemini for the strongest
highlights, then cuts, reframes (9:16), subtitles, and thumbnails each clip — all through a queued
pipeline driven from a Filament admin panel.

Built with **Laravel 12 · PHP 8.4 · Filament v4 · PostgreSQL · Redis · Horizon · FFmpeg · yt-dlp · Gemini**.

---

## Quick start (Docker)

Everything is containerized. You only need Docker + the Compose plugin.

### Local (your own machine, no domain)

```bash
cp .env.example .env         # then set GOOGLE_API_KEY (or add a key in Settings later)
docker compose -f docker-compose.yml -f docker-compose.local.yml up -d --build
```

`docker-compose.local.yml` publishes nginx on port **8080** and keeps Caddy switched off, so no
domain or TLS certificate is needed. Open **http://localhost:8080**.

### Server (public domain with HTTPS)

1. Point your domain's DNS (A record) at the server and open ports 80 and 443.
2. In `.env` set `APP_DOMAIN=your.domain`, `APP_URL=https://your.domain`, `TLS_EMAIL`,
   `APP_ENV=production`, `APP_DEBUG=false`, and a strong `ADMIN_PASSWORD`.
3. Start the stack with the base file only:

```bash
docker compose up -d --build
```

Caddy obtains and renews a Let's Encrypt certificate automatically and proxies to nginx over the
internal Docker network. Open **https://your.domain**.

### Services

The `app` container waits for PostgreSQL, runs migrations + seeders, links storage, and caches
config. Services that come up:

| Service     | Purpose                                         | Host port                  |
|-------------|-------------------------------------------------|----------------------------|
| `caddy`     | Public TLS reverse proxy (Let's Encrypt)        | 80, 443 (server only)      |
| `nginx`     | Web server → Filament panel + API               | 8080 (local only), else internal |
| `app`       | PHP-FPM (Laravel, ffmpeg, yt-dlp baked in)      | —                          |
| `horizon`   | Queue worker for the processing pipeline        | —                          |
| `scheduler` | `schedule:work` (Horizon snapshots, prune)      | —                          |
| `postgres`  | Database                                        | internal only              |
| `redis`     | Cache / queue / sessions                        | internal only              |

Log in with the seeded admin:

```
Email:    admin@viralio.test
Password: password
```

Set `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` **before first boot** — always change them on a
public server.

Horizon dashboard: `/horizon` (e.g. **http://localhost:8080/horizon** locally).

### First run

1. Go to **Configuration → Settings** and confirm the Gemini model / binary paths, or
   **Configuration → API Keys** to add your `GOOGLE_API_KEY`.
2. **Videos → New**, paste a YouTube URL, and submit.
3. Watch the pipeline progress on the video detail page and in Horizon. Clips appear under the
   **Clips** tab with inline preview + download when finished.

---

## Local development (without Docker)

Requires PHP 8.4+, Composer, Node, a database, Redis, plus `ffmpeg` and `yt-dlp` on `PATH`.

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve            # + `php artisan horizon` in another shell
```

Quality gates:

```bash
composer test        # PHPUnit
composer lint        # Pint (fix)   / composer lint:test (check only)
composer analyse     # PHPStan level 6 (Larastan)
composer check       # all three
```

---

## Architecture

Clean, layered, and framework-thin. Controllers and Filament pages delegate to **Actions**, which
orchestrate **Jobs**, **Services**, and **Repositories**. Everything heavy runs on the queue.

```
app/
├── Actions/Video/        CreateVideo, RegenerateHighlight, GenerateClip
├── Contracts/            YoutubeDownloader, VideoProcessor, TranscriptionInterface,
│                         HighlightAnalyzer, GeminiClientContract
├── DTO/                  VideoMetadataData, TranscriptData, HighlightData, ...
├── Enums/                VideoStatus, ClipStatus, ProcessingStep, LogStatus, TranscriptionProvider
├── Exceptions/           VideoProcessingException + Youtube/Gemini/Ffmpeg/Transcription/Validation
├── Jobs/                 the pipeline (see below)
├── Events/ · Listeners/  VideoProcessingStarted/Completed
├── Repositories/         Video, Highlight, Clip, Settings (+ Contracts)
├── Services/
│   ├── Youtube/          YoutubeDownloaderService  (yt-dlp wrapper)
│   ├── Ffmpeg/           FfmpegService             (ffmpeg wrapper)
│   ├── Gemini/           GeminiClient, GeminiService, Prompts (all prompts centralized)
│   ├── Transcription/    TranscriptionManager → GeminiTranscription | WhisperTranscription
│   ├── Subtitle/         SubtitleGenerator (SRT)
│   └── Logging/          ProcessingLogger
├── Support/              Time, YoutubeUrl, StoragePaths, ProcessRunner
└── Filament/             Resources, Pages (Settings), Widgets (Dashboard)
```

Bindings live in `App\Providers\DomainServiceProvider`. Swapping transcription providers or the
storage disk is a config change — no pipeline edits.

### Processing pipeline (all queued & retryable)

```
CreateVideoAction
  └─ Bus::chain:
       DownloadYoutubeJob → ExtractAudioJob → TranscribeAudioJob → AnalyzeHighlightJob
                                                                        │
                        Bus::batch (one chain per highlight) ───────────┘
                          GenerateClipJob → GenerateSubtitleJob → GenerateThumbnailJob
                                                                        │
                                                              FinishVideoJob (batch → then)
```

Every step writes a `processing_logs` entry and a `queue_histories` row, and marks the video/clip
status. Failures raise typed exceptions and mark the record failed without aborting sibling clips.

---

## Database

`videos`, `video_transcripts`, `video_highlights`, `generated_clips`, `processing_logs`,
`system_settings`, `api_keys`, `queue_histories` — all foreign-keyed, with soft deletes on
`videos` and `generated_clips`. API keys are encrypted at rest.

---

## REST API

Token-authenticated with Sanctum (`Authorization: Bearer <token>`).

| Method | Endpoint                     | Description                              |
|--------|------------------------------|------------------------------------------|
| POST   | `/api/videos`                | Submit a YouTube URL → starts processing |
| GET    | `/api/videos`                | List videos (paginated)                  |
| GET    | `/api/videos/{id}`           | Video with highlights + clips            |
| GET    | `/api/generated-clips`       | List clips (filter `video_id`, `status`) |
| POST   | `/api/regenerate-highlight`  | Re-run analysis (`video_id`)             |
| POST   | `/api/generate-clip`         | (Re)generate one clip (`highlight_id`)   |

---

## AI highlight engine

Gemini scores each candidate 0–100 on **hook, curiosity, emotion, education, entertainment,
shareability** plus an overall score, and returns strict JSON that is validated before persisting
(invalid output → `GeminiException`). Prompts live in `App\Services\Gemini\Prompts`.

---

## Configuration

`config/viralio.php` centralizes storage, binaries, Gemini, transcription, clip, subtitle, and
queue settings — all env-overridable and, where relevant, editable at runtime via **Settings**
(persisted to `system_settings` and cached).

Key env vars: `GOOGLE_API_KEY`, `GEMINI_MODEL`, `FFMPEG_PATH`, `FFPROBE_PATH`, `YTDLP_PATH`,
`TRANSCRIPTION_DRIVER`, `VIRALIO_CLIP_*`, `VIRALIO_JOB_*`.

### Switching to S3

Add an `s3` disk in `config/filesystems.php`, set `VIRALIO_STORAGE_DISK=s3` (or change it in
Settings). All artifacts already go through the disk abstraction.

---

## Roadmap seams

The structure leaves clean extension points for auto-caption/hashtag, social publishing
(TikTok/IG/YouTube), face/speaker detection, subtitle animation, multi-language, and SaaS
multi-tenancy / credits — none implemented yet, all non-invasive to add.
