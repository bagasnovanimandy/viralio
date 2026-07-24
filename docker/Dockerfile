# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Stage 1: front-end assets (Filament + app CSS/JS via Vite)
# ---------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json* vite.config.js ./
RUN npm install
COPY resources ./resources
RUN npm run build

# ---------------------------------------------------------------------------
# Stage 2: PHP dependencies (no dev packages, optimized autoloader)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --ignore-platform-reqs

# ---------------------------------------------------------------------------
# Stage 3: runtime — PHP 8.4 FPM + ffmpeg + yt-dlp
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS runtime

# Track the latest yt-dlp by default — YouTube regularly breaks older versions.
# Pin to a specific release tag here only if you need reproducibility.
ARG YTDLP_VERSION=latest

# System packages: ffmpeg, postgres client libs, and yt-dlp runtime (python).
RUN apt-get update && apt-get install -y --no-install-recommends \
        ffmpeg \
        git \
        unzip \
        libpq-dev \
        libzip-dev \
        libpng-dev \
        libonig-dev \
        libicu-dev \
        python3 \
        python3-pip \
        libgl1 \
        libglib2.0-0 \
        libegl1 \
        libgles2 \
        fonts-bebas-neue \
        fontconfig \
        ca-certificates \
        curl \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql pgsql intl zip gd bcmath exif pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    # yt-dlp static binary ("latest" resolves to the newest GitHub release)
    && if [ "$YTDLP_VERSION" = "latest" ]; then \
           YTDLP_URL="https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp"; \
       else \
           YTDLP_URL="https://github.com/yt-dlp/yt-dlp/releases/download/${YTDLP_VERSION}/yt-dlp"; \
       fi \
    && curl -L "$YTDLP_URL" -o /usr/local/bin/yt-dlp \
    && chmod a+rx /usr/local/bin/yt-dlp \
    && fc-cache -f \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Speaker-aware reframer + Whisper transcriber: CPU deps (no torch), models, CLIs.
RUN pip3 install --no-cache-dir --break-system-packages \
        numpy \
        opencv-python-headless \
        mediapipe \
        scenedetect \
        faster-whisper \
    && mkdir -p /usr/local/share/mediapipe /usr/local/share/whisper \
    && curl -L "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task" \
        -o /usr/local/share/mediapipe/face_landmarker.task \
    # Pre-fetch the Whisper model at build time so runs work offline.
    && python3 -c "from faster_whisper import WhisperModel; WhisperModel('small', device='cpu', compute_type='int8', download_root='/usr/local/share/whisper')"
COPY docker/reframer/reframe.py /usr/local/bin/reframe.py
COPY docker/transcriber/transcribe.py /usr/local/bin/transcribe.py
RUN chmod a+rx /usr/local/bin/reframe.py /usr/local/bin/transcribe.py

# gosu lets the entrypoint drop workers to www-data so media ownership stays
# consistent with the web process. Separate layer to preserve the pip/model cache.
RUN apt-get update \
    && apt-get install -y --no-install-recommends gosu \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Composer binary (for artisan/composer inside the container when needed)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-viralio.ini

WORKDIR /var/www/html

# Application code + built artifacts
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY . .

RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
