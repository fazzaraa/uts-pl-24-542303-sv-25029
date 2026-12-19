# syntax=docker/dockerfile:1
# Versi base image dikunci dengan tag DAN digest: tag bisa dipindah penerbit image,
# digest tidak. Varian alpine dipilih karena paling kecil (permukaan serang dan temuan scan lebih sedikit).
ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1.14.2-php8.3-alpine@sha256:d30cba75fe7e66b0e8b69c7b3b73b72d97d109f89a3bd4ba9ddcedac9a54e487

# ---------- Tahap 1: base (ekstensi PHP) ----------
FROM ${FRANKENPHP_IMAGE} AS base
# apk upgrade: mengambil tambalan paket OS yang terbit setelah image dasar dibangun
# (temuan Trivy: busybox, sqlite-libs). Versi image tetap dikunci; yang diperbarui hanya paket patch.
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql zip opcache

# ---------- Tahap 2: vendor (di sini composer dipakai, di image akhir tidak ada) ----------
FROM base AS vendor
COPY --from=composer:2.8.12@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c /usr/bin/composer /usr/bin/composer
WORKDIR /app
# Salin file dependensi dulu supaya layer ini ter-cache selama composer.json tidak berubah
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev

# ---------- Tahap 3: runtime (non-root) ----------
FROM base AS runtime
# UID/GID tetap (10001) supaya kepemilikan file konsisten antar build.
RUN addgroup -g 10001 -S app \
    && adduser -u 10001 -S -G app -h /app -s /sbin/nologin app \
    # Binary FrankenPHP bawaan image punya file capability (bind port <1024). Kita memakai port 8000
    # dan menjalankan container dengan cap_drop ALL, jadi capability itu dilepas supaya exec tidak ditolak.
    && (setcap -r /usr/local/bin/frankenphp || true)
WORKDIR /app
# Kepemilikan diatur saat COPY (bukan chmod 777 dan bukan menghapus USER).
COPY --from=vendor --chown=app:app /app /app
# Folder yang harus bisa ditulis aplikasi: storage, cache, serta data/config Caddy.
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /data/caddy /config/caddy \
    && chown -R app:app storage bootstrap/cache /data/caddy /config/caddy \
    && chmod -R u+rwX,g+rX,o-rwx storage bootstrap/cache

# Layani HTTP biasa di port 8000 (tanpa HTTPS otomatis)
ENV SERVER_NAME=":8000"
USER app
EXPOSE 8000
