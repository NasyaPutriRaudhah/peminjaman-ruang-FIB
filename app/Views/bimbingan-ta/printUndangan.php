<!DOCTYPE html>
<html lang="en">
<?= $this->extend('layout/print') ?>

<?= $this->section('content') ?>
<?php
$formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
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
<div style="margin-left:40px;">
<div class="row" style="margin-top:-45px;margin-left:-25px;">
    <div class="col-2" style="float:left;">
        <img style="width:100px;" src="img/ugm.jpg">
    </div>
    <div class="col-10" style="color:#1f579c;margin-left:12px;margin-top:12px;">
        <div style="font-size:15pt; font-family:times;">UNIVERSITAS GADJAH MADA</div>
        <div style="font-size:11.8pt; font-family:times;">FAKULTAS ILMU BUDAYA</div>
        <div style="font-size:11.8pt; font-family:times;"><b>PROGRAM STUDI <?= strtoupper($row->prodiNama);  ?></b></div>
        <div style="font-size:10.5pt;font-family:Arial;">
            Jalan Sosio Humaniora No.1, Bulaksumur, Yogyakarta 55281 <br>
            Telp. +62274 513096 Faks. +62274 550451 E-mail: fib@ugm.ac.id
        </div>
    </div>
</div>

<?php
$jabatan = $row->jabDps1;
$posisi_kurung_buka = strpos($jabatan, "(");
if ($posisi_kurung_buka !== false) {
  $jabatan = substr($jabatan, 0, $posisi_kurung_buka); // Memotong sampai posisi kurung buka (
}


$golDps1 = $row->golDps1;
$posisi_strip = strpos($golDps1, "-");
if ($posisi_strip !== false) {
  $golDps1 = substr($golDps1, 0, $posisi_strip); // Memotong sampai posisi strip
}


$golDps1= str_replace( "(Gol. ","", $golDps1);
$golDps1= str_replace( ")","", $golDps1);

$tanggal_kegiatan = '';

$jenjang = $row->jenjang;
if ($jenjang == 'S1') {
    $jenjang = "S-1";
    $jenisTA = "tugas akhir/ skripsi";
}
else if ($jenjang == 'S2') {
    $jenjang = "S-2";
    $jenisTA = "tesis";
}
else if ($jenjang == 'S3') {
    $jenjang = "S-3";
    $jenisTA = "disertasi";
}

$namaMhs = $row->nama;
$namaMhs = ucwords(strtolower ($namaMhs));

$hariInggris = date('l', strtotime($row->tglPendadaran));
$hariIndonesia = [
  'Sunday'    => 'Minggu',
  'Monday'    => 'Senin',
  'Tuesday'   => 'Selasa',
  'Wednesday' => 'Rabu',
  'Thursday'  => 'Kamis',
  'Friday'    => 'Jumat',
  'Saturday'  => 'Sabtu',
];

$ruang = $row->ruang;

if ($ruang != "ONLINE"  || $ruang != "DARING") 
{
	$ruang = "di ".$ruang;
}
else 
{
	$ruang = "secara daring";
}


//nama label penguji 2 antara Sekretaris atau Pembimbing
if (in_array($row->prodiNama, ['Antropologi Budaya', 'Bahasa dan Kebudayaan Korea', 'Bahasa, Sastra, dan Budaya Jawa', 'Arkeologi' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $row->namaDps1;
        $labelPenguji3 = "Penguji Utama";
                            }

elseif (in_array($row->prodiNama, ['Pariwisata' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $row->namapenguji2;
        $labelPenguji3 = "Penguji Utama";
                            }
                            
elseif (in_array($row->prodiNama, ['Bahasa dan Kebudayaan Jepang' ])) 
    { 
        $labelPenguji2 = "Sekretaris";
        $penguji2 = $row->namaDps1;
        $labelPenguji3 = "Anggota";
                            }

elseif (in_array($row->prodiNama, ['Sastra Arab' ])) 
    { 
        $labelPenguji2 = "Anggota 1";
        $penguji2 = $row->namaDps1;
        $labelPenguji3 = "Anggota 2";
                            }

                            
else  //untuk Prodi selain itu (Sejarah, Sastra Inggris, 'Bahasa dan Sastra Prancis')
        {
        $labelPenguji2 = "Pembimbing ".ucwords(($jenisTA ?? ''));
        $penguji2 = $row->namaDps1;
        $labelPenguji3 = "Penguji Utama";
        }


?>



<div>



<div class="row">
    <div class="col-sm-12">
        <p class="text-justify" style="width:100%; text-align:justify; padding-right:10px;">


        <table>
            <tr>
                <td >Nomor</td>
                <td>:</td>
                <td>
                    <?= $row->nmrSurat2; ?>
                </td>
            </tr>
            <tr>
                <td>Lampiran </td>
                <td>:</td>
                <td>
                    <?= ucwords(($jenisTA ?? '')); ?>
                </td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td>
                    Ujian <?= ucwords(($jenisTA ?? '')); ?> Sdr. <?= $namaMhs; ?>
                </td>
            </tr>
        </table>
        <br>
        <br>

        <table>
            <tr>
                <td>Yth. Bapak/Ibu/Saudara:</td>
                <td>
            </tr>
        
            <tr>
                <td>1. <?= ($row->namaKetua ?? ''); ?> (Ketua) 
                </td>
            </tr>
            <tr>
                <td>2. <?= $penguji2; ?> (<?= ($labelPenguji2 ?? ''); ?>)
                </td>
            </tr>
            <tr>
                <td>3. <?= ($row->namapenguji1 ?? ''); ?> (<?= ($labelPenguji3 ?? ''); ?>) 
                </td>
            </tr>
            <tr>
                <td>Fakultas Ilmu Budaya <br>
                Universitas Gadjah Mada 
                </td>
            </tr>

        </table>
        <br>


        <table>
            <tr>
                <td>Dengan hormat, 
                <br> <br>
                Kami mengharap kehadiran Bapak/Ibu/Saudara pada ujian <?= (($jenisTA ?? '')); ?> mahasiswa <?= ucwords(($jenjang ?? '')); ?> Fakultas Ilmu Budaya UGM:
                </td>
            </tr>
            <tr>
                <td>
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <td style="width:20px;"></td>
                <td >nama </td>
                <td>:</td>
                <td>
                    <?= $namaMhs; ?>
                </td>
            </tr>
            <tr>
                <td></td>
                <td>NIM </td>
                <td>:</td>
                <td>
                    <?= ($row->nim ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td></td>
                <td>program studi</td>
                <td>:</td>
                <td>
                    <?= ($row->prodiNama ?? ''); ?>
                </td>
            </tr>
            <tr style="vertical-align: top;">
                <td></td>
                <td style="width:160px; text-align:justify; vertical-align: top;">judul <?= (($jenisTA ?? '')); ?> </td>
                <td>:</td>
                <td>
                    <?= ($row->judul ?? '') ?>
                </td>
            </tr>
        </table>

        <table>
            <tr><td></td>
            </tr>
            
            <tr>
                <td>yang akan diselenggarakan pada: 
                </td>
            </tr>
            <tr>
                <td>
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <td style="width:20px;"></td>
                <td >hari, tanggal </td>
                <td>:</td>
                <td>
                   <?= $hariIndonesia[$hariInggris]; ?>, <?= $formatter->format(strtotime($row->tglPendadaran)); ?> 
                </td>
            </tr>
            <tr>
                <td></td>
                <td>pukul </td>
                <td>:</td>
                <td>
                    <?= $row->waktuAwal; ?>-<?= $row->waktuAkhir; ?> WIB 
                </td>
            </tr>
            <tr>
                <td></td>
                <td>ruang</td>
                <td>:</td>
                <td>
                    <?= $ruang."."; ?>
                </td>
            </tr>
        </table>
        <br>


        <table>
            <tr>
                <td>Atas perhatian dan kehadiran Bapak/Ibu/Saudara, kami mengucapkan terima kasih. 
                </td>
            </tr>
        </table>

    </div>
</div>

<div class="">
    <div class="" style="display:inline-block;width:49%;vertical-align: top;"></div>
    <div class="" style="display:inline-block;width:49%;vertical-align: top;">
        <p>
            <br>Yogyakarta, <?= $formatter->format(strtotime($row->tglSurat)); ?>

            <br> Ketua Program Studi

            <?= ($row->prodiNama); ?><br>
        <div class="" style="display:inline-block;width:31%;vertical-align: top;">
        </div>
        <div class="" style="font-size: 10pt;display:inline-block;width:67%;vertical-align: top;">
        </div>
        <br><br>
        <?= ($row->namaKaprodi ?? ''); ?><br>
        NIP <?= ($row->prodiKetua ?? ''); ?><br>
    </div>
</div>
<br>


<div class="row">    
<table>
            <tr>
                <td>Tembusan:
                    <br>
                    Kepala Kantor Administrasi (untuk pelaksanaan)
                </td>
            </tr>
        </table>

</div>


</div>

</div>

<?= $this->endSection() ?>

</html>