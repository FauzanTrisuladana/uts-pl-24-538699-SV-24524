# PRD: Fitur Pengajuan Dana Kegiatan (`pengajuan_dana`)

## 1. Masalah
Pencatatan permohonan uang muka/dana kegiatan kepemudaan Nogotirto V selama ini dilakukan secara informal tanpa pembatasan kuota pengajuan aktif per penanggung jawab maupun batas plafon pengajuan pada akun Kas Kepanitiaan (`17 an`). Akibatnya, penanggung jawab sering menumpuk pengajuan baru sebelum pengajuan sebelumnya diproses dan mengajukan nominal yang melampaui saldo kas tersedia.

## 2. Penggunanya Siapa
**Bendahara** Organisasi Pemuda Nogotirto V (pengguna terautentikasi dengan `role = 'bendahara'` dan `status = 'Aktif'`).

## 3. Out of Scope
- Pencairan dana otomatis ke rekening bank (*payment gateway*).
- Unggah berkas lampiran nota atau proposal PDF.
- Persetujuan berjenjang multi-level di luar peran bendahara.
- Pemotongan otomatis kolom `akun.jumlah` saat pengajuan masih berstatus `pending`.

## 4. Acceptance Criteria
1. **AC-1 — Kuota Pengajuan Aktif per Penanggung Jawab**:
   Satu `penanggung_jawab_id` maksimal hanya boleh memiliki **2 pengajuan dana berstatus `pending`** secara bersamaan. Permintaan `POST /api/pengajuan-dana` ke-3 untuk `penanggung_jawab_id` yang sama saat masih ada 2 pengajuan `pending` **wajib ditolak dengan HTTP `422 Unprocessable Entity`** (jika salah satu sudah `disetujui` atau `ditolak`, pengajuan baru diperbolehkan).
2. **AC-2 — Plafon Jenis Kas & Ketersediaan Saldo Akun**:
   Jika `akun_id` bertipe `kas = '17 an'`, `jumlah_diajukan` maksimal **Rp 500.000 (`500000`)** per pengajuan; sedangkan untuk `kas = 'kas pemuda'` maksimal **Rp 10.000.000 (`10000000`)**. Selain itu, `jumlah_diajukan` wajib minimal **Rp 10.000 (`10000`)** dan **tidak boleh melebihi saldo `akun.jumlah`** saat ini. Pelanggaran batas mana pun **wajib ditolak dengan HTTP `422 Unprocessable Entity`**.
3. **AC-3 — Keunikan Kode Pengajuan & Integritas Referensi**:
   Setiap pengajuan wajib memiliki `kode_pengajuan` unik (maksimal 30 karakter, mis. `PD-2026-001`), `judul_kegiatan`, `tanggal_pencairan`, serta `akun_id` dan `penanggung_jawab_id` yang valid. Pengiriman `kode_pengajuan` yang sudah terdaftar di basis data **wajib ditolak dengan HTTP `422 Unprocessable Entity`**.
4. **AC-4 — Otorisasi Role Bendahara & Respons Sukses**:
   *Endpoint* `/api/pengajuan-dana` dan `/api/pengajuan-dana/{id}/status` menolak permintaan tanpa token (`401 Unauthorized`) serta pengguna dengan `role = 'biasa'` (`403 Forbidden`). Pengajuan valid oleh bendahara disimpan dengan `status = 'pending'` dan mengembalikan **`201 Created`**, sedangkan pembaruan status (`disetujui`/`ditolak`) mengembalikan **`200 OK`**.
