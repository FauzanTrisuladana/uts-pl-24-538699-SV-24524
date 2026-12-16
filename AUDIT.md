# Audit Keamanan Aplikasi & Infrastruktur (`AUDIT.md`)

**Target**: `uts-pl-24-538699-SV-24524` (Sistem Informasi Akuntansi Pemuda — Nogotirto V)  
**Metodologi**: Pemeriksaan riwayat Git & berkas `.env` (`git log`/`git grep`), audit `Dockerfile` & `.dockerignore`, audit permukaan jaringan `compose.yml`, serta pemindaian Trivy (`CRITICAL` & `HIGH`, `--ignore-unfixed`).

---

## 1. Temuan & Perbaikan yang Diterapkan

| Area | Temuan Awal (Sudut Pandang Penyerang) | Perbaikan yang Diterapkan |
| :--- | :--- | :--- |
| **Rahasia** | `.env.example` membocorkan `APP_KEY` aktif & `GRAFANA_ADMIN_PASSWORD` (`KeplGrafana2026!`); `compose.yml` punya *fallback* *password*; `MYSQL_ALLOW_EMPTY_PASSWORD=yes`; `frontend/.env` ter-*track* di Git. | **Rotasi rahasia terlebih dahulu** pada `.env` & `backend/.env` lokal (`APP_KEY`, `DB_PASSWORD`, `GRAFANA_ADMIN_PASSWORD`), hapus *fallback* di `compose.yml` (`${VAR:?error}`), sanitasi `.env.example` & `perintah.sh`, `git rm --cached frontend/.env`, dan perketat `.gitignore`. |
| **Dockerfile** | `frontend/Dockerfile` berjalan sebagai `root` pada Nginx; kedua `Dockerfile` memakai tag mengambang; `backend/Dockerfile` menyalin `/app` sebagai `root` sebelum `chown`. | Kunci seluruh *base image* dengan **digest `@sha256`** (`frankenphp:1-php8.4-alpine`, `composer:2`, `node:24-alpine`, `nginx:1.27-alpine`), gunakan `COPY --chown`, dan jalankan non-root (`USER www-data` di backend; `USER nginx` port `8080` di frontend, terverifikasi via `whoami`). |
| **`.dockerignore`** | Root belum memiliki `.dockerignore`; `backend` & `frontend` belum menutup `node_modules` dan berkas tes (`tests/`, `phpunit.xml`, `src/__tests__/`, `vitest.config.ts`). | Tambahkan `.dockerignore` root dan lengkapi `backend/.dockerignore` serta `frontend/.dockerignore` agar menutup `.git`, `.env*`, `node_modules`, dan berkas pengujian. |
| **Permukaan Port** | Seluruh 8 layanan membuka `ports:` ke `0.0.0.0` (`db:3307`, `phpmyadmin:8081`, `backend:8000`, `cadvisor:8085`, `node-exporter:9100`, dll.). | Hapus `ports:` pada **`db`**, **`phpmyadmin`**, **`backend`**, **`cadvisor`**, dan **`node-exporter`**. Pertahankan **`frontend`** (`3001:8080`, *single entry point* SPA + *reverse proxy* `/api/`), **`prometheus`** (`127.0.0.1:9090`), dan **`grafana`** (`127.0.0.1:3002`) yang dibatasi ke *loopback*. |
| **Scanning Trivy** | Belum ada *workflow* pemindaian kerentanan otomatis di CI. | Tambah `.github/workflows/trivy.yml` (`push` + `schedule` mingguan, `CRITICAL,HIGH`, `ignore-unfixed: true`). Scan lokal: *filesystem* **3 HIGH, 0 CRITICAL** (`laravel/framework`, `follow-redirects`); *image* backend **21 HIGH, 0 CRITICAL**; *image* frontend **77 HIGH, 3 CRITICAL** (paket OS Alpine *upstream*). |

---

## 2. Hal yang Sengaja Dibiarkan & Alasannya

1. **Tidak Menulis Ulang Riwayat Git (`git filter-repo`) Setelah Rotasi Rahasia**:
   Nilai `APP_KEY` dan *password* lama yang pernah masuk di *commit* awal sudah **dirotasi** terlebih dahulu sehingga tidak lagi berlaku. Penulisan ulang riwayat Git sengaja tidak dilakukan agar *hash commit* berurutan Tugas 7 (P11) dan Tugas 8 (P11b) tetap utuh dan selaras dengan `plan.md`.
2. **`privileged: true` pada `cadvisor` di Podman Rootless**:
   Dibiarkan karena `cadvisor` memerlukan akses baca ke `/sys/fs/cgroup` untuk memantau metrik *container* pada Podman *rootless*. Risikonya dimitigasi dengan menghapus *port* publik `cadvisor` dan memasang seluruh *volume mount* sebagai `:ro` (*read-only*).
3. **Temuan CVE Berstatus `unfixed` & Pembaruan Paket OS *Base Image* Saat Ini**:
   `--ignore-unfixed` diaktifkan karena kerentanan yang belum memiliki *patch* resmi tidak dapat diperbaiki hari ini; temuan `HIGH`/`CRITICAL` pada *image* (`nginx:1.27-alpine` & `frankenphp`) dipantau berkala lewat jadwal mingguan Trivy.
4. **Terminasi HTTPS/TLS di Luar `compose.yml`**:
   Layanan `frontend` tetap mendengarkan HTTP pada *port* internal `8080` karena terminasi TLS di lingkungan produksi ditangani oleh *reverse proxy* eksternal (`kepl.trisuladana.com`).
