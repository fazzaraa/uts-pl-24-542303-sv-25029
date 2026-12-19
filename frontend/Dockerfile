# syntax=docker/dockerfile:1
# Tahap 1: build (hanya ada di tahap ini; tidak ikut ke image akhir)
FROM node:22.22-alpine3.24@sha256:e58326d0d441090181ac150dc2078d3e2cf6a0d42e809aebba3ef5880935ffdd AS build
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
# Nilai VITE_ ikut tertanam di hasil build dan terlihat publik, jadi jangan isi rahasia
ARG VITE_API_URL=/api
ENV VITE_API_URL=$VITE_API_URL
RUN npm run build

# Tahap 2: sajikan file statis dengan nginx non-root (nginxinc/nginx-unprivileged:
# user "nginx", mendengarkan port 8080, pid dan cache di /tmp).
FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24@sha256:b5047b9b76845eac124358373c6852377c52e4b05834a47647e955dd91cb8f1e
# Tambalan paket OS yang terbit setelah image dasar dibangun (temuan Trivy: brotli, busybox,
# curl, openssl, libxml2, dst.). Butuh root sebentar; user kembali ke nginx di bawah.
USER root
RUN apk upgrade --no-cache
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build --chown=nginx:nginx /app/dist /usr/share/nginx/html
USER nginx
EXPOSE 8080
