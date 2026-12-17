<!DOCTYPE html>
<html lang="en">
<?= $this->extend('layout/print') ?>

<?= $this->section('content') ?>
<?php
$formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
$isKendaraanDinas = !empty($jadwals) ? peminjaman_is_kendaraan_dinas($jadwals[0]->ruang_id->gedung ?? 0) : false;
$objekPinjam = $isKendaraanDinas ? 'kendaraan dinas' : 'ruang';
?>
<style>
    li {
        text-align: justify;
    }

    table {
        break-before: avoid;
        break-after: avoid;
    }

    .kop,
    .tentang {
        text-align: center;
    }

    .kop img {
        width: 60px;
    }

    .kop p {
        margin-top: 0;
    }

    .pagebreak {
        page-break-before: always;
    }

    .bordered {
        width: 100%;
        border-collapse: collapse;
    }

    .bordered th,
    .bordered td {
        border: 1px solid #000;
        padding: 8px;
        text-align: left;
    }
</style>
<div class="row" style="margin-top:-30px;margin-left:-20;">
    <div class="col-2" style="float:left;">
        <img style="width:100px;" src="img/ugm.jpg">
    </div>
    <div class="col-10" style="color:#1f579c;margin-left:12px;margin-top:12px;">
        <div style="font-size:15pt; font-family:times;">UNIVERSITAS GADJAH MADA</div>
        <div style="font-size:11.8pt; font-family:times;"><b>FAKULTAS MATEMATIKA DAN ILMU PENGETAHUAN ALAM</b></div>
        <div style="font-size:8.8pt;font-family:Arial;">
            Sekip Utara, Bulaksumur, Sleman, Daerah Istimewa Yogyakarta 55281; Telepon (0274) 513339;<br>
            Laman mipa.ugm.ac.id; Pos-el mipa@ugm.ac.id
        </div>
        <br><br>
    </div>
</div>

<div>
    <table style="margin-left:-15px; width:100%;">
        <tr class="flex">
            <td>Nomor</td>
            <td>:</td>
            <td>
                <?= $row->no_surat_jawaban; ?>
            </td>
            <td style="text-align: right;">
                <div style="text-align: right;">
                    <?= format_date($row->updated_at, 'j F Y'); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td>Hal</td>
            <td>:</td>
            <?php if ($isKendaraanDinas) : ?>
                <td>Peminjaman Kendaraan Dinas</td>
            <?php else : ?>
                <td>Peminjaman Ruang</td>
            <?php endif; ?>
        </tr>
    </table>
    <div style="margin-left:-15px;">
        <p>Yth. <?= $row->ketua_kegiatan; ?></p>
        <p style="text-align: justify;">
            Menjawab surat Bapak/Ibu/Saudara Nomor <?= $row->no_surat ?> tertanggal <?=
                                                                                    format_date($row->tanggal_surat, 'j F Y'); ?> perihal <?= $row->perihal; ?>, dengan ini diberitahukan bahwa pada prinsipnya Fakultas MIPA UGM memberikan izin penggunaan <?= $objekPinjam; ?> tersebut untuk kegiatan <?= $row->nama_surat; ?> pada:
        </p>
        <table class="bordered">
            <thead>
                <tr>
                    <th style="text-align: center; padding: 0;">No</th>
                    <th style="text-align: center; padding: 0;"><?= $isKendaraanDinas ? 'Kendaraan Dinas' : 'Fasilitas'; ?></th>
                    <th style="text-align: center; padding: 0;">Waktu Mulai</th>
                    <th style="text-align: center; padding: 0;">Waktu Selesai</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jadwals as $index => $jadwal) : ?>
                    <tr>
                        <td style="text-align: center; padding: 0 0 0 0;"><?= ++$index ?></td>
                        <td style="text-align: center; padding: 0 0 0 0;"><?= $jadwal->nama_ruang ?></td>
                        <td style="text-align: center; padding: 0 0 0 0;"><?= format_date($jadwal->tanggal_mulai_pinjam) ?></td>
                        <td style="text-align: center; padding: 0 0 0 0;"><?= format_date($jadwal->tanggal_selesai_pinjam) ?></td>
                    </tr>
                <?php endforeach ?>
                <?php
                // Fasilitas tambahan dari form ikut ditulis sebagai baris di tabel yang sama.
                $tambahan = json_decode((string) ($row->fasilitas_tambahan ?? ''), true) ?: [];
                $daftarTambahan = [];
                foreach (['ruang_area', 'perlengkapan', 'peralatan', 'tempat'] as $grup) {
                    foreach ((array) ($tambahan[$grup] ?? []) as $item) {
                        $jumlah = $tambahan['qty'][$item] ?? '';
                        $daftarTambahan[] = $jumlah !== '' ? "$item ($jumlah bh)" : $item;
                    }
                }
                $nomor = count($jadwals);
                ?>
                <?php foreach ($daftarTambahan as $item) : ?>
                    <tr>
                        <td style="text-align: center; padding: 0;"><?= ++$nomor ?></td>
                        <td style="text-align: center; padding: 0;"><?= esc($item) ?></td>
                        <?php if (count($jadwals) === 1) : ?>
                            <td style="text-align: center; padding: 0;"><?= format_date($jadwals[0]->tanggal_mulai_pinjam) ?></td>
                            <td style="text-align: center; padding: 0;"><?= format_date($jadwals[0]->tanggal_selesai_pinjam) ?></td>
                        <?php else : ?>
                            <td colspan="2" style="text-align: center; padding: 0;">Mengikuti jadwal di atas</td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <p style="text-align: justify; line-height: 1.15;margin-bottom: 0;">
            dengan ketentuan sebagai berikut:
        </p>
        <?php
        if (!empty($jadwals) && in_array($jadwals[0]->ruang_id->id ?? 0, [100, 101, 102])) : ?>
            <ol style="text-align: justify; line-height: 1.15; margin: 0 0 0 0;">
                <li>Mobil Fakultas dapat digunakan untuk:</li>
                <ol style="text-align: justify; line-height: 1.15; margin: 0 0 0 0;">
                    <li>Pelaksanaan kegiatan Tri Dharma Perguruan Tinggi; dan</li>
                    <li>Kegiatan penjemputan dan pengantaran mitra Fakultas, Departemen, Program Studi, atau Laboratorium.</li>
                </ol>
                <li>Mekanisme Penggunaan:</li>
                <ol style="text-align: justify; line-height: 1.15; margin: 0 0 0 0;">
                    <li>Pengemudi dapat berasal dari unit pengusul atau pengemudi Fakultas</li>
                    <li>Dalam hal mobil digunakan keluar kota, pembebanan biaya mobil (bahan bakar, parkir, tol, uang saku pengemudi sesuai SBU) adalah unit peminjam</li>
                </ol>
            </ol>
        <?php else: ?>
            <ol style="text-align: justify; line-height: 1.15; margin: 0 0 0 0;">
                <li>Pengguna ruang tidak diperbolehkan menambah dekorasi yang menempel pada gedung dan dinding bangunan yang mengakibatkan kerusakan maupun dapat menimbulkan bekas atas dekorasi tersebut.</li>
                <li>Membatasi jumlah peserta yang hadir di dalam ruangan.</li>
                <li>Kursi atau meja harap ditata ulang seperti semula.</li>
                <li>Kebersihan dan keamanan fasilitas menjadi tanggung jawab panitia.</li>
                <li>Panitia kegiatan menyediakan <i>trash bag</i> dan memilah sisa sampah menjadi tiga kategori (sampah organik terpilah, sampah <i>recycle</i> bersih terpilah, dan sampah residu terpilah).</li>
                <?php if ($row->tipe != 'E'): ?>
                    <li>Khusus penggunaan ruang Auditorium Herman Johannes, mohon Departemen atau Prodi dapat menugaskan staf teknis untuk menjadi operator peralatan audio video di ruang kontrol.</li>
                    <li>Honorarium lembur petugas kebersihan dan atau staf teknis menjadi tanggung jawab pemilik kegiatan.</li>
                <?php endif; ?>
                <li>Kegiatan harap diselesaikan tepat pada waktunya.</li>
                <li>Sebelum dan sesudah kegiatan harap melapor kepada petugas K5L.</li>
                <li>Apabila ruangan akan digunakan oleh Fakultas pada waktu yang bersamaan dengan waktu peminjaman, mohon peminjam dapat berpindah ke ruang dan atau waktu yang lain.</li>
            </ol>
        <?php endif; ?>

        <p style="text-align: justify;">Atas perhatian dan kerja sama Bapak/Ibu/Saudara, kami ucapkan terima kasih.</p>
    </div>
</div>
<div style="position: relative; width: 100%; height: 200px;">
    <div style="position: absolute; right: 0; width: 45%; text-align: left;">
        <?php
        if ($penandatangan->label == 'Kepala Kantor Administrasi') {
            echo '<span style="font-size:14px; font-family:times;">u.b. Dekan,</span> <br>' . $penandatangan->label;
        } elseif ($penandatangan->label == 'Dekan') {
            echo 'Dekan, <br>';
        } else {
            echo '<span style="font-size:14px; font-family:times;">a.n. Dekan,</span> <br>' . $penandatangan->label;
        }
        ?>
        <img src="<?= $penandatangan->ttd; ?>" alt="Signature" style="height: 150px;">
        <p style="color: black;"><?= ($penandatangan->nama_publikasi ?? ''); ?> <br> NIP <?= ($penandatangan->nip ?? ''); ?></p>
    </div>
</div>

<footer>
    <div style="position: absolute; bottom: 0; right: 0; width: 50px; height: 50px; margin-right: 20px; margin-bottom: 20px;">
        <img src="<?= $qr; ?>" alt="QR Code" style="width: 100%; height: 100%;">
    </div>
</footer>

<!-- <div class="row" style="position:absolute; top:210mm;"><br><br><br><br><br><br><br>
    <div class="col-sm-12" style="font-family:calibri;"></div>
    <hr style="margin:16px-35px;width:740px;border:solid black 1px;">
</div> -->
<!-- <div class="pagebreak"> </div> -->


<?= $this->endSection() ?>

</html>