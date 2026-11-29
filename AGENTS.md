# Panduan Agen (`AGENTS.md`)

1. **Urutan Kerja**: Ikuti `plan.md` secara ketat dari Langkah 1 hingga Langkah 6. Setiap langkah wajib menghasilkan tepat satu *commit* Git.
2. **Disiplin TDD**: Pada Langkah 3, tulis `backend/tests/Feature/PengajuanDanaTest.php` dan pastikan gagal (merah). Pada Langkah 4, **dilarang mengubah berkas tes**; hanya ubah kode implementasi hingga tes menjadi hijau.
3. **Integritas Basis Data**: Aturan seperti `unique`, `foreign key`, `not null`, dan `nullable` wajib ditegakkan langsung pada migrasi Laravel, bukan hanya di validasi PHP.
4. **Konvensi Proyek**:
   - Backend: Laravel 12, Sanctum auth (`auth:sanctum`), middleware `role:bendahara`, format respons JSON `{ status, message, data }`.
   - Frontend: Vue 3 + TypeScript + Tailwind CSS (`AppLayout.vue`, `api.ts` Axios).
