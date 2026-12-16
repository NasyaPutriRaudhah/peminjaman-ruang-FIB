<?php
function convertDays($daysString) {
  $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  
  $selectedDays = [];
  
  for ($i = 0; $i < strlen($daysString); $i++) {
      if ($daysString[$i] === '1') {
          $selectedDays[] = $days[$i];
      }
  }
  
  return implode(', ', $selectedDays);
}

function getVerifierIds($verifikator_ids) {
    if (is_array($verifikator_ids)) {
        return $verifikator_ids;
    }
    
    if (is_string($verifikator_ids)) {
        $decoded = json_decode($verifikator_ids);
        return is_array($decoded) ? $decoded : [];
    }
    
    return [];
}

function formatFasilitasTambahan($json) {
    $data = is_array($json) ? $json : json_decode((string) $json, true);
    if (!is_array($data)) return [];
    $labels = [
        'ruang_area' => 'Ruang/Area',
        'perlengkapan' => 'Perlengkapan',
        'peralatan' => 'Peralatan',
        'tempat' => 'Tempat/Ruang',
    ];
    $lines = [];
    foreach ($labels as $key => $label) {
        $items = $data[$key] ?? [];
        if (!is_array($items) || empty($items)) continue;
        $itemStrs = [];
        foreach ($items as $it) {
            $qty = $data['qty'][$it] ?? '';
            $itemStrs[] = ($qty !== '' && $qty !== null) ? $it . ' (' . $qty . ' bh)' : $it;
        }
        $lines[] = $label . ': ' . implode(', ', $itemStrs);
    }
    return $lines;
}
?>
<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<style>
    .fc-col-header-cell-cushion {
        color: black !important;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="card">
    <div class="card-header">
        <h4>Peminjaman Ruang</h4>
    </div>
    <div class="card-body">

    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="home-tab" data-toggle="tab" href="#home" role="tab">Tabel</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="profile-tab" data-toggle="tab" href="#profile" role="tab">Kalender</a>
        </li>
        <li class="nav-item">
            <div class="btn-toolbar mt-1 ml-1" role="toolbar">
                <div class="btn-group btn-group-sm mr-2" role="group" aria-label="First group">
                    <a class="btn btn-success" href="<?= site_url('suratpeminjaman/create'); ?>">Tambah</a>
                </div>
                <a class="btn btn-sm btn-outline-primary" target="_blank" title="Download Petunjuk Pembuatan Surat Aktif" href="<?= base_url('/user_manual/Petunjuk Sistem Peminjaman Ruang Baru (1).jpg'); ?>">Petunjuk Peminjaman Ruang</a>
            </div>
        </li>
        <?php if (session('jenis_user') == 'admin'): ?>
        <li class="nav-item mx-3 my-auto">
            <button class="btn btn-sm btn-outline-warning" onclick="showValidasiModal()" type="button">
                <i class="fa-solid fa-shield-check"></i> Validasi Surat Terverifikasi
            </button>
        </li>
        <?php endif; ?>
        <?php if ($isVerifikator) : ?>
        <li class="nav-item mx-2 my-auto">
            <a class="btn btn-sm btn-primary" href="<?= site_url('suratpeminjaman/dashboard'); ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard Verifikator
            </a>
        </li>
        <li class="nav-item mx-2 my-auto">
            <a class="btn btn-sm btn-outline-secondary" href="#" data-toggle="modal" data-target="#modal-import-kelas">Import Data</a>
        </li>
        <?php endif; ?>
        <?php if ($isVerifikator) : ?>
        <li class="nav-item mx-3 my-auto">
            <a class="btn btn-sm btn-outline-danger" href="#" data-toggle="modal" data-target="#modal-hapus-kelas">Hapus Data Kelas</a>
        </li>
        <?php endif; ?>

        <li class="nav-item mx-auto">
                <form action="<?= site_url('suratpeminjaman/index'); ?>" method="GET" class="d-flex" style="gap:8px;flex-direction:row !important;">
                    <div class="input-group input-group-sm" style="height: 100%; width: auto; min-width:300px; max-width:450px;">
                        <input type="text" class="form-control" name="q" placeholder="Cari..." value="<?= $q ?? '' ?>">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="submit">
                                <i class="fa-solid fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <!-- Filter Gedung -->
                    <select class="form-select form-select-sm mx-1" name="gedung_filter" id="gedung_filter" onchange="this.form.submit()" style="width:80px;min-width:40px;max-width:120px;">
                        <option value=""<?= ($gedung_filter === '' || $gedung_filter === null) ? ' selected' : '' ?>>Semua Gedung</option>
                        <?php
                        if (isset($listGedung)) {
                            foreach ($listGedung as $gedung) {
                                $selected = ((int)$gedung_filter === (int)$gedung->id) ? 'selected' : '';
                                echo "<option value=\"{$gedung->id}\" $selected>{$gedung->nama_gedung}</option>";
                            }
                        }
                        ?>
                    </select>

                    <!-- Filter Pemilik Kegiatan -->
                    <?php
                    $tipeLabels = [
                        'I' => 'Fakultas',
                        'A' => 'Mahasiswa MIPA',
                        'C' => 'Departemen Matematika',
                        'D' => 'Departemen IKE',
                        'G' => 'Departemen Fisika',
                        'F' => 'Departemen Kimia',
                        'E' => 'Umum',
                    ];
                    ?>
                    <select class="form-select form-select-sm mx-1" name="pemilik_filter" id="pemilik_filter" onchange="this.form.submit()" style="min-width:90px;max-width:140px;">
                        <option value=""<?= ($pemilik_filter === '' || $pemilik_filter === null) ? ' selected' : '' ?>>Semua Pemilik</option>
                        <?php
                        foreach ($tipeLabels as $tipe => $label) {
                            $selected = ((string)$pemilik_filter === (string)$tipe) ? 'selected' : '';
                            echo "<option value=\"{$tipe}\" $selected>{$label}</option>";
                        }
                        ?>
                    </select>
                    
                    <?php
                    $statusLabels = [
                        '-2' => 'Ditolak',
                        '0' => 'Draft',
                        '1' => 'Baru',
                        '2' => 'Terverifikasi',
                        '5' => 'Menunggu Pembayaran',
                    ];
                    ?>
                    <select class="form-select form-select-sm mx-1" name="status_filter" id="status_filter" onchange="this.form.submit()" style="min-width:90px;max-width:160px;">
                        <option value=""<?= ($status_filter === '' || $status_filter === null) ? ' selected' : '' ?>>Semua Status</option>
                        <?php
                        foreach ($statusLabels as $statusVal => $label) {
                            $selected = ((string)$status_filter === (string)$statusVal) ? 'selected' : '';
                            echo "<option value=\"{$statusVal}\" $selected>{$label}</option>";
                        }
                        ?>
                    </select>
                    
                    <!-- Per Page -->
                    <div class="input-group input-group-sm mx-1" style="width: auto; min-width:70px; max-width:110px;">
                        <select class="form-select form-select-sm" name="perPage" id="perPage" onchange="this.form.submit()" style="width:70px;min-width:60px;max-width:100px;">
                            <?php 
                            $options = [10, 25, 50, 75, 100];
                            $currentPerPage = $perPage ?? 10;
                            foreach ($options as $option): 
                            ?>
                            <option value="<?= $option ?>" <?= $currentPerPage == $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
        </li>
    </ul>
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active" id="home" role="tabpanel">
   
        <?php
        $jenis_user = session('jenis_user');
        $akses      = [
            'edit'      => 'disabled',
            'delete'    => 'disabled',
            'download'  => 'disabled',
            'comment'   => 'disabled',
            'upload_pj' => '',
            'preview'   => 1,
            'share'     => '',
            'approve'   => 'disabled',
        ];
        ?>
        <table class="table table-sm mt-2 mb-4" style="font-size:90%;">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">No Pengajuan<br>Nama Kegiatan</th>
                    <th scope="col">Fasilitas yang Dipinjam<br>Jadwal</th>
                    <th scope="col">Biaya Total</th>
                    <th scope="col">Pengaju<br>Tanggal Pengajuan</th>
                    <th scope="col">Pemilik Kegiatan</th>
                    <th scope="col">Verifikator</th>
                    <th scope="col">Tembusan</th>
                    <th>
                        <a href="<?= site_url('suratpeminjaman/index'); ?>?q=<?= $q; ?>&sort_column=status&sort_order=<?= $sort_order == 'asc' ? 'desc' : 'asc'; ?>">Status</a>
                        <i class="pl-2 <?= $sort_column == 'status' ? '' : 'text-white'; ?> fa-solid fa-arrow-<?= $sort_column == 'status' && $sort_order == 'desc' ? 'down' : 'up'; ?>"></i>
                    </th>
                    <th scope="col" style="width: 10%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row) : ?>
                    <tr>
                        <th scope="row">
                            <?= empty($no) ? $no = 1 : ++$no ?>
                        </th>
                        <td>
                            <?= $row->no_surat ?><br>
                            <?= $row->nama_surat ?>
                        </td>
                        <!-- <td>
                            <?= empty($row->surat_pengajuan) ? '' :
                                '<br><a href="' . site_url('suratpeminjaman/suratpengajuan/' . $row->id) . '" target="__blank">surat pengajuan</a>' ?>
                        </td> -->
                        <td>
                            <?php $ftLines = formatFasilitasTambahan($row->fasilitas_tambahan ?? ''); ?>
                            <?php if (!empty($ftLines)): ?>
                                <div class="mb-1">
                                    <small class="text-muted d-block"><strong>Fasilitas tambahan:</strong></small>
                                    <?php foreach ($ftLines as $ftLine): ?>
                                        <small class="d-block" style="padding-left:6px;">- <?= esc($ftLine) ?></small>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <ul>
                            <?php $repeat_id = -1; ?>
                            <?php foreach ($row->jadwals as $i => $jadwal) : ?>
                                <?php if($repeat_id != $jadwal->repeat_id) : ?>
                                <li>
                                <?= $jadwal->ruang->nama_ruang ?>
                                <?= !empty($jadwal->ruang->gedung->nama_gedung) ? '/ ' . $jadwal->ruang->gedung->nama_gedung : '' ?><br>
                                <?= !empty($jadwal->tanggal_mulai_pinjam) ? format_date($jadwal->tanggal_mulai_pinjam, 'j F Y H:i') : '' ?> - 
                                <?= !empty($jadwal->tanggal_selesai_pinjam) ? 
                                    (format_date($jadwal->tanggal_mulai_pinjam, 'j F Y') == format_date($jadwal->tanggal_selesai_pinjam, 'j F Y') ? format_date($jadwal->tanggal_selesai_pinjam, 'H:i')
                                    : format_date($jadwal->tanggal_selesai_pinjam, 'j F Y H:i')) : '' ?>
                                <?php
                                    $db = \Config\Database::connect();
                                    $repeat_id = $jadwal->repeat_id ?? -1;
                                    $result = $db->query("SELECT * FROM mrbs_repeat WHERE id = $repeat_id")->getRow();
                                ?>
                                <?php
                                if($result) {
                                    switch ($result->rep_type) {
                                        case 1:
                                            echo "<br>Setiap " . ($result->rep_interval == 1 ? '' : $result->rep_interval . ' ') . "hari, 
                                            Hingga: " . date('Y-m-d', $result->end_date);
                                            break;
                                        case 2:
                                            echo "<br>Setiap " . ($result->rep_interval == 1 ? '' : $result->rep_interval . ' ') . "minggu, 
                                            Hari: " . convertDays($result->rep_opt) . "<br />
                                            Hingga: " . date('Y-m-d', $result->end_date);
                                            break;
                                        case 3:
                                            $setiap = '';
                                            if(!empty($result->month_absolute)) {
                                                $setiap = 'tanggal ' . $result->month_absolute;
                                            } elseif (!empty($result->month_relative)){
                                                $relative_week = (int)$result->month_relative;  // Ambil bagian minggu relatif sebagai integer
                                                $day_of_week = substr($result->month_relative, -2);  // Ambil bagian hari (SU, MO, dll.)
                                                $monthRelativeOrdLabel = [
                                                    '1' => 'Minggu pertama',
                                                    '2' => 'Minggu kedua',
                                                    '3' => 'Minggu ketiga',
                                                    '4' => 'Minggu keempat',
                                                    '5' => 'Minggu kelima',
                                                    '-1' => 'Minggu terakhir',
                                                    '-2' => 'Minggu kedua terakhir',
                                                    '-3' => 'Minggu ketiga terakhir',
                                                    '-4' => 'Minggu keempat terakhir',
                                                    '-5' => 'Minggu kelima terakhir'
                                                ];
                                                
                                                $monthRelativeDayLabel = [
                                                    'SU' => 'Minggu',
                                                    'MO' => 'Senin',
                                                    'TU' => 'Selasa',
                                                    'WE' => 'Rabu',
                                                    'TH' => 'Kamis',
                                                    'FR' => 'Jumat',
                                                    'SA' => 'Sabtu'
                                                ];
                                                $setiap = $monthRelativeDayLabel[$day_of_week] . ' ' . $monthRelativeOrdLabel[$relative_week];
                                            }
                                            echo "<br>Setiap " . ($result->rep_interval == 1 ? '' : $result->rep_interval . ' ') . "bulan, 
                                            $setiap<br />
                                            Hingga: " . date('Y-m-d', $result->end_date);
                                            break;
                                        case 4:
                                            echo "<br>Setiap " . ($result->rep_interval == 1 ? '' : $result->rep_interval . ' ') . "tahun, 
                                            Hingga: " . date('Y-m-d', $result->end_date);
                                            break;
                                        default:
                                            break;
                                    }
                                }
                                ?>
                                </li>    
                                <?php endif; ?>                          
                            <?php endforeach; ?>
                            </ul>
                        </td>
                        <td>
                            <?= ($row->biaya_total ?? 0) == 0 ? 'Gratis' : number_format($row->biaya_total, 0, '.', '.') ?>
                        </td>
                        <td>
                            <?= $row->user->nama ?? '' ?><br>
                            <?= !empty($row->created_at) ? format_date($row->created_at, 'j F Y, H:i') : '' ?>
                        </td>
                        <td>
                            <?php
                                switch ($row->tipe) {
                                    case 'I':
                                        echo 'Fakultas';
                                        break;
                                    case 'A':
                                        echo 'Mahasiswa MIPA';
                                        break;
                                    case 'C':
                                        echo 'Departemen Matematika';
                                        break;
                                    case 'D':
                                        echo 'Departemen IKE';
                                        break;
                                    case 'G':
                                        echo 'Departemen Fisika';
                                        break;
                                    case 'F':
                                        echo 'Departemen Kimia';
                                        break;
                                    case 'E':
                                        echo 'Umum';
                                        break;
                                    default:
                                        echo "Unknown";
                                        break;
                                } 
                            ?>
                        </td>
                        <td>
                            <?= $row->namaVerifikasiVerifikator() ?><br>
                        </td>
                        <td>
                            <?php 
                            if (!empty($row->tembusan_ids)) {
                                $tembusan_names = $row->getNamaTembusan($row->tembusan_ids);
                                if (is_array($tembusan_names)) {
                                    echo implode('<br>', $tembusan_names);
                                } else {
                                    echo $tembusan_names;
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td class="<?= in_array(session('jenis_user'), ['dekan', 'wadek']) ? 'bg-danger' : ''; ?>">
                            <?= get_status($row->status); ?>
                            <?= $row->verifikasi_verifikator == 1 ? '<br><span class="badge bg-success">verifikator</span>' : ''; ?>
                            <?= $row->verifikasi_departemen == 1 && $row->departemen_pengusul != 'Fakultas' ? '<br><span class="badge bg-success">departemen</span>' : ''; ?>
                        </td>
                        <td class="pl-3">
                            <?php
                            $jadwal = $row->getJadwals();
                            $gedung_id = [];
                            foreach ($jadwal as $j) {
                                $ruang = $j->getRuangId();
                                $gedung = $ruang->getGedungId();
                                $gedung_id[] = $gedung->id;
                            }
                            $gedung_match = !empty($gedung_id) && isset($gedung_id[0]) && in_array($gedung_id[0], $gedung_ids);

                            $akses      = [
                                'edit'      => (session('id') == $row->user->id || ($isVerifikator && $gedung_match)) && $row->status <= 1 ? '' : 'disabled',
                                'delete'    => $isVerifikator && ($gedung_match || empty($gedung_id)) && $row->status <= 1 && $row->status != -2 ? '' : 'disabled',
                                'download'  => (session('id') == $row->user->id || $isVerifikator) && $row->status == 2 ? '' : 'disabled',
                                'comment'   => $row->status < 6 && !in_array($jenis_user, ['dekan', 'wadek']) ? '' : 'disabled',
                                'upload_pj' => '',
                                'preview'   => 1,
                                'share'     => '',
                                'approve' => $isVerifikator && $gedung_match && ($row->status == 1 || $row->status == 5) && 
                                (
                                    // Case 1: No verifier assigned
                                    (empty($row->verifikasi_verifikator) && empty($row->tembusan_ids)) ||
                                    
                                    // Case 2: User is in the assigned verifiers list
                                    (!empty($row->tembusan_ids) && in_array($pegawai_id, getVerifierIds($row->tembusan_ids)))
                                ) ? '' : 'disabled',
                            ];
                            ?>
                            <div class="row">

                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-warning <?= $akses['edit'] ?>"  <?= ($isVerifikator || $row->user->id == session('id')) ? '' : 'hidden'?> title="edit" href="<?= site_url("suratpeminjaman/edit/" . $row->id); ?>">
                                        <i class="fa-solid fa-pencil"></i>
                                    </a>
                                    <a class="btn btn-danger <?= $akses['delete'] ?>" <?= $isVerifikator ? '' : 'hidden'?> title="delete" href="<?= site_url("suratpeminjaman/delete/" . $row->id); ?>" onclick="return confirm('Apakah anda yakin ingin menghapus surat-peminjaman ini?');" style="min-width:32px;">
                                        <i class="fa-solid fa-times"></i>
                                    </a>
                                    <a class="btn btn-info btn-sm <?= $akses['download'] ?>" title="Download PDF" 
                                    href="<?= site_url("suratpeminjaman/download/" . $row->id); ?>">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                    <a class="btn btn-primary btn-sm <?= $akses['upload_pj']; ?>" title="Unggah Laporan Pertanggungjawaban" href="<?= base_url("/surattugas/upload/" . $row->id); ?>">
                                        <i class="fa-solid fa-upload"></i>
                                    </a>
                                    <!-- <a class="btn btn-success" title="Surat Jawaban"
                                        href="<?= site_url("suratpeminjaman/topdf/" . $row->id); ?>">
                                        <i class="fa-solid fa-eye"></i>
                                    </a> -->
                                    <a class="btn btn-success btn-sm button-preview border-secondary" title="Lihat / Setujui" href="#" onclick="viewpdf('<?= $row->id; ?>', <?= $akses['preview']; ?>);viewpdf('<?= $row->id; ?>', <?= $akses['preview']; ?>, true);" data-komentar="<?= $row->komentar; ?>" data-approve="<?= $akses['approve']; ?>" data-status="<?= $row->status; ?>">
                                        <!-- <i class="fa-solid fa-<?= $akses['approve'] != 'disabled' && in_array($jenis_user, ['verifikator', 'departemen', 'dekan', 'wadek']) ? 'check' : 'eye'; ?>"></i> -->
                                        <i class="fa-solid fa-<?= $akses['approve'] != 'disabled' ? 'check' : 'eye'; ?>"></i>
                                    </a>
                                </div>

                            </div>
                            <?php if (!(empty($row->komentar) || $row->status == 5)) : ?>
                                <div class="row"><i>Komentar:<br><?= $row->komentar ?></i></div>
                            <?php endif ?>
                            <!-- <div class="row">

                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-primary btn-sm <?= $akses['upload_pj']; ?>"
                                        title="Unggah Laporan Pertanggungjawaban"
                                        href="<?= base_url("/surattugas/upload/" . $row->id); ?>">
                                        <i class="fa-solid fa-upload"></i>
                                    </a>
                                    <?php if (!in_array($jenis_user, ['dekan', 'wadek'])) : ?>
                                        <a class="btn btn-warning btn-sm button-komentar <?= $akses['comment']; ?>"
                                            title="Lihat Komentar" href="#modal-komentar" data-toggle="modal"
                                            data-komentar="<?= $row->komentar ?? '-- tidak ada komentar --'; ?>">
                                            <i class="fa-solid fa-comment-dots" <?= empty($row->komentar) || $row->status == 5 ? '' : 'style="color:red;"'; ?>></i>
                                        </a>
                                    <?php endif ?>
                                    <a class="btn btn-info btn-sm button-preview border-secondary" title="Lihat dan Setujui"
                                        href="#"
                                        onclick="viewpdf('<?= $row->id; ?>', <?= $akses['preview']; ?>);viewpdf('<?= $row->id; ?>', <?= $akses['preview']; ?>, true);"
                                        data-komentar="<?= $row->komentar; ?>" data-approve="<?= $akses['approve']; ?>">
                                        <i class="fa-solid fa-person-circle-check"></i>
                                    </a>
                                </div>

                            </div> -->
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <?= str_replace('<a ', '<a class="page-link" ', str_replace('<li class="', '<li class="page-item ', $pager->links())); ?>        

        </div>
        <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="profile-tab">
            <iframe id="mrbs-iframe" src="<?= site_url('suratpeminjaman/mrbsview') ?>" 
                style="border:0; width:100%; min-height:800px;" frameborder="0"></iframe>
            <script>
            function resizeMRBSIframe() {
                var iframe = document.getElementById('mrbs-iframe');
                if (!iframe) return;
                try {
                    var doc = iframe.contentDocument || iframe.contentWindow.document;
                    if (doc && doc.body && doc.body.scrollHeight > 0) {
                        iframe.style.height = doc.body.scrollHeight + 'px';
                    } else {
                        setTimeout(resizeMRBSIframe, 200);
                    }
                } catch (e) {
                }
            }
            document.getElementById('mrbs-iframe').addEventListener('load', resizeMRBSIframe);
            window.addEventListener('resize', resizeMRBSIframe);
            document.addEventListener('DOMContentLoaded', function() {
                if (window.jQuery) {
                    jQuery('a[data-toggle="tab"][href="#profile"]').on('shown.bs.tab', function () {
                        var iframe = document.getElementById('mrbs-iframe');
                        if (iframe && iframe.contentWindow) {
                            try {
                                iframe.contentWindow.dispatchEvent(new Event('resize'));
                            } catch (e) {}
                        }
                        resizeMRBSIframe();
                    });
                    if (location.hash === '#profile') { jQuery('#profile-tab').tab('show'); }
                    if (new URLSearchParams(location.search).get('tab') === 'tabel') { jQuery('#home-tab').tab('show'); }
                }
            });
            </script>
        </div>
        </div>
    </div>
    </div>
</div>
<!-- <div id='calendar' class="m-4" style="width:1200px;"></div> -->

<!-- Loading Modal for Validasi -->
<div class="modal fade" id="modal-validasi-loading" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="spinner-border text-warning mb-3" role="status" style="width: 3rem; height: 3rem;">
                    <span class="sr-only">Loading...</span>
                </div>
                <h5>Memproses Validasi Surat</h5>
                <p class="mb-0">Mohon tunggu, sedang memvalidasi semua surat yang sudah terverifikasi...</p>
                <small class="text-muted">Proses ini mungkin memakan waktu beberapa menit</small>
            </div>
        </div>
    </div>
</div>



<!-- Preview Modal -->
<div class="modal fade" id="modal-pdf" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:95%;">
        <div class="modal-content">
            <div class="modal-body">

                <div class="row">
                    <div class="col-sm-5">
                        Surat Pengajuan
                        <div id="pdf-container2" style="border:solid #ccc 1px;background-color:#ddd;height:750px;overflow-y: scroll;"></div>
                    </div>
                    <div class="col-sm-5" id>
                        Surat Jawaban
                        <div id="pdf-container" style="border:solid #ccc 1px;background-color:#ddd;height:750px;overflow-y: scroll;"></div>
                    </div>
                    <div class="col-sm-2" id="preview-panel">
                        <form id="form-komentar" style="float:left;" action="" method="POST">
                            <input type="hidden" name="surat_id" id="surat_id" value="">
                            <?= csrf_field() ?>
                            <div class="form-group mb-1">
                                <label>Komentar</label>
                                <textarea class="form-control" name="komentar" id="komentar" rows="5" style="font-size: 80%; width: 220px;"></textarea>
                            </div>
                            <div class="form-group comment-btn">
                                <button class="btn btn-sm btn-primary" type="submit">Komentari</button>
                            </div>
                            <?php if (!empty($nextVerifikator)): ?>
                            <div class="form-group mb-1 verifikator-section">
                                <label>Teruskan Verifikasi Lanjutan</label>
                                <select class="form-control select2" name="verifikator_ids[]" id="verifikator_ids" style="font-size: 80%; width: 220px;" multiple>
                                    <?php foreach ($verifikators as $verifikator): ?>
                                        <?php if ($verifikator->golongan > ($currentVerifikator->golongan ?? 0)): ?>
                                            <option value="<?= $verifikator->pegawai_id ?>" <?= ((int)$verifikator->pegawai_id === (int)$nextVerifikator->pegawai_id) ? 'selected' : '' ?>>
                                                Tahap <?= (int)$verifikator->golongan ?> - <?= esc($verifikator->nama) ?> (<?= esc($verifikator->username ?? '') ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Default: Tahap <?= (int)$nextVerifikator->golongan ?> (<?= esc($nextVerifikator->username ?? $nextVerifikator->nama) ?>)</small>
                            </div>
                            <div class="form-group mt-2 verifikator-section">
                                <button type="submit" name="action" value="assign" class="btn btn-info btn-sm btn-block">
                                    <i class="fa-solid fa-share"></i> Teruskan ke <?= esc($nextVerifikator->nama) ?>
                                </button>
                            </div>
                            <?php elseif (!empty($currentVerifikator)): ?>
                            <div class="alert alert-info py-1 px-2 verifikator-section" style="font-size: 80%;">
                                <i class="fas fa-flag-checkered"></i> Anda berada pada tahap verifikator akhir.
                            </div>
                            <?php endif; ?>
                            
                            <div class="form-group" style="position: absolute;bottom:0;">
                                <button type="submit" name="status" value="-1" id="decline" class="btn btn-danger" onclick="return confirm('Jika anda memilih decline, maka surat akan dikembalikan akses ke pembuat surat. Apakah anda yakin ingin mendecline surat ini?');">Decline</button>
                                <button type="submit" name="status" value="<?= in_array($jenis_user, ['dekan', 'wadek']) ? 2 : 2; ?>" id="approve" class="btn btn-success" onclick="return confirm('Apakah anda yakin ingin menyetujui surat ini?');">Approve</button>
                                <button type="submit" id="approve-no-nomor" class="btn btn-outline-success" formaction="<?= site_url('suratpeminjaman/approveWithoutNomor'); ?>" onclick="return confirm('Setujui tanpa nomor surat jawaban dan tanpa validasi PDF?');">Approve Tanpa Nomor</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>



<!-- Komentar -->
<div class="modal fade" id="modal-komentar" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="padding:20px;">
            <b>Komentar:</b>
            <p id="komentar"></p>
        </div>
    </div>
</div>

<!-- Import Data Modal -->
<div class="modal fade" id="modal-import-kelas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Data</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="importTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="kelas-tab" data-toggle="tab" href="#kelas-import" role="tab">Import Jadwal Kelas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="ujian-tab" data-toggle="tab" href="#ujian-import" role="tab">Import Jadwal Ujian</a>
                    </li>
                </ul>
                <div class="tab-content mt-3" id="importTabContent">
                    <!-- Kelas Import Tab -->
                    <div class="tab-pane fade show active" id="kelas-import" role="tabpanel">
                        <form action="<?= site_url('suratpeminjaman/importjadwalkelas'); ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <label for="tahun_excel">Tahun</label>
                                <select class="form-control" id="tahun_excel" name="tahun" required>
                                    <option value="">Pilih Tahun</option>
                                    <?php
                                    $currentYear = date('Y');
                                    for ($i = $currentYear - 2; $i <= $currentYear + 2; $i++):
                                    ?>
                                        <option value="<?= $i ?>" <?= $i == $currentYear ? 'selected' : '' ?>><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="semester_excel">Semester</label>
                                <select class="form-control" id="semester_excel" name="semester" required>
                                    <option value="">Pilih Semester</option>
                                    <option value="1">Gasal (1)</option>
                                    <option value="2">Genap (2)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="excel_file">File Excel</label>
                                <input type="file" class="form-control-file" id="excel_file" name="excel_file" accept=".xls,.xlsx" required>
                                <small class="form-text text-muted">Format: .xls atau .xlsx</small>
                            </div>
                            <div class="text-right mt-3">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Import Jadwal Kelas
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Ujian Import Tab -->
                    <div class="tab-pane fade" id="ujian-import" role="tabpanel">
                        <form action="<?= site_url('suratpeminjaman/importjadwalujian'); ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <div class="form-group">
                                <label for="exam_schedule_file">File Excel Jadwal Ujian</label>
                                <input type="file" class="form-control-file" id="exam_schedule_file" name="exam_schedule_file" accept=".xls,.xlsx" required>
                                <small class="form-text text-muted">Format: .xls atau .xlsx</small>
                            </div>
                            <div class="alert alert-warning mt-3">
                                <i class="fa-solid fa-exclamation-triangle"></i>
                                <strong>Perhatian:</strong> Semua peminjaman ruang yang ada pada tanggal ujian akan otomatis ditolak dengan keterangan "Ruangan digunakan untuk ujian".
                            </div>
                            <div class="text-right mt-3">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Import Jadwal Ujian
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hapus Data Kelas Modal -->
<div class="modal fade" id="modal-hapus-kelas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fa-solid fa-trash"></i> Hapus Data Kelas</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Form Section -->
                <div id="hapus-form-section">
                    <form id="form-hapus-kelas" action="<?= site_url('suratpeminjaman/hapusDataKelas'); ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="alert alert-warning">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <strong>Perhatian!</strong> Data yang dihapus adalah peminjaman dengan status <strong>Terverifikasi</strong> dan <strong>belum memiliki nomor surat jawaban</strong>, yang jadwalnya jatuh pada tanggal yang dipilih.
                        </div>
                        <div class="form-group">
                            <label for="tanggal_hapus">Pilih Tanggal</label>
                            <input type="date" class="form-control" id="tanggal_hapus" name="tanggal_hapus" required>
                            <small class="form-text text-muted">Semua data kelas pada tanggal ini yang memenuhi syarat akan dihapus.</small>
                        </div>
                        <div class="text-right mt-3">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger" id="btn-hapus-submit">
                                <i class="fa-solid fa-trash"></i> Hapus
                            </button>
                        </div>
                    </form>
                </div>
                <!-- Loading Section -->
                <div id="hapus-loading-section" style="display:none;">
                    <div class="text-center py-4">
                        <div class="spinner-border text-danger mb-3" role="status" style="width: 3rem; height: 3rem;">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <h5>Menghapus Data Kelas...</h5>
                        <p class="mb-1">Tanggal: <strong id="hapus-tanggal-display"></strong></p>
                        <p class="text-muted mb-0">Mohon tunggu, proses penghapusan sedang berjalan.</p>
                        <small class="text-muted">Jangan tutup halaman ini.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('js') ?>
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js'></script>
<script src="<?= base_url('pdf.js'); ?>"></script>
<script>
    $('#form-hapus-kelas').on('submit', function(e) {
        var tanggal = $('#tanggal_hapus').val();
        if (!tanggal) return false;
        if (!confirm('Apakah Anda yakin ingin menghapus data kelas pada tanggal ' + tanggal + '? Tindakan ini tidak dapat dibatalkan.')) {
            e.preventDefault();
            return false;
        }
        $('#hapus-tanggal-display').text(tanggal);
        $('#hapus-form-section').hide();
        $('#hapus-loading-section').show();
        $('#modal-hapus-kelas .close').hide();
        $('#modal-hapus-kelas').modal({backdrop: 'static', keyboard: false});
    });

    // Reset modal when closed
    $('#modal-hapus-kelas').on('hidden.bs.modal', function () {
        $('#hapus-form-section').show();
        $('#hapus-loading-section').hide();
        $('#modal-hapus-kelas .close').show();
    });

    // Function to show loading modal and redirect to fixValidasi
    function showValidasiModal() {
        if (confirm('Apakah Anda yakin ingin memvalidasi semua surat yang sudah terverifikasi? Proses ini mungkin memakan waktu.')) {
            $('#modal-validasi-loading').modal('show');
            // Redirect after a short delay to allow modal to show
            setTimeout(function() {
                window.location.href = "<?= site_url('suratpeminjaman/fixValidasi') ?>";
            }, 500);
        }
    }

    function viewpdf(id, akses, suratJawaban = false) {
        $('#modal-pdf').modal('show')
        $('#form-komentar').attr('action', "<?= site_url('suratpeminjaman/update/') ?>" + id);
        $('#surat_id').val(id);
        if (akses) {
            $('#preview-panel').show()
        } else {
            $('#preview-panel').hide()
        }
        var container = document.getElementById(suratJawaban ? 'pdf-container2' : 'pdf-container');
        container.innerHTML = '<div class="text-center p-3">Loading PDF...</div>';
        
        var url = suratJawaban ? ("<?= site_url('suratpeminjaman/suratpengajuan/') ?>" + (id ?? '')) : ("<?= site_url('suratpeminjaman/suratjawaban/') ?>" + id);
        var pdfjsLib = window['pdfjs-dist/build/pdf'];
        pdfjsLib.GlobalWorkerOptions.workerSrc = '<?= base_url('pdf.worker.js'); ?>';
        var loadingTask = pdfjsLib.getDocument(url);
        loadingTask.promise.then(function(pdf) {
            console.log('PDF loaded');
            container.innerHTML = ''
            container.innerHTML = '';

            for (var pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
                pdf.getPage(pageNumber).then(function(page) {
                    console.log('Page loaded');

                    var scale = 1.25;
                    var viewport = page.getViewport({
                        scale: scale
                    });

                    var wrapper = document.createElement("div");
                    var canvas = document.createElement("canvas");
                    var context = canvas.getContext('2d');
                    wrapper.style.marginBottom = "16px";
                    canvas.height = viewport.height;
                    canvas.width = viewport.width;
                    canvas.style.margin = "0 auto";
                    canvas.style.display = "block";
                    canvas.style.border = "solid #ccc 1px";

                    wrapper.appendChild(canvas)
                    container.appendChild(wrapper);

                    var renderContext = {
                        canvasContext: context,
                        viewport: viewport
                    };
                    var renderTask = page.render(renderContext);
                    renderTask.promise.then(function() {
                        console.log('Page rendered');
                    });
                })
            }
        }).catch(function(error) {
            console.error('Error during PDF rendering:', error);
            container.innerHTML = suratJawaban ? 
            '<div class="text-center p-3 text-danger">Tidak ada surat pengajuan</div>' : 
            '<div class="text-center p-3 text-danger">Tidak ada surat jawaban</div>';
        });
    }

    $(document).ready(function(e) {
        $('.button-komentar').on('click', function() {
            $('#komentar').html('<i>' + $(this).data('komentar') + '</i>');
        });

        $('.button-preview').on('click', function() {
            var approveStatus = $(this).data('approve');
            var rowStatus = $(this).data('status');
            var isVerifikator = <?= json_encode($isVerifikator); ?>;
            
            $('textarea[name=komentar]').text($(this).data('komentar'));
            if (rowStatus == 2 && isVerifikator) {
                $('textarea[name=komentar]').attr('disabled', 'disabled');
                $('.comment-btn, .verifikator-section').hide();
                $('#approve, #approve-no-nomor').hide().addClass('disabled');
            } else if (approveStatus == 'disabled') {
                $('textarea[name=komentar]').attr('disabled', 'disabled');
                $('.comment-btn, .verifikator-section').hide();
                $('#approve, #approve-no-nomor, #decline').hide().addClass('disabled');
            } else {
                $('textarea[name=komentar]').removeAttr('disabled');
                $('.comment-btn, .verifikator-section').show();
                $('#approve, #approve-no-nomor, #decline').show().removeClass('disabled');
            }
        });

        let id = '<?= empty(session()->getFlashData('preview')) ? $preview_id : session()->getFlashData('preview'); ?>';
        if (id.length > 0) {
            viewpdf(id, false);
            viewpdf(id, false, true);
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');

        var calendar = new FullCalendar.Calendar(calendarEl, {
            timeZone: 'UTC',
            initialView: 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: `<?= site_url('api/suratpeminjaman') ?>`,
            eventDidMount: function(info) {
                var p = info.event.extendedProps || {};
                info.el.title = (p.status_label || '') +
                    '\nNama Kegiatan: ' + (p.nama_kegiatan || info.event.title) +
                    '\nWaktu Kegiatan: ' + (p.waktu_kegiatan || '-') +
                    '\nPemilik Kegiatan: ' + (p.pemilik_kegiatan || '-');
            }
        });

        calendar.render();
    });

    function redirectToNewPage(url) {
        window.location.href = url;
    }
</script>
<?= $this->endSection() ?>

