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
        <div style="font-size:11.8pt; font-family:times;"><b>FAKULTAS ILMU BUDAYA</b></div>
        <div style="font-size:10.5pt;font-family:Arial;">
            Jalan Sosio Humaniora No.1, Bulaksumur, Yogyakarta 55281 <br>
            Telp. +62274 513096 Faks. +62274 550451 E-mail: fib@ugm.ac.id
        </div>
        <br><br>
    </div>
</div>

<?php
$jabatan = $row->jabDps1;
$posisi_kurung_buka = strpos($jabatan, "(");
if ($posisi_kurung_buka !== false) {
  $jabatan = substr($jabatan, 0, $posisi_kurung_buka); // Memotong sampai posisi kurung buka (
}

//Golongan DPS1
$golDps1 = $row->golDps1;
$posisi_strip = strpos($golDps1, "-");
if ($posisi_strip !== false) {
  $golDps1 = substr($golDps1, 0, $posisi_strip); // Memotong sampai posisi strip
}

$golDps1= str_replace( "(Gol. ","", $golDps1);
$golDps1= str_replace( ")","", $golDps1);

// Golongan DPS2
$golDps2 = $row->golDps2;
$posisi_strip2 = strpos($golDps2, "-");
if ($posisi_strip2 !== false) {
  $golDps2 = substr($golDps2, 0, $posisi_strip2); // Memotong sampai posisi strip
}

$golDps2= str_replace( "(Gol. ","", $golDps2);
$golDps2= str_replace( ")","", $golDps2);


// Golongan DPS3
$golDps3 = $row->golDps3;
$posisi_strip3 = strpos($golDps3, "-");
if ($posisi_strip3 !== false) {
  $golDps3 = substr($golDps3, 0, $posisi_strip3); // Memotong sampai posisi strip
}

$golDps3= str_replace( "(Gol. ","", $golDps3);
$golDps3= str_replace( ")","", $golDps3);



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


if ($row->tglPendadaran != (NULL)) {

//label nama hari dalam Bahas Indonesia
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


?>

<div>
    <div style="text-align:center;" class="col-sm-12">
        <div style="font-size:13pt;"><b>SURAT TUGAS </b></div>
        <div class="text-center">Nomor:  <?= $row->nmrSurat; ?>
        </div><br>
    </div>
    <div style="margin-left:-15px;">
        <p>Dekan Fakultas Ilmu Budaya Universitas Gadjah Mada dengan ini memberikan tugas kepada:</p>

<?php
if (($row->dps2 == (NULL)) AND ($row->dps3 == NULL)) {

?>

        <table>
            <tr>
                <td style="width:160px;">nama </td>
                <td>:</td>
                <td>
                    <?= ($row->namaDps1 ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>NIP </td>
                <td>:</td>
                <td>
                    <?= ($row->dps ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>pangkat/golongan</td>
                <td>:</td>
                <td>
                    <?= $row->pangkatDps1.", ".$golDps1; ?>
                </td>
            </tr>
            <tr>
                <td>jabatan</td>
                <td>:</td>
                <td>
                    <?= $jabatan; ?> 

                </td>
            </tr>

        </table>

<?php
}
elseif ($row->dps3 == NULL)
{
?>
        <table class="bordered">
            <thead>
                <tr>
                    <th style="width:1%;">No.</th>
                    <th>Nama/NIP</th>
                    <th style="width:28%;">Pangkat/Golongan</th>
                    <th style="width:2%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                    <tr>
                        <td style="text-align:center;">1
                        </td>
                        <td>
                            <?= ($row->namaDps1 ?? ''); ?> 
                            <br>
                            NIP <?= ($row->dps ?? ''); ?>
                        </td>
                        <td>
                            <?= $row->pangkatDps1.", ".$golDps1; ?>
                        </td>
                        
                        <td style="text-align:center;">
                            Pembimbing I
                        </td>
                    </tr>

                    <tr>
                        <td style="text-align:center;">2
                        </td>
                        <td>
                            <?= ($row->namaDps2 ?? ''); ?>
                            <br>
                            NIP <?= ($row->dps2 ?? ''); ?>
                        </td>
                        <td>
                          <?= $row->pangkatDps2.", ".$golDps2; ?>
                        </td>
                        <td style="text-align:center;">
                            Pembimbing II
                        </td>
                    </tr>
                    
            </tbody>
        </table>



<?php
}
else {
?>

        <table class="bordered">
            <thead>
                <tr>
                    <th style="width:1%;">No.</th>
                    <th>Nama/NIP</th>
                    <th style="width:28%;">Pangkat/Golongan</th>
                    <th style="width:2%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                    <tr>
                        <td style="text-align:center;">1
                        </td>
                        <td>
                            <?= ($row->namaDps1 ?? ''); ?> 
                            <br>
                            NIP <?= ($row->dps ?? ''); ?>
                        </td>
                        <td>
                            <?= $row->pangkatDps1.", ".$golDps1; ?>
                        </td>
                        
                        <td style="text-align:center;">
                            Pembimbing I
                        </td>
                    </tr>

                    <tr>
                        <td style="text-align:center;">2
                        </td>
                        <td>
                            <?= ($row->namaDps2 ?? ''); ?>
                            <br>
                            NIP <?= ($row->dps2 ?? ''); ?>
                        </td>
                        <td>
                          <?= $row->pangkatDps2.", ".$golDps2; ?>
                        </td>
                        <td style="text-align:center;">
                            Pembimbing II
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align:center;">3
                        </td>
                        <td>
                            <?= ($row->namaDps3 ?? ''); ?>
                            <br>
                            NIP <?= ($row->dps3 ?? ''); ?>
                        </td>
                        <td>
                          <?= $row->pangkatDps3.", ".$golDps3; ?>
                        </td>
                        <td style="text-align:center;">
                            Pembimbing III
                        </td>
                    </tr>
                    
                    
            </tbody>
        </table>




<?php
}
?>

    </div>
</div>


<div class="row">
    <div class="col-sm-12">
        <p style="width:100%; text-align:justify; padding-right:10px;">
            untuk membimbing <?= ($jenisTA ?? ''); ?>
            mahasiswa  <?= $jenjang; ?> Fakultas Ilmu Budaya UGM:
        <table>
            <tr>
                <td >nama </td>
                <td>:</td>
                <td>
                    <?= $namaMhs; ?>
                </td>
            </tr>
            <tr>
                <td>NIM </td>
                <td>:</td>
                <td>
                    <?= ($row->nim ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>program studi</td>
                <td>:</td>
                <td>
                    <?= ($row->prodiNama ?? ''); ?>
                </td>
            </tr>
            <tr style="vertical-align: top;">
                <td style="width:160px; text-align:justify; vertical-align: top;">judul <?= ($jenisTA ?? ''); ?> </td>
                <td>:</td>
                <td>
                    <?= ($row->judul ?? '').'.'; ?>
                </td>
            </tr>
        </table>


        </p>
        <p style="width:100%; text-align:justify; padding-right:10px;">
        Demikian surat tugas ini dibuat untuk dapat digunakan sebagaimana mestinya.</p>
    </div>
</div>
<div class="">
    <div class="" style="display:inline-block;width:49%;vertical-align: top;"></div>
    <div class="" style="display:inline-block;width:49%;vertical-align: top;">
        <p>
            <br>Yogyakarta, <?= $formatter->format(strtotime($row->tglSurat)); ?>

            <br>

            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : 'a.n. '; ?>Dekan,<br>
            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : ($row->jabatanLengkap ?? '') . ''; ?>
        <div class="" style="display:inline-block;width:31%;vertical-align: top;">
        </div>
        <div class="" style="font-size: 10pt;display:inline-block;width:67%;vertical-align: top;">
        </div>
        <br><br><br>
        <?= ($row->penandatanganNama ?? ''); ?><br>
        NIP <?= ($row->pejabatNip ?? ''); ?>
        
        <br>
        </p>
    </div>
</div>


<div class="row" style="position:absolute; top:210mm;"><br><br><br><br><br><br><br>
    <div class="col-sm-12" style="font-family:calibri;"></div>
    <!-- <hr style="margin:16px-35px;width:740px;border:solid black 1px;"> -->
</div>



<div class="pagebreak"> </div>

<div class="row" style="margin-top:-45px;margin-left:-25px;">
    <div class="col-2" style="float:left;">
        <img style="width:100px;" src="img/ugm.jpg">
    </div>
    <div class="col-10" style="color:#1f579c;margin-left:12px;margin-top:12px;">
        <div style="font-size:15pt; font-family:times;">UNIVERSITAS GADJAH MADA</div>
        <div style="font-size:11.8pt; font-family:times;"><b>FAKULTAS ILMU BUDAYA</b></div>
        <div style="font-size:10.5pt;font-family:Arial;">
            Jalan Sosio Humaniora No.1, Bulaksumur, Yogyakarta 55281 <br>
            Telp. +62274 513096 Faks. +62274 550451 E-mail: fib@ugm.ac.id
        </div>
        <br><br>
    </div>
</div>

<div>
    <div style="text-align:center;" class="col-sm-12">
        <div style="font-size:13pt;"><b>SURAT TUGAS </b></div>
        <div class="text-center">Nomor:  <?= $row->nmrSurat2; ?>
        </div><br>
    </div>




<div class="row">
    <div class="col-sm-12">
        <p class="text-justify" style="width:100%; text-align:justify; padding-right:10px;">
            Dekan Fakultas Ilmu Budaya Universitas Gadjah Mada dengan ini memberikan tugas kepada dosen tersebut di bawah ini sebagai penguji <?= ($jenisTA ?? ''); ?>:
        </p>

        <table>
            <tr>
                <td style="width:160px;">1. Ketua </td>
                <td>:</td>
                <td>
                    <?= ($row->namaKetua ?? ''); ?>
                </td>
            </tr>


            <tr>
                
            <td>2. <?= $labelPenguji2; ?> </td>

                <td>:</td>
                <td>
                    <?= $penguji2; ?>
                </td>
            </tr>
            <tr>
                <td>3. <?= $labelPenguji3; ?></td>
                <td>:</td>
                <td>
                    <?= ($row->namapenguji1 ?? ''); ?>
                </td>
            </tr>

        </table>



    </div>
</div>



<div class="row">
    <div class="col-sm-12">
        <p style="width:100%; text-align:justify; padding-right:10px;">
            untuk menguji <?= ($jenisTA ?? ''); ?> mahasiswa <?= $jenjang; ?> Fakultas Ilmu Budaya UGM:

        <table>
            <tr>
                <td>nama </td>
                <td>:</td>
                <td>
                    <?= $namaMhs; ?>
                </td>
            </tr>
            <tr>
                <td>NIM </td>
                <td>:</td>
                <td>
                    <?= ($row->nim ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>program studi</td>
                <td>:</td>
                <td>
                    <?= ($row->prodiNama ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>hari, tanggal</td>
                <td>:</td>
                <td>
                    <?= $hariIndonesia[$hariInggris].', '.$formatter->format(strtotime($row->tglPendadaran)); ?> 
                </td>
            </tr>
            <tr>
                <td>pukul</td>
                <td>:</td>
                <td>
                    <?= $row->waktuAwal.'-'.$row->waktuAkhir; ?> WIB
                </td>
            </tr>
            <tr>
                <td>ruang</td>
                <td>:</td>
                <td>
                    <?= ($row->ruang ?? ''); ?>
                </td>
            </tr>
            
            
            <tr style="vertical-align: top;">
                <td style="width:160px; text-align:justify; vertical-align: top;">judul <?= ($jenisTA ?? ''); ?> </td>
                <td>:</td>
                <td>
                    <?= ($row->judul ?? '').'.'; ?>
                </td>
            </tr>
        </table>


        </p>
        <p style="width:100%; text-align:justify; padding-right:10px;">
        Demikian surat tugas ini dibuat untuk dapat digunakan sebagaimana mestinya.</p>
    </div>
</div>


<div class="">
    <div class="" style="display:inline-block;width:49%;vertical-align: top;"></div>
    <div class="" style="display:inline-block;width:49%;vertical-align: top;">
        <p>
            <br>Yogyakarta, <?= $formatter->format(strtotime($row->tglSurat)); ?>

            <br>

            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : 'a.n. '; ?>Dekan,<br>
            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : ($row->jabatanLengkap ?? '') . ''; ?>
        <div class="" style="display:inline-block;width:31%;vertical-align: top;">
        </div>
        <div class="" style="font-size: 10pt;display:inline-block;width:67%;vertical-align: top;">
        </div>
        <br><br><br>
        <?= ($row->penandatanganNama ?? ''); ?><br>
        NIP <?= ($row->pejabatNip ?? ''); ?>
        
        <br>
        </p>
    </div>
</div>


<div class="pagebreak"> </div>




<div class="row" style="margin-top:-45px;margin-left:-25px;">
    <div class="col-2" style="float:left;">
        <img style="width:100px;" src="img/ugm.jpg">
    </div>
    <div class="col-10" style="color:#1f579c;margin-left:12px;margin-top:12px;">
        <div style="font-size:15pt; font-family:times;">UNIVERSITAS GADJAH MADA</div>
        <div style="font-size:11.8pt; font-family:times;"><b>FAKULTAS ILMU BUDAYA</b></div>
        <div style="font-size:10.5pt;font-family:Arial;">
            Jalan Sosio Humaniora No.1, Bulaksumur, Yogyakarta 55281 <br>
            Telp. +62274 513096 Faks. +62274 550451 E-mail: fib@ugm.ac.id
        </div>
        <br><br>
    </div>
</div>

<div>
    <div style="text-align:center;" class="col-sm-12">
        <div style="font-size:13pt;"><b>BERITA ACARA UJIAN <?= strtoupper(($jenisTA ?? '')); ?> </b></div>
        </div>
    </div>


<div class="row">
    <div class="col-sm-12">
        <p class="text-justify" style="width:100%; text-align:justify; padding-right:10px;">
            Pada hari <?= $hariIndonesia[$hariInggris]; ?> 
            tanggal <?= $formatter->format(strtotime($row->tglPendadaran)); ?> 
            pukul <?= $row->waktuAwal; ?> WIB 
            sampai dengan pukul <?= $row->waktuAkhir; ?> WIB 
             <?= $ruang; ?> telah dilaksanakan ujian <?= ($jenisTA ?? ''); ?> mahasiswa <?= ($jenjang ?? ''); ?> Fakultas Ilmu Budaya UGM:
        </p>

        <table>
            <tr>
                <td >nama </td>
                <td>:</td>
                <td>
                    <?= $namaMhs; ?>
                </td>
            </tr>
            <tr>
                <td>NIM </td>
                <td>:</td>
                <td>
                    <?= ($row->nim ?? ''); ?>
                </td>
            </tr>
            <tr>
                <td>program studi</td>
                <td>:</td>
                <td>
                    <?= ($row->prodiNama ?? ''); ?>
                </td>
            </tr>
            <tr style="vertical-align: top;">
                <td style="width:160px; text-align:justify; vertical-align: top;">judul <?= ($jenisTA ?? ''); ?> </td>
                <td>:</td>
                <td>
                    <?= ($row->judul ?? '').'.'; ?>
                </td>
            </tr>
        </table>
        <br>
        Tim Penguji:

        <table>
            <tr>
                <td style="width:120px;">1. Ketua </td>
                <td>:</td>
                <td>
                    <?= ($row->namaKetua ?? ''); ?>
                </td>
            </tr>

    
            <tr>
                
            <td>2. <?= $labelPenguji2; ?> </td>

                <td>:</td>
                <td>
                     <?= $penguji2; ?>
                </td>
            </tr>
            <tr>
                <td>3. <?= $labelPenguji3; ?></td>
                <td>:</td>
                <td>
                    <?= ($row->namapenguji1 ?? ''); ?>
                </td>
            </tr>
        </table>
        <br>

        Nama Terang dan Tanda Tangan Penguji:
        <table>
            <tr>
                <td style="width:400px;">1. <?= ($row->namaKetua ?? ''); ?> </td>
                <td>1......................</td>
                <td>
                    
                </td>
            </tr>
            <tr>
                <td></td>
            </tr>

            <tr>
                <td>2. <?= ($penguji2 ?? ''); ?> </td> <?= $penguji2; ?>
                <td></td>
                <td>2......................
                    
                </td>
            </tr>
            <tr>
                <td></td>
            </tr>
            <tr>
                <td>3. <?= ($row->namapenguji1 ?? ''); ?></td>
                <td>3......................</td>
                <td>
                    
                </td>
            </tr>
        </table>
        <br>

        <table>
            <tr>
                <td style="width:220px;">Nilai Ujian <?= ucwords(($jenisTA ?? '')); ?>  </td>
                <td>:</td>
                <td>......................
                </td>
            </tr>
            <tr>
                <td>IPK </td>
                <td>:</td>
                <td>......................
                </td>
            </tr>
            <tr>
                <td>Keterangan</td>
                <td>:</td>
                <td>..............................................................................................................
                </td>
            </tr>
        </table>
        <br>

        <table>
            <tr>
                <td style="width:400px;">Nama Terang dan Tanda Tangan Mahasiswa: </td>
                <td></td>
                <td>
                    
                </td>
            </tr>
        </table>

        <table>

            <tr>
                <td><?= $namaMhs; ?> </td>
                <td></td>
                <td>.......................
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="">
    <div class="" style="display:inline-block;width:49%;vertical-align: top;"></div>
    <div class="" style="display:inline-block;width:49%;vertical-align: top;">
            <br>Yogyakarta, <?= $formatter->format(strtotime($row->tglPendadaran)); ?>

            <br>

            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : 'a.n. '; ?>Dekan,<br>
            <?= ($row->jabatanLengkap ?? '') == 'Dekan' ? '' : ($row->jabatanLengkap ?? '') . ''; ?>
        <br><br><br><br>
        <?= ($row->penandatanganNama ?? ''); ?><br>
        NIP <?= ($row->pejabatNip ?? ''); ?>
    </div>
</div>



<?php
}
?>

</div>

</div>

<?= $this->endSection() ?>

</html>