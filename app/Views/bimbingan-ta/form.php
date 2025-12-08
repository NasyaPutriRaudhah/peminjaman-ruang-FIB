<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<link rel="stylesheet" href="//code.jquery.com/ui/1.13.1/themes/base/jquery-ui.css">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-header border-0">
        <h3 class="card-title">Form Ujian Tugas Akhir</h3>
    </div>

    <div class="card-body">
        <form action="<?= site_url('bimbinganTA/' . $action) . ($action == 'update' ? '/' . $row->idPendadaran : '') ?>" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Identitas Mahasiswa</label><span style="color:red;">*</span>
                <div class="form-row mb-2">
                    <div class="col-md-4">
                        <select style="height: 34px;" class="form-control mahasiswa" id="mahasiswa" name="mhsNiu" value="<?= $row->mhsNiu; ?>" required>
                            <option value="" disabled selected>Pilih mahasiswa</option>
                            <?php foreach ($mahasiswa as $mahasiswa) : ?>
                                <option value="<?= $mahasiswa->user_id ?>" <?= $row->mhsNiu == $mahasiswa->user_id ? 'selected' : ''; ?>>
                                    <?= $mahasiswa->nim ?> | <?= $mahasiswa->nama ?> | <?= $mahasiswa->prodiNamaSingkat ?>
                            </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                </div>
            </div>
            <input type="hidden" name="selectedId" value="">
            
            <?php
            if ($action != 'update')  {
            ?>
                    <input type="hidden" name="createdUser" value="<?= session('id'); ?>">
            <?php
            }
            else 
            {
            ?>
                    <input type="hidden" name="LastUpdateUser" value="<?= session('id'); ?>">

            <?php
            }
            ?>

            <div class="form-group">
                <label>Judul Tugas Akhir</label><span style="color:red;">*</span>
                <input placeholder="Judul Tesis" id='judul_tesis' autocomplete="off" type="text" class="form-control" name="judul" value="<?= $row->judul; ?>" required>
            </div>


            <div class="form-group">
                <label>Pembimbing</label><span style="color:red;">*</span>
                <div class="form-row mb-2">
                    <div class="col-md-4">
                        <select class="form-control dosen-select" id="pembimbing_1_select" name="dps" value="" required>
                            <option value="" disabled selected>Pilih Pembimbing 1</option>
                            <?php foreach ($dosen as $pembimbing1) : ?>
                                <option value="<?= $pembimbing1->nip ?>" <?= $row->dps == $pembimbing1->nip ? 'selected' : ''; ?>><?= $pembimbing1->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-control dosen-select" id="pembimbing_2_select" name="dps2" value="">
                            <option value="" disabled selected>Pilih Pembimbing 2</option>
                            <?php foreach ($dosen as $pembimbing2) : ?>
                                <option value="<?= $pembimbing2->nip ?>" <?= $row->dps2 == $pembimbing2->nip ? 'selected' : ''; ?>><?= $pembimbing2->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4" id="pembimbing_3">
                        <select class="form-control dosen-select" id="pembimbing_3_select" name="dps3" value="">
                            <option value="" disabled selected>Pilih Pembimbing 3</option>
                            <?php foreach ($dosen as $pembimbing3) : ?>
                                <option value="<?= $pembimbing3->nip ?>" <?= $row->dps3 == $pembimbing3->nip ? 'selected' : ''; ?>><?= $pembimbing3->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>
            </div>

 <!--           <div class="form-group">
                <label>Semester</label><span style="color:red;">*</span>
                <div class="col-md-2">
                        <select class="form-control" name="semId" value="" required>
                            <option value="" disabled selected>Pilih Semester</option>
                            <?php foreach ($semester as $semesterMulai) : ?>
                                <option value="<?= $semesterMulai->semId ?>" <?= $row->semId == $semesterMulai->semId ? 'selected' : ''; ?>><?= $semesterMulai->semJenis.' '.$semesterMulai->semTahun ?> </option>
                            <?php endforeach ?>
                        </select>
                </div>
            </div>
    -->
            <div class="form-group">
                <label>Nomor Surat Pembimbing</label><span style="color:red;">*</span>
                <div class="col-sm-4">
                    <input placeholder="Nomor Surat" id="no_surat" autocomplete="off" type="text" class="form-control" name="nmrSurat" value="<?= $row->nmrSurat; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Tanggal Surat Tugas Pembimbing</label><span style="color:red;">*</span><br />
                <div class="col-sm-4">
                    <input type="date" class="form-control" name="tglSurat" onchange="get_nomor()" value="<?= $row->tglSurat; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Penandatangan</label><span style="color:red;">*</span>
                <div class="col-md-5">
                        <select class="form-control penandatangan" name="pejabatNip" value="" required>
                            <option value="" disabled selected>Pilih Penandatangan</option>
                            <?php foreach ($penandatangan as $penandatangan) : ?>
                                <option value="<?= $penandatangan->nip ?>" <?= $row->pejabatNip == $penandatangan->nip ? 'selected' : ''; ?>>
                                    <?= $penandatangan->nama_penandatangan.' ['.$penandatangan->kode.']' ?> </option>
                            <?php endforeach ?>
                        </select>
                </div>
            </div>

            <div class="form-group">
                <label>Tanggal Ujian</label>
                <div class="col-sm-4">
                    <input type="date" class="form-control" name="tglPendadaran" value="<?= $row->tglPendadaran; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Waktu Ujian</label>
                <div class="form-row mb-2">
                    <div class="col-md-1">
                        <input placeholder="mulai" id="waktuAwal" autocomplete="off" type="text" class="form-control" name="waktuAwal" value="<?= $row->waktuAwal; ?>">
                    </div> 
                    s.d.
                    <div class="col-md-1">
                        <input placeholder="selesai" id="waktuAkhir" autocomplete="off" type="text" class="form-control" name="waktuAkhir" value="<?= $row->waktuAkhir; ?>"> 
                    </div> 
                    WIB
                </div>
            </div>

            <div class="form-group">
                <label>Ruang Ujian</label>
                <div class="form-row mb-2">
                    <div class="col-md-4">
                        <input placeholder="ruang ujian" id="ruang" autocomplete="off" type="text" class="form-control" name="ruang" value="<?= $row->ruang; ?>">
                    </div> 
                    Jika secara daring, diisi DARING
                </div>
            </div>

            <div class="form-group">
                <label>Nomor Surat Tugas Penguji</label>
                <div class="col-sm-4">
                    <input placeholder="Nomor Surat Menguji" id="no_surat_menguji" autocomplete="off" type="text" class="form-control" name="nmrSurat2" value="<?= $row->nmrSurat2; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Ketua Penguji</label>
                <div class="form-row mb-2">
                    <div class="col-md-4">
                        <select class="form-control dosenketua-select" id="ketua_penguji_select" name="ketua" value="">
                            <option value="" disabled selected>Pilih Ketua Penguji</option>
                            <?php foreach ($dosen as $ketua) : ?>
                                <option value="<?= $ketua->nip ?>" <?= $row->ketua == $ketua->nip ? 'selected' : ''; ?>><?= $ketua->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Penguji</label><span style="color:red;">*</span>
                <div class="form-row mb-2">
                    <div class="col-md-4">
                        <select class="form-control penguji1-select" id="penguji1_select" name="penguji1" value="" >
                            <option value="" disabled selected>Pilih Penguji Utama</option>
                            <?php foreach ($dosen as $penguji1) : ?>
                                <option value="<?= $penguji1->nip ?>" <?= $row->penguji1 == $penguji1->nip ? 'selected' : ''; ?>><?= $penguji1->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-control penguji2-select" id="penguji_2_select" name="penguji2" value="">
                            <option value="" disabled selected>Pilih Anggota Penguji</option>
                            <?php foreach ($dosen as $penguji2) : ?>
                                <option value="<?= $penguji2->nip ?>" <?= $row->penguji2 == $penguji2->nip ? 'selected' : ''; ?>><?= $penguji2->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-control penguji3-select" id="penguji_3_select" name="penguji3" value="">
                            <option value="" disabled selected>Pilih Anggota Penguji</option>
                            <?php foreach ($dosen as $penguji3) : ?>
                                <option value="<?= $penguji3->nip ?>" <?= $row->penguji3 == $penguji3->nip ? 'selected' : ''; ?>><?= $penguji3->nama_publikasi ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>
            </div>


            <div class="mt-5">
                <button type="reset" class="btn btn-warning">Reset</button>
                <button type="submit" class="btn btn-primary" name="status" value="1">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('css') ?>
<style>
    .cf::before,
    .cf::after {
        display: table;
        content: '';
    }

    .cf::after {
        clear: both;
    }

    .hiddenContent {
        display: none;
    }

    .margin-bottom {
        margin-bottom: 5px;
    }

    .margin-left {
        margin-left: 5px;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('js') ?>
<script src="https://code.jquery.com/ui/1.13.1/jquery-ui.js"></script>
<script src="<?= base_url('/plugins/tinymce/tinymce.min.js'); ?>"></script>
<script>
    $(document).bind("contextmenu", function(e) {
        e.preventDefault();
    });
    $(document).ready(function() {
        $("#mahasiswa").change(function() {
            var selectedId = $(this).val();
            // Update the hidden input field value
            $('[name="selectedId"]').val(selectedId);

            // console.log(selectedId);
            var formData = new FormData();

            formData.append('selectedId', selectedId);
            $.ajax({
                url: '<?= site_url('bimbinganTA/get_mahasiswa/') ?>',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(data) {
                    var nim = data.mahasiswa.nim;
                    // Menambahkan value ke dalam form
                },
                error: function(e) {
                    console.log(e);
                }
            })
        })


        // Untuk mengaktifkan select2 (pilih dan pencarian)
        $('.mahasiswa').select2();
        $('.dosen-select').select2();
        $('.penguji1-select').select2();
        $('.penguji2-select').select2();
        $('.penguji3-select').select2();
        $('.dosenketua-select').select2();
        $('.pejabat').select2();
        $('.penandatangan').select2();




        // Untuk mematikan value dosen yang sudah dipilih
        $('.dosen-select').change(function() {
            var selectedValue = $(this).val();

            // Disable the selected value in all other selects
            $('.dosen-select').not(this).find('option[value="' + selectedValue + '"]').prop('disabled', true);
        });

        // Untuk mematikan value dosen yang sudah dipilih
        $('.penandatangan-select').change(function() {
            var selectedValue = $(this).val();

            // Disable the selected value in all other selects
            $('.penandatangan-select').not(this).find('option[value="' + selectedValue + '"]').prop('disabled', true);
        });
    })

    $('#prodi').change(function() {
        if ($(this).prop('checked')) {
            $('#jabatan_prodi').show();
        } else {
            $('#jabatan_prodi').hide();
        }
    })

    $('#departemen').change(function() {
        if ($(this).prop('checked')) {
            $('#jabatan_departemen').show();
        } else {
            $('#jabatan_departemen').hide();
        }
    })

    function addFormMahasiswa(data, formId) {
        var form = $('#' + formId);

        // Clear the current selected option
        form.val(null).trigger("change");

        // Set the selected option based on the fetched data
        form.val(data).trigger("change");
    }
    //=======================================================================================================================

    $("#add-tembusan").click(function() {
        $('#list-tembusan').append(`
            <div class="input-group input-group-sm mb-1 tembusan-item col-sm-5">
                <input type="text" class="form-control" placeholder="Tembusan" name="tembusan[]">
                <div class="input-group-append">
                    <button class="btn btn-outline-danger tembusan-btn-delete" type="button"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>
            `);

        $(".tembusan-btn-delete").click(function() {
            console.log($(this).closest('.tembusan-item'));
            $(this).closest('.tembusan-item').remove();
        });
    });
</script>
<?= $this->endSection() ?>
<?= $this->endSection() ?>