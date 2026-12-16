# E-Office (Peminjaman Ruang & Persuratan)

Aplikasi internal berbasis web untuk pengelolaan persuratan dan peminjaman fasilitas/ruang. Dibangun dengan [CodeIgniter 4](https://codeigniter.com/).

## Fitur

- **Peminjaman ruang/fasilitas** (`surat-peminjaman`)
  - Pengajuan peminjaman ruang (pilih ruang, jadwal, jadwal berulang)
  - Fasilitas tambahan (ruang/area, perlengkapan, peralatan, tempat/ruang) beserta jumlah
  - Alur verifikasi berjenjang, tembusan, status (draft/diajukan/disetujui/ditolak/menunggu pembayaran)
  - Cetak surat jawaban & nomor surat, notifikasi
  - Dashboard verifikator & kalender/tabel peminjaman
  - Integrasi jadwal (MRBS)
- **Master data**: gedung, ruang (kapasitas, fasilitas, foto, kode)
- **Persuratan**: surat tugas, surat keputusan, penomoran surat, bimbingan TA
- **Manajemen**: pengguna/akses, validasi, statistik
- **Lainnya**: autentikasi, chat, notifikasi, upload dokumen

## Tech Stack

- PHP `^7.3 || ^8.0` (disarankan PHP 8.x)
- CodeIgniter 4
- MySQL/MariaDB
- Composer
- Library: Dompdf, PHPSpreadsheet, PHPMailer, Firebase, QRCode, dll. (lihat `composer.json`)

## Prasyarat

- PHP 8.x dengan ekstensi: `intl`, `mbstring`, `json`, `mysqlnd`, `curl`, `gd`, `xml`
- Composer
- MySQL/MariaDB
- Web server (Apache/Nginx) atau PHP built-in server

## Instalasi

1. Clone repo dan masuk ke direktori proyek.
   ```bash
   git clone <repo-url>
   cd e-office
   ```

2. Install dependensi PHP.
   ```bash
   composer install
   ```

3. Siapkan environment.
   ```bash
   copy env .env        # Windows
   # cp env .env        # Linux/Mac
   ```
   Lalu sesuaikan nilai penting di `.env`:
   - `CI_ENVIRONMENT` (`development` / `production`)
   - `app.baseURL`
   - `database.default.hostname/database/username/password/DBDriver/port`
   - `TOKEN_SECRET` dan konfigurasi mail/firebase (jika dipakai)

4. Buat database (sesuai `database.default.database`), lalu jalankan migrasi.
   ```bash
   php spark migrate
   ```

5. (Opsional) Jalankan seeder/import data ruang jika diperlukan.
   ```bash
   php run_seeder_ruang.php
   ```

6. Jalankan aplikasi.
   ```bash
   php spark serve
   ```
   Aplikasi tersedia di `http://localhost:8080` (atau sesuai `baseURL`). Untuk production, arahkan document root web server ke folder `public/`.

## Struktur Direktori (ringkas)

```text
app/
  Controllers/    # Logika aplikasi (Suratpeminjaman, Ruang, Gedung, Auth, dll.)
  Models/         # Model database
  Entities/       # Entity
  Views/          # Tampilan (surat-peminjaman, surat-tugas, layout, dll.)
  Database/
    Migrations/   # Migrasi skema
  Config/         # Konfigurasi (Routes, Database, Filters, dll.)
public/           # Document root (index.php, assets, upload)
writable/         # Cache, logs, session, uploads (harus writable)
```

## Modul Peminjaman Ruang

- Form pengajuan: `/suratpeminjaman/create`
- Daftar/tabel & kalender: `/suratpeminjaman`
- Dashboard verifikator: `/suratpeminjaman/dashboard`
- Master ruang/gedung: `/ruang`, `/gedung`

Catatan: fitur “Fasilitas Tambahan” pada peminjaman menyimpan data ke kolom `surat_peminjaman.fasilitas_tambahan` (JSON). Pastikan migrasi terbaru sudah dijalankan (`php spark migrate`).

## Pengujian

```bash
composer test
# atau
./vendor/bin/phpunit
```

## Konfigurasi Penting

- Jangan commit kredensial/secret (`.env`, service account, token). Gunakan variabel environment/secret manager di server.
- Pastikan folder `writable/` dapat ditulis oleh web server.
- Set `CI_ENVIRONMENT = production` dan matikan debug saat deploy.

## Lisensi

Internal project. Lihat kebutuhan lisensi institusi/repo ini.