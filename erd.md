# Entity Relationship Diagram (`erd.md`) — Fitur Pengajuan Dana Kegiatan

## 1. Diagram Relasi Entitas

```mermaid
erDiagram
    akun ||--o{ pengajuan_dana : "sumber kas (RESTRICT)"
    penanggung_jawab ||--o{ pengajuan_dana : "mengajukan (RESTRICT)"
    users ||--o{ pengajuan_dana : "menginput (CASCADE)"

    akun {
        bigint id PK
        string nama_akun
        enum kas "17 an | kas pemuda"
        integer jumlah
    }

    penanggung_jawab {
        bigint id PK
        string nama
    }

    users {
        bigint id PK
        string name
        string email
        enum role "bendahara | biasa"
        enum status "Aktif | Pending | Tidak Aktif"
    }

    pengajuan_dana {
        bigint id PK
        varchar(30) kode_pengajuan UK "NOT NULL, UNIQUE"
        bigint akun_id FK "NOT NULL"
        bigint penanggung_jawab_id FK "NOT NULL"
        bigint penginput_id FK "NOT NULL"
        varchar(120) judul_kegiatan "NOT NULL"
        bigint jumlah_diajukan "NOT NULL"
        date tanggal_pencairan "NOT NULL"
        enum status "pending | disetujui | ditolak"
        text catatan "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Spesifikasi Kolom & Aturan Basis Data (`pengajuan_dana`)

| Kolom | Tipe Data | Constraint DB | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY AUTO_INCREMENT` | Identitas unik baris |
| `kode_pengajuan` | `VARCHAR(30)` | `NOT NULL`, `UNIQUE` | Kode pengajuan unik (`->unique()`) |
| `akun_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` (`akun.id`, `ON DELETE RESTRICT`) | Mencegah akun terhapus jika masih dirujuk |
| `penanggung_jawab_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` (`penanggung_jawab.id`, `ON DELETE RESTRICT`) | Mencegah PJ terhapus jika masih dirujuk |
| `penginput_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` (`users.id`, `ON DELETE CASCADE`) | Bendahara yang mencatat pengajuan |
| `judul_kegiatan` | `VARCHAR(120)` | `NOT NULL` | Judul kegiatan permohonan dana |
| `jumlah_diajukan` | `BIGINT UNSIGNED` | `NOT NULL` | Nominal rupiah yang diajukan |
| `tanggal_pencairan` | `DATE` | `NOT NULL` | Tanggal rencana pencairan dana |
| `status` | `ENUM('pending','disetujui','ditolak')` | `NOT NULL`, `DEFAULT 'pending'`, `INDEX` | Status pemrosesan pengajuan |
| `catatan` | `TEXT` | `NULLABLE` | Catatan opsional (`->nullable()`) |
| `created_at`, `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembuatan & pembaruan |
