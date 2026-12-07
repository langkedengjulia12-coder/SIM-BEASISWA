# Overlay SIM-BEASISWA UKRI — penyelarasan dengan KAK & SKPL OO (Revisi B)

> **Revisi B (pasca presentasi):** Admin **WR4** (Wakil Rektor 4 Bidang Kerja Sama) **membuka kerja sama** (mitra, kontrak, komitmen dana);
> Admin **WR3** / Staf **melaksanakan** kerja sama ke tiap instansi lewat **Pelaksanaan Kerja Sama** (UC-19, tabel baru `t_pelaksanaan`).
> ZIP ini **kumulatif**: aman di-extract di atas proyek asli maupun di atas overlay versi sebelumnya.

ZIP ini adalah **paket timpa (overlay)**. Struktur foldernya sama dengan proyek (`SIM-BEASISWA/...`), sehingga
cukup di-extract ke tempat proyek berada dan pilih **Replace All / Timpa Semua**.
File `.env`, folder `vendor`, `node_modules`, `.git`, dan `Document/` **tidak** disentuh.

## 1. Cara memasang

1. **Backup** dulu folder proyek dan database Anda (overlay mengganti skema database).
2. Extract `SIM-BEASISWA_OVERLAY_SKPL_REV_B.zip` ke folder tempat `SIM-BEASISWA` berada → **Replace All**.
3. Buka terminal di folder proyek, lalu:

```bash
composer dump-autoload
```

4. Periksa `.env` (file ini tidak ditimpa). Minimal:

```
DB_CONNECTION=mysql
DB_DATABASE=sim_beasiswa        # buat database kosong ini di phpMyAdmin
MAIL_MAILER=log                 # agar email tidak error bila SMTP belum ada (isi email masuk ke storage/logs)
```

   Opsional (lihat `.env.example`): `KEUANGAN_API_URL`, `KEUANGAN_API_TOKEN`, `MYSQLDUMP_PATH`.

5. Bangun ulang database (**menghapus semua data lama**; skema menjadi 16 tabel `t_*` sesuai SKPL Revisi B —
   wajib `migrate:fresh` karena tabel `t_kontrak` dan `t_skema_beasiswa` berubah dan ada tabel baru `t_pelaksanaan`):

```bash
php artisan migrate:fresh --seed
php artisan serve
```

6. Buka http://127.0.0.1:8000 dan login dengan akun demo di bawah.
7. *(Opsional)* Hapus file sisa proyek lama: `sh bersihkan_file_lama.sh` (Windows: `bersihkan_file_lama.bat`),
   lalu `composer dump-autoload`. Aplikasi tetap berjalan tanpa langkah ini.
8. *(Opsional)* Jalankan uji otomatis: `php artisan test` (memakai SQLite in-memory; butuh ekstensi `pdo_sqlite`).

CSS/JS sudah dibangun ulang di `public/build`, jadi **tidak perlu** `npm run build`
(kecuali Anda mengubah tampilan: `npm install && npm run build`).

## 2. Akun demo (password semuanya: `Ukri@2026` — wajib diganti di produksi)

| Peran | Username |
|---|---|
| Admin WR3 | `admin.wr3` |
| Admin WR4 (Kerja Sama) | `admin.wr4` |
| Staf Unit Beasiswa | `staf.beasiswa` |
| Mahasiswa | `mhs1` … `mhs7` |
| Mitra/Donor | `mt260001`, `mt260002` |

## 3. Alur yang dapat dicoba (data demo sudah menyiapkan tiap tahap)

1. **Membuka kerja sama (login `admin.wr4`)** — Data Mitra (verifikasi → akun mitra dibuat otomatis) → Kontrak (tercatat *dibuka oleh* WR4) → Komitmen Dana.
2. **Melaksanakan kerja sama (login `staf.beasiswa` / `admin.wr3`)** — menu *Pelaksanaan Kerja Sama* → pilih kontrak aktif → isi program, periode, target, alokasi dana → *Mulai*
   (Admin WR4 dan PIC mitra diberi notifikasi). Admin WR4 hanya dapat melihat halaman ini.
3. **Skema** — skema dibuat **di bawah pelaksanaan yang berjalan** (bobot kriteria 100%; kebutuhan dana tidak melebihi sisa alokasi pelaksanaan); *Buka Pendaftaran* hanya bila komitmen dana terkait cukup.
4. **Mahasiswa** — login `mhs6`, Daftar Beasiswa → pilih skema → unggah dokumen wajib.
5. **Seleksi (Staf)** — Verifikasi Berkas → Penilaian & Ranking → *Tutup Pendaftaran* → Penetapan & Pengumuman.
6. **Penyaluran** — mahasiswa mengisi rekening (Profil & Rekening) → Staf *Salurkan Dana* → Mahasiswa *Konfirmasi*.
7. **Monitoring & Pelaporan** — input IPS/IPK, Laporan Realisasi, Ekspor PDF/XLSX/CSV, Dashboard Admin WR3.

Penjadwal harian (`php artisan schedule:work` untuk pengembangan, atau cron `* * * * * php artisan schedule:run`):
cek masa berlaku kontrak (00:05), buka/tutup skema otomatis (00:10), backup harian (01:00) & mingguan (Minggu 02:00).

### Pembagian hak akses (Revisi B)

| Fitur | Admin WR4 | Admin WR3 | Staf | Mitra | Mahasiswa |
|---|---|---|---|---|---|
| Mitra, Kontrak, Komitmen (kelola) | ✔ | – | – | – | – |
| Komitmen (lihat) | ✔ | ✔ | ✔ | ✔ (miliknya) | – |
| Pelaksanaan Kerja Sama | lihat | ✔ | ✔ | – | – |
| Skema, Seleksi, Penyaluran, Monitoring, Ekspor | – | ✔ | ✔ | – | – |
| Laporan | lihat | ✔ | ✔ | ✔ (miliknya) | – |
| Dashboard Admin, Kelola Pengguna | – | ✔ | – | – | – |

## 4. Backup & pemulihan (KAK 7.1.B)

```bash
php artisan beasiswa:backup harian       # simpan 7 berkas terakhir
php artisan beasiswa:backup mingguan     # simpan 4 berkas terakhir
```

Hasil: `storage/app/backup/{harian|mingguan}/sikb_YYYYMMDD_HHMMSS.sql.gz`.
Pemulihan: `gunzip -c sikb_xxx.sql.gz | mysql -u root -p sim_beasiswa` (Windows: ekstrak .gz lalu impor lewat phpMyAdmin).
Rencana DR sederhana: salin folder `storage/app/backup` **dan** `storage/app/{pendaftaran,kontrak,laporan}` (berkas terenkripsi)
ke media luar server; simpan juga `APP_KEY` — tanpa `APP_KEY` data terenkripsi tidak dapat dibuka.

## 5. Peringatan keamanan

* `.env` berisi `APP_KEY` dan kata sandi database — **jangan ikut dikumpulkan/dibagikan** dan jangan di-commit.
* Set `APP_ENV=production` dan `APP_DEBUG=false` saat produksi.
* Ganti seluruh password akun demo.
