# Panduan Pengujian SIM-BEASISWA (dari awal sampai akhir)

## A. Persiapan
1. Ekstrak zip perbaikan ke `D:\laragon\www\SIM-BEASISWA` (timpa file lama).
2. Buka terminal Laragon di folder project, cek: `php -v` dan `composer install` (kalau vendor belum ada).
3. Pastikan file `.env` ada dan `php artisan key:generate` sudah pernah dijalankan.

## B. Tes otomatis
Tes memakai **SQLite in-memory** (lihat `phpunit.xml`), jadi database MySQL kamu **tidak** terhapus.

| Perintah | Fungsi |
|---|---|
| `php artisan test` | jalankan semua tes |
| `php artisan test --filter=LogAktivitasTest` | satu kelas tes |
| `php artisan test --filter="login gagal"` | satu tes berdasarkan nama |
| `php artisan test --stop-on-failure` | berhenti di kegagalan pertama |

Target: semua hijau (sebelumnya 41 lulus, 1 gagal pada ekspor XLSX; sekarang ditambah 8 tes log).

### Kalau ada tes yang gagal
1. Baca baris `at tests\Feature\...php:NNN` untuk tahu pernyataan mana yang gagal.
2. Status `302` berarti ada redirect: biasanya validasi gagal, akses ditolak, atau exception yang ditangkap lalu `back()`. Lihat penyebabnya di log:
   - PowerShell: `Get-Content storage\logs\laravel.log -Tail 60`
   - CMD: `powershell -c "Get-Content storage\logs\laravel.log -Tail 60"`
3. Perbaiki hanya file yang bermasalah, jalankan ulang tes yang gagal, lalu jalankan **semua** tes lagi.

## C. Tes manual alur lengkap
Siapkan data demo (**peringatan: `migrate:fresh` menghapus seluruh isi database development**):

```
php artisan migrate:fresh --seed
php artisan serve        (atau buka lewat Laragon)
```

Akun demo (password semuanya `Ukri@2026`):

| Peran | Username |
|---|---|
| Admin WR3 | `admin.wr3` |
| Admin WR4 (Kerja Sama) | `admin.wr4` |
| Staf Unit Beasiswa | `staf.beasiswa` |
| Mahasiswa | `mhs1` ... `mhs7` |
| Mitra | dibuat saat WR4 memverifikasi mitra |

Urutan pengujian, centang satu per satu:

1. **Login (P-01)**: login tiap peran, pastikan masuk ke dashboard sesuai peran. Coba password salah, lalu 5 kali gagal: akun terkunci 15 menit (reset dengan `php artisan cache:clear`). Coba akun nonaktif.
2. **Admin WR4, membuka kerja sama**: tambah mitra, verifikasi (akun mitra terbentuk), tambah kontrak MoU/MoA lalu aktifkan, tambah komitmen dana, catat penerimaan.
3. **Staf / Admin WR3, pelaksanaan kerja sama**: buat pelaksanaan dari kontrak, mulai, selesai atau batalkan.
4. **Skema beasiswa**: buat skema (bobot penilaian total 100), hubungkan ke komitmen dana, buka skema.
5. **Mahasiswa**: isi pendaftaran dan unggah dokumen (coba IPK di bawah syarat dan daftar dua kali, harus ditolak), cek status.
6. **Staf, seleksi**: verifikasi berkas, penilaian dan ranking, penetapan dan pengumuman.
7. **Penyaluran**: staf menyalurkan dana, mahasiswa mengonfirmasi penerimaan.
8. **Pelaporan**: laporan realisasi, ekspor CSV / XLSX / PDF (buka ketiga file hasil unduhan), monitoring akademik.
9. **Mitra dan WR4**: login, lihat laporan dan komitmen.
10. **Admin WR3, Kelola Pengguna**: tambah, ubah, reset password, nonaktifkan (pengguna yang sedang login langsung keluar).
11. **Admin WR3, Log Aktivitas** (menu Administrasi): semua langkah di atas harus muncul: login, logout, login gagal (tampil sebagai "Tidak dikenal / tamu" bila username tidak ada), akses ditolak, lengkap dengan waktu dan IP. Coba filter aksi, pencarian, dan rentang tanggal. Pastikan peran lain tidak melihat menu ini dan diarahkan kembali ke dashboard bila membuka `/log-aktivitas`.

## D. Alur memperbaiki bug
1. Catat langkah yang membuat error (peran, halaman, data).
2. Cek `storage/logs/laravel.log` untuk pesan dan nama file/baris.
3. Tulis atau sesuaikan tes yang mereproduksi bug, lihat tes gagal.
4. Perbaiki kode, tes itu harus hijau.
5. `php artisan test` penuh, semua harus hijau.
6. Commit per perbaikan (lihat bagian E).

## E. Git
```
git status
git add <file-yang-berubah>
git commit -m "pesan singkat"
git push
```
