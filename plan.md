# Rencana Implementasi Fitur Pengajuan Dana (`plan.md`)

Implementasi fitur **Pengajuan Dana Kegiatan (`pengajuan_dana`)** dibagi menjadi 6 langkah independen. Setiap langkah menghasilkan tepat **1 commit Git** yang urutannya sesuai dengan daftar di bawah ini.

## Langkah 1 — Dokumen PRD, Plan, dan Panduan Agen
- **Cakupan Berkas**: `PRD.md`, `plan.md`, `AGENTS.md`.
- **Kriteria Selesai (Lulus)**: Keempat bagian `PRD.md` (termasuk minimal 3 *acceptance criteria* yang bisa gagal dan aturan bisnis non-trivial) serta 6 langkah `plan.md` lengkap dan ter-*commit* paling awal.
- **Kriteria Gagal**: `PRD.md` melebihi batas lingkup, tidak memiliki aturan bisnis terukur, atau tidak ter-*commit* sebelum kode.
- **Target Commit**: `docs(p11b): langkah 1 - tulis PRD.md, plan.md, dan AGENTS.md`

## Langkah 2 — Bentuk Data (`erd.md`, Migrasi, Model) & Kontrak API (`openapi.yaml`)
- **Cakupan Berkas**: `erd.md`, `backend/database/migrations/2026_11_29_000001_create_pengajuan_dana_table.php`, `backend/app/Models/PengajuanDana.php`, `openapi.yaml`.
- **Kriteria Selesai (Lulus)**: `php artisan migrate` berjalan sukses dan tabel `pengajuan_dana` menegakkan `UNIQUE` (`kode_pengajuan`), `FOREIGN KEY ... ON DELETE RESTRICT/CASCADE`, `NOT NULL`, serta `NULLABLE` (`catatan`) di level basis data.
- **Kriteria Gagal**: Migrasi gagal dijalankan atau *constraint* integritas tidak ditegakkan di basis data.
- **Target Commit**: `feat(p11b): langkah 2 - tambah erd.md, migrasi pengajuan_dana, model, dan openapi.yaml`

## Langkah 3 — Penulisan Tes Lebih Dulu (TDD Fase RED)
- **Cakupan Berkas**: `backend/tests/Feature/PengajuanDanaTest.php`.
- **Kriteria Selesai (Lulus)**: Seluruh skenario uji untuk AC-1 s.d. AC-4 ditulis dan dijalankan sebelum kode *controller*/*route* dibuat, menghasilkan status **MERAH (FAIL)**.
- **Kriteria Gagal**: Kode implementasi sudah ada saat tes di-*commit*, atau tes tidak menguji aturan kegagalan `422`/`403`.
- **Target Commit**: `test(p11b): langkah 3 - tulis PengajuanDanaTest sebelum implementasi kode (TDD red)`

## Langkah 4 — Implementasi Backend hingga Tes Hijau (TDD Fase GREEN)
- **Cakupan Berkas**: `backend/app/Http/Controllers/PengajuanDanaController.php`, `backend/routes/api.php`.
- **Kriteria Selesai (Lulus)**: Seluruh pengujian pada `PengajuanDanaTest` dan seluruh *test suite* (`php artisan test`) berstatus **HIJAU (PASS)** tanpa mengubah `PengajuanDanaTest.php` sedikit pun (`git diff` file tes = 0 baris).
- **Kriteria Gagal**: Ada tes yang gagal atau berkas `PengajuanDanaTest.php` ikut dimodifikasi agar lulus.
- **Target Commit**: `feat(p11b): langkah 4 - implementasi endpoint pengajuan dana hingga tes hijau (TDD green)`

## Langkah 5 — Integrasi Frontend Vue & Verifikasi Compose
- **Cakupan Berkas**: `frontend/src/types/index.ts`, `frontend/src/services/pengajuanDanaService.ts`, `frontend/src/views/PengajuanDanaView.vue`, `frontend/src/router/index.ts`, `frontend/src/components/layout/AppLayout.vue`.
- **Kriteria Selesai (Lulus)**: `npm run build` sukses tanpa galat, `podman compose up -d --build` menjalankan seluruh layanan, dan fitur Pengajuan Dana dapat diakses serta diuji dari browser di `http://localhost:3001/pengajuan-dana`.
- **Kriteria Gagal**: Build *frontend* gagal atau halaman gagal terhubung ke *endpoint* `/api/pengajuan-dana`.
- **Target Commit**: `feat(p11b): langkah 5 - integrasi halaman pengajuan dana di frontend dan verifikasi compose`

## Langkah 6 — Dokumentasi Perintah, Bukti Log, dan Screenshot
- **Cakupan Berkas**: `documentation/document/perintah.sh`, `documentation/document/p11b-*.txt`, `documentation/image/p11b/*.png`.
- **Kriteria Selesai (Lulus)**: Bukti tes merah, tes hijau, `git log`, dan *screenshot* fitur berjalan tersimpan lengkap dan ter-*push* ke GitHub.
- **Kriteria Gagal**: Bukti tes merah/hijau atau *screenshot* fitur tidak tersedia.
- **Target Commit**: `docs(p11b): langkah 6 - rekam perintah.sh, bukti log tee merah-hijau, dan screenshot fitur`
