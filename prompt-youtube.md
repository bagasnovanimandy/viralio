# Implement YouTube Shorts Integration for Viralio CMS

Saya ingin Anda mengimplementasikan fitur **YouTube Integration** pada project Laravel Filament bernama **Viralio**.

Project ini merupakan AI Video Clipper yang telah berhasil menghasilkan video Shorts menggunakan Gemini AI dan FFmpeg.

Sekarang saya ingin menambahkan fitur agar administrator dapat menghubungkan akun YouTube dan meng-upload video Shorts langsung dari CMS.

---

# Goal

Implementasikan sistem upload YouTube yang scalable, clean architecture, dan production-ready.

Jangan membuat implementasi sederhana.

Gunakan Laravel Best Practice.

---

# Tech Stack

* Laravel 12
* PHP 8.3+
* Filament v4
* Laravel Queue
* Laravel Horizon
* FFmpeg (sudah tersedia)
* Gemini API (sudah tersedia)
* PostgreSQL
* Google OAuth2
* YouTube Data API v3

---

# Main Features

Implementasikan fitur berikut.

## 1. Connect YouTube Account

Tambahkan menu baru:

YouTube

Berisi:

* Connected Accounts
* Upload Queue
* Upload History
* Settings

Administrator dapat:

* Login menggunakan Google OAuth
* Memilih YouTube Channel
* Menyimpan Access Token
* Menyimpan Refresh Token
* Menyimpan Expired Time
* Menyimpan Channel ID
* Menyimpan Channel Name
* Menyimpan Thumbnail Channel

Jangan pernah meminta login ulang apabila token dapat di-refresh.

---

## 2. Database

Buat migration dan model.

youtube_accounts

Kolom minimal:

* id
* user_id
* channel_id
* channel_name
* channel_thumbnail
* access_token
* refresh_token
* expires_at
* scopes
* status
* created_at
* updated_at

---

upload_jobs

Kolom:

* id
* clip_id
* youtube_account_id
* status
* progress
* scheduled_at
* published_at
* error_message
* created_at
* updated_at

---

youtube_uploads

Kolom:

* id
* upload_job_id
* youtube_video_id
* youtube_url
* title
* description
* tags
* privacy_status
* category
* duration
* uploaded_at
* created_at
* updated_at

---

## 3. OAuth Flow

Implementasikan OAuth Google.

Flow:

Connect Account

↓

Google Login

↓

Approve Permission

↓

Callback

↓

Save Token

↓

Save Channel Information

↓

Return to Filament

Gunakan refresh token.

Jangan meminta login setiap upload.

---

## 4. Upload Workflow

Administrator dapat memilih Clip.

Klik:

Upload to YouTube

Kemudian muncul form.

Field:

Title

Description

Tags

Category

Privacy

Schedule Publish

Target Channel

Video sudah tersedia hasil generate FFmpeg.

Tidak perlu generate ulang.

---

## 5. Queue System

Upload HARUS menggunakan Queue.

Jangan upload secara synchronous.

Workflow:

Create Upload Job

↓

Queue

↓

Refresh Token

↓

Upload Video

↓

Wait Processing

↓

Save Video ID

↓

Save URL

↓

Update Status

↓

Finished

Gunakan Horizon.

---

## 6. Upload Status

Status:

Waiting

Uploading

Processing

Published

Failed

Cancelled

Progress harus dapat ditampilkan di Filament.

---

## 7. Retry

Jika upload gagal:

Administrator dapat klik:

Retry Upload

Tidak perlu membuat upload baru.

---

## 8. Auto Refresh Token

Jika Access Token expired.

Refresh otomatis.

Jika Refresh Token gagal.

Status menjadi:

Reconnect Required

---

## 9. Upload History

Halaman upload history menampilkan:

Thumbnail

Title

Published Time

Views

Likes

Comments

Video URL

Status

Channel

---

## 10. Analytics Sync

Buat Job.

SyncYoutubeAnalyticsJob

Mengambil:

Views

Likes

Comments

Favorite Count

Published Date

Duration

Simpan ke database.

---

## 11. Upload Scheduler

Jika Schedule Publish dipilih.

Upload mengikuti waktu tersebut.

Gunakan Queue.

Jangan menggunakan Cron manual.

---

## 12. Dashboard Widget

Tambahkan widget Filament.

Menampilkan:

Connected Channels

Today's Upload

Published Today

Failed Upload

Queue

Total Views

Total Videos

---

## 13. Services

Pisahkan seluruh business logic.

Jangan letakkan logic di Controller atau Resource.

Gunakan Service.

Contoh:

YouTubeOAuthService

YouTubeUploadService

YouTubeAnalyticsService

TokenRefreshService

YouTubeChannelService

UploadSchedulerService

---

## 14. Repository

Gunakan Repository Pattern.

Repository minimal:

YoutubeAccountRepository

UploadRepository

AnalyticsRepository

---

## 15. Queue Jobs

Implementasikan Job berikut.

UploadYoutubeVideoJob

RefreshYoutubeTokenJob

SyncYoutubeAnalyticsJob

ScheduleYoutubeUploadJob

DeleteYoutubeVideoJob

---

## 16. Error Handling

Tangani:

Expired Token

Quota Exceeded

Upload Failed

Network Error

Private Video Error

Invalid Category

Video Too Large

Retry otomatis bila memungkinkan.

---

## 17. Configuration

Tambahkan config.

config/youtube.php

Isi:

Client ID

Client Secret

Redirect URL

Scopes

Category Default

Privacy Default

Retry Count

Chunk Upload Size

---

## 18. ENV

Tambahkan.

GOOGLE_CLIENT_ID=

GOOGLE_CLIENT_SECRET=

GOOGLE_REDIRECT_URI=

YOUTUBE_DEFAULT_CATEGORY=

YOUTUBE_DEFAULT_PRIVACY=

---

## 19. Filament Resource

Buat Resource:

YoutubeAccountResource

YoutubeUploadResource

UploadQueueResource

AnalyticsResource

Gunakan tabel yang modern.

Tambahkan:

Badge

Status Color

Progress

Action

Filters

Search

Bulk Action

---

## 20. Clean Architecture

Pisahkan:

DTO

Enums

Services

Repositories

Jobs

Policies

Requests

Actions

Events

Listeners

Jangan menulis kode yang bercampur.

---

## 21. Documentation

Setelah implementasi selesai.

Buat dokumentasi.

Isi:

Cara membuat Google Cloud Project

Cara enable YouTube Data API

Cara membuat OAuth Client

Cara mendapatkan Client ID

Cara setting Redirect URI

Cara konfigurasi ENV

Cara Connect Channel

Cara Upload Video

Cara Retry

Cara Sync Analytics

Cara Debug

---

## 22. Code Quality

Gunakan:

* SOLID Principle
* Repository Pattern
* Service Layer
* Dependency Injection
* Laravel Best Practice
* Filament Best Practice

Seluruh kode harus mudah dikembangkan untuk mendukung banyak akun YouTube dan banyak channel di masa depan.

Jangan menggunakan hardcode.

Seluruh implementasi harus reusable, modular, scalable, dan siap production.
