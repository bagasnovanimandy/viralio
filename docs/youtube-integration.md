# YouTube Integration

Connect a YouTube channel via Google OAuth2 and publish generated clips as Shorts
directly from the Viralio admin — queued, retryable, with analytics sync.

---

## 1. Create a Google Cloud project

1. Go to <https://console.cloud.google.com/> and create a new project (or pick one).
2. Note the project name; everything below happens inside it.

## 2. Enable the YouTube Data API v3

1. **APIs & Services → Library**.
2. Search **“YouTube Data API v3”** → **Enable**.

## 3. Configure the OAuth consent screen

1. **APIs & Services → OAuth consent screen**.
2. User type **External** (or Internal for a Workspace org).
3. Fill app name, support email, developer email.
4. **Scopes** — you can leave the defaults; the app requests these at runtime:
   - `.../auth/youtube.upload`
   - `.../auth/youtube.readonly`
   - `.../auth/youtube.force-ssl`
5. While the app is in **Testing**, add every Google account that will connect a
   channel under **Test users** (otherwise consent is blocked).

## 4. Create an OAuth client (Web application)

1. **APIs & Services → Credentials → Create Credentials → OAuth client ID**.
2. Application type **Web application**.
3. **Authorized redirect URIs** — add exactly:
   ```
   {APP_URL}/oauth/youtube/callback
   ```
   e.g. `http://localhost:8080/oauth/youtube/callback` locally, or your production
   `https://…/oauth/youtube/callback`. It must match character-for-character.
4. Create → copy the **Client ID** and **Client Secret**.

## 5. Configure Viralio

Two ways (the Settings page wins over env):

### Option A — Settings page (recommended)
Admin → **YouTube → Settings**:
- Client ID
- Client Secret (stored encrypted)
- Redirect URI (`{APP_URL}/oauth/youtube/callback`)
- Default category / privacy

### Option B — environment
```dotenv
GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxx
GOOGLE_REDIRECT_URI=http://localhost:8080/oauth/youtube/callback
YOUTUBE_DEFAULT_CATEGORY=22
YOUTUBE_DEFAULT_PRIVACY=private
```
Run `php artisan config:clear` after editing env.

## 6. Connect a channel

1. Admin → **YouTube → Connected Accounts → Connect Account**.
2. Complete the Google consent screen and pick the channel.
3. You’re returned to the panel with the channel listed as **Connected** (name +
   thumbnail). Tokens (access + refresh) are stored encrypted; you will **not** be
   asked to log in again as long as the refresh token stays valid.

## 7. Upload a clip

1. Admin → **Generated Clips**. On a **Completed** clip, click **Upload to YouTube**.
2. Fill the form: Title, Description, Tags, Category, Privacy, Target Channel, and an
   optional **Schedule Publish** time.
3. Submit → an upload job is queued (**YouTube → Upload Queue**). Progress updates
   live; on success the video appears under **Upload History** with its URL.
   - Leave *Schedule Publish* empty to upload now.
   - A future time delays the queued job until then (no cron needed).

## 8. Retry a failed upload

**YouTube → Upload Queue** → **Retry** on a failed row. This re-runs the *same* job
(keeping its metadata and history) — it does not create a new upload.

## 9. Sync analytics

- Automatic: a scheduled job refreshes views/likes/comments hourly for every
  connected channel (requires the scheduler / `schedule:work` — the `scheduler`
  container runs it in Docker).
- Manual: **YouTube → Upload History → Sync Analytics**.

## 10. Auto token refresh & reconnect

- Before every upload (and hourly for soon-to-expire tokens) the access token is
  refreshed automatically via the stored refresh token.
- If a refresh fails (revoked/expired refresh token), the account is marked
  **Reconnect Required** and a notification is sent. Use **Reconnect** on the account
  row to re-run consent.

## 11. Debugging

| Symptom | Where to look |
| --- | --- |
| Upload stuck / failing | **Laravel Horizon** (`/horizon`) → the `video-processing` queue; the job is `UploadYoutubeVideoJob`. |
| Error detail on a job | Upload Queue → **View Error** (also `upload_jobs.error_message`). |
| OAuth “redirect_uri_mismatch” | The redirect URI in Google Cloud must equal `{APP_URL}/oauth/youtube/callback` exactly (scheme, host, port, path). |
| “OAuth not configured” | Set Client ID/Secret on the Settings page (or env) and `config:clear`. |
| Consent blocked | Add the Google account under **Test users** on the consent screen. |
| Quota exceeded | YouTube Data API has a daily quota (uploads cost ~1600 units). Retries back off automatically; wait for quota reset or request more in Cloud Console. |
| Reconnect required | The refresh token was revoked — click **Reconnect** on the account. |

### Optional: shrink the Google SDK
`google/apiclient-services` ships stubs for *every* Google API. To keep only YouTube,
add to `composer.json` and re-run `composer update`:
```json
"scripts": { "pre-autoload-dump": ["Google\\Task\\Composer::cleanup"] },
"extra": { "google/apiclient-services": ["YouTube"] }
```

---

## Architecture (for maintainers)

- **Config/credentials:** `config/youtube.php` (defaults/env) resolved by
  `App\Services\Youtube\YouTubeConfig` (DB Settings first). Client built by
  `GoogleClientFactory`.
- **OAuth:** `routes/web.php` (`oauth.youtube.*`) → `YouTubeOAuthController` →
  `YouTubeOAuthService` + `YouTubeChannelService` → `YoutubeAccountRepository`.
- **Upload:** `CreateUploadJobAction` → `UploadSchedulerService` → `UploadYoutubeVideoJob`
  → `TokenRefreshService` + `YouTubeUploadService` (resumable/chunked) →
  `UploadRepository`.
- **Analytics:** `SyncYoutubeAnalyticsJob` → `YouTubeAnalyticsService` →
  `AnalyticsRepository`. Scheduled hourly in `routes/console.php`.
- **Data:** `youtube_accounts`, `upload_jobs`, `youtube_uploads`. Enums:
  `UploadStatus`, `YoutubeAccountStatus`, `YoutubePrivacy`, `YoutubeCategory`.
- **UI:** Filament group **YouTube** — `YoutubeAccountResource`, `UploadQueueResource`,
  `YoutubeUploadResource`, `YoutubeSettings` page, `YoutubeStatsOverview` widget, and the
  **Upload to YouTube** action on `GeneratedClipsTable`.
