# Sistem Peminjaman Ruang FIB (E-Office)

Aplikasi web untuk pengajuan, verifikasi, dan penjadwalan peminjaman ruang serta fasilitas. Dibangun dengan CodeIgniter 4. Status: persiapan uji coba.

## Fitur

- Pengajuan peminjaman ruang, termasuk jadwal berulang dan fasilitas tambahan
- Verifikasi berjenjang, revisi, penolakan, dan komentar
- Surat jawaban dalam bentuk PDF
- Kalender dan dashboard verifikator
- Data gedung dan ruang, serta impor jadwal kelas dan ujian
- Modul persuratan lain: surat tugas, surat keputusan, penomoran surat, bimbingan TA, chat

## Kebutuhan

- PHP 8.x dengan ekstensi `intl`, `mbstring`, `json`, `mysqlnd`, `curl`, `gd`, `xml`, `zip`
- MySQL atau MariaDB
- Composer
- Apache/Nginx, atau `php spark serve` untuk lokal

## Instalasi

1. Install dependensi: `composer install`
2. Buat database, lalu **impor dump database dasar**. Migrasi tidak membuat tabel inti seperti `users`, `pegawais`, dan `mahasiswa`. Minta dump ke pengelola proyek.
3. Buat file `.env` di root proyek:

   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'

   database.default.hostname = localhost
   database.default.database = nama_database
   database.default.username = user_database
   database.default.password = password_database
   database.default.DBDriver = MySQLi

   TOKEN_SECRET = 'isi-dengan-string-acak-yang-panjang'
   NANOID_ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz'

   # Opsional, untuk integrasi Simaster
   SIMASTER_TOKEN1 =
   SIMASTER_TOKEN2 =
   ```

4. Jalankan migrasi: `php spark migrate`
5. Jalankan: `php spark serve`, lalu buka `http://localhost:8080`

**Peringatan:** jangan jalankan `php spark db:seed DatabaseSeeder` pada database yang sudah berisi data. Beberapa seeder mengosongkan tabel.

## Akun uji coba

1. Daftar lewat `/auth/daftar`. NIM, nama, dan prodi terisi otomatis hanya untuk email UGM.
2. Akun mahasiswa harus diaktifkan admin lewat menu `/mahasiswa` sebelum bisa login.

## Hak akses peminjaman

| Peran | Edit | Hapus |
|---|---|---|
| Pemilik surat | Sebelum diverifikasi | Sebelum diverifikasi |
| Admin dan verifikator peminjaman | Ya | Ya |
| Peran verifikator, departemen, wadek, dekan lainnya | Ya | Tidak |

Surat jawaban bisa diunduh setelah statusnya terverifikasi (`status = 2`). PDF disimpan di tabel `validasi`, sehingga perubahan template tidak berlaku pada surat yang sudah dibuat.

## Halaman utama

| Halaman | URL |
|---|---|
| Daftar dan kalender | `/suratpeminjaman` |
| Ajukan peminjaman | `/suratpeminjaman/create` |
| Dashboard verifikator | `/suratpeminjaman/dashboard` |
| Ruang dan gedung | `/ruang`, `/gedung` |

## Struktur

```text
app/Controllers   logika aplikasi (utama: Suratpeminjaman.php)
app/Models        akses database
app/Views         tampilan (surat: surat-peminjaman/print.php)
app/Database      migrasi dan seeder
public/           document root web server
writable/         cache, log, session (harus bisa ditulis)
```
