<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>

<div class="container-fluid pt-2">
    <!-- Header Verifikator -->
    <div class="card card-outline card-primary mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">
                    <i class="fas fa-user-shield text-primary mr-2"></i>
                    Dashboard <?= esc($levelLabel) ?>
                </h4>
                <p class="mb-0 text-muted">
                    <strong><?= esc($currentVerifikator->nama) ?></strong>
                    &bull; <code><?= esc($currentVerifikator->username) ?></code>
                    &bull; <span class="badge badge-info">Tahap <?= (int) $currentVerifikator->golongan ?> dari 5</span>
                </p>
            </div>
            <div class="mt-2 mt-md-0">
                <a href="<?= site_url('suratpeminjaman?tab=tabel'); ?>" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-table mr-1"></i> Tabel &amp; Kalender Peminjaman
                </a>
                <a href="<?= site_url('suratpeminjaman/create'); ?>" class="btn btn-success btn-sm ml-1">
                    <i class="fas fa-plus mr-1"></i> Tambah Peminjaman
                </a>
            </div>
        </div>
    </div>

    <!-- Alur Verifikasi Berjenjang (5 Tahap) -->
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="card-title mb-0"><i class="fas fa-sitemap mr-1"></i> Alur Verifikasi Berjenjang Peminjaman Ruang</h5>
        </div>
        <div class="card-body">
            <div class="row text-center">
                <?php foreach ($pipeline as $idx => $stage): ?>
                    <div class="col-md col-12 mb-2 mb-md-0">
                        <div class="p-2 rounded border <?= $stage->is_current ? 'border-primary bg-light shadow-sm' : 'border-secondary' ?>" style="height:100%;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge <?= $stage->is_current ? 'badge-primary' : 'badge-secondary' ?>">
                                    Tahap <?= (int) $stage->golongan ?>
                                </span>
                                <span class="badge <?= $stage->pending_count > 0 ? 'badge-warning' : 'badge-light' ?>">
                                    <?= (int) $stage->pending_count ?> antrian
                                </span>
                            </div>
                            <div class="font-weight-bold" style="font-size: 90%;"><?= esc($stage->nama) ?></div>
                            <div class="text-muted" style="font-size: 78%;"><?= esc($stage->username) ?></div>
                            <?php if ($stage->is_current): ?>
                                <div class="mt-1"><span class="badge badge-success">Posisi Anda</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Statistik Personal Verifikator -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3><?= (int) $stats['perlu_verifikasi'] ?></h3>
                    <p>Perlu Verifikasi Saya</p>
                </div>
                <div class="icon"><i class="fas fa-inbox"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3><?= (int) $stats['diteruskan'] ?></h3>
                    <p>Diteruskan ke Lanjutan</p>
                </div>
                <div class="icon"><i class="fas fa-share-square"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3><?= (int) $stats['disetujui'] ?></h3>
                    <p>Disetujui</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3><?= (int) $stats['ditolak'] ?></h3>
                    <p>Ditolak</p>
                </div>
                <div class="icon"><i class="fas fa-times-circle"></i></div>
            </div>
        </div>
    </div>

    <!-- Antrian Surat Menunggu Verifikasi -->
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-tasks mr-1"></i> Antrian Surat Menunggu Verifikasi Anda
            </h5>
            <span class="badge badge-warning"><?= count($antrian) ?> surat</span>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-sm mb-0" style="font-size: 90%;">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>No Pengajuan &amp; Kegiatan</th>
                        <th>Pemohon</th>
                        <th>Ruang &amp; Jadwal</th>
                        <th>Status</th>
                        <th style="width: 220px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($antrian)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-check-double mr-1"></i> Tidak ada surat yang menunggu verifikasi pada tahap Anda saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($antrian as $i => $row): ?>
                            <?php
                            $jadwals = $row->getJadwals();
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= esc($row->nama_surat) ?></strong><br>
                                    <small class="text-muted"><?= esc($row->no_surat ?: '-') ?></small>
                                    <?php if (!empty($row->komentar)): ?>
                                        <br><small class="text-info"><i class="fas fa-comment-dots"></i> <?= esc($row->komentar) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= esc($row->nama_pemohon ?? ($row->user->nama ?? '-')) ?><br>
                                    <small class="text-muted"><?= esc($row->ketua_kegiatan ?: '') ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($jadwals)): ?>
                                        <?php foreach ($jadwals as $idxJ => $j): ?>
                                            <?php if ($idxJ >= 2): ?>
                                                <small class="text-muted">+<?= count($jadwals) - 2 ?> jadwal lainnya</small>
                                                <?php break; ?>
                                            <?php endif; ?>
                                            <?php
                                            $ruangObj = $j->getRuangId();
                                            $namaRuang = $ruangObj->nama_ruang ?? '-';
                                            ?>
                                            <div>
                                                <span class="badge badge-light border"><?= esc($namaRuang) ?></span>
                                                <small><?= date('d/m/Y', strtotime($j->tanggal_mulai_pinjam)) ?> (<?= substr($j->jam_mulai_pinjam, 0, 5) ?>-<?= substr($j->jam_selesai_pinjam, 0, 5) ?>)</small>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$row->status === 5): ?>
                                        <span class="badge badge-warning">Menunggu Pembayaran</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary"><?= get_status($row->status) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button"
                                            class="btn btn-success btn-sm btn-verifikasi-modal"
                                            data-id="<?= esc($row->id) ?>"
                                            data-komentar="<?= esc($row->komentar ?? '') ?>"
                                            data-status="<?= (int) $row->status ?>">
                                        <i class="fas fa-eye mr-1"></i> Lihat &amp; Verifikasi
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Grafik Ringkasan & Riwayat Aktivitas -->
    <div class="row">
        <div class="col-md-5 mb-3">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-chart-pie mr-1"></i> Ringkasan Status Peminjaman Ruang</h5>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="verifikatorStatusChart" style="max-height: 260px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-7 mb-3">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-history mr-1"></i> Riwayat Aktivitas Verifikasi Saya</h5>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm table-striped mb-0" style="font-size: 88%;">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Kegiatan</th>
                                <th>Aksi</th>
                                <th>Tujuan / Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayat)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada riwayat verifikasi yang tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayat as $log): ?>
                                    <tr>
                                        <td><small><?= date('d/m/Y H:i', strtotime($log->created_at)) ?></small></td>
                                        <td><?= esc($log->nama_surat ?: $log->surat_peminjaman_id) ?></td>
                                        <td>
                                            <?php if ($log->aksi === 'teruskan'): ?>
                                                <span class="badge badge-info">Diteruskan</span>
                                            <?php elseif (in_array($log->aksi, ['setujui', 'setujui_tanpa_nomor'], true)): ?>
                                                <span class="badge badge-success">Disetujui</span>
                                            <?php elseif ($log->aksi === 'tolak'): ?>
                                                <span class="badge badge-danger">Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?= esc($log->aksi) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($log->nama_target)): ?>
                                                <small class="d-block text-primary"><i class="fas fa-arrow-right"></i> <?= esc($log->nama_target) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($log->catatan)): ?>
                                                <small class="text-muted"><?= esc($log->catatan) ?></small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview & Verifikasi -->
<div class="modal fade" id="modal-pdf" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content" style="min-height: 85vh;">
            <div class="modal-header py-2">
                <h5 class="modal-title">Preview &amp; Verifikasi Surat Peminjaman</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row" style="min-height: 75vh;">
                    <div class="col-md-5" id="pdf-container2" style="max-height: 75vh; overflow-y: auto; border-right: 1px solid #eee;"></div>
                    <div class="col-md-4" id="pdf-container" style="max-height: 75vh; overflow-y: auto; border-right: 1px solid #eee;"></div>
                    <div class="col-md-3" id="preview-panel">
                        <form id="form-komentar" action="" method="POST">
                            <input type="hidden" name="surat_id" id="surat_id" value="">
                            <input type="hidden" name="redirect_to" value="dashboard">
                            <?= csrf_field() ?>
                            <div class="form-group mb-2">
                                <label>Komentar / Catatan</label>
                                <textarea class="form-control" name="komentar" id="komentar" rows="4" style="font-size: 85%;"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <button class="btn btn-sm btn-primary" type="submit">Simpan Komentar</button>
                            </div>

                            <?php if (!empty($nextVerifikator)): ?>
                                <div class="form-group mb-2 border-top pt-2">
                                    <label>Teruskan Verifikasi Lanjutan</label>
                                    <select class="form-control form-control-sm" name="verifikator_ids[]" id="verifikator_ids" multiple style="min-height: 90px;">
                                        <?php foreach ($verifikators as $verifikator): ?>
                                            <?php if ($verifikator->golongan > $currentVerifikator->golongan): ?>
                                                <option value="<?= $verifikator->pegawai_id ?>" <?= ((int)$verifikator->pegawai_id === (int)$nextVerifikator->pegawai_id) ? 'selected' : '' ?>>
                                                    Tahap <?= (int)$verifikator->golongan ?> - <?= esc($verifikator->nama) ?> (<?= esc($verifikator->username) ?>)
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">
                                        Lanjutan berikutnya: <strong><?= esc($nextVerifikator->username) ?></strong>
                                    </small>
                                </div>
                                <div class="form-group mb-3">
                                    <button type="submit" name="action" value="assign" class="btn btn-info btn-sm btn-block" onclick="return confirm('Teruskan surat ini ke verifikator lanjutan yang dipilih?');">
                                        <i class="fas fa-share mr-1"></i> Teruskan ke <?= esc($nextVerifikator->nama) ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info py-2 px-2" style="font-size: 85%;">
                                    <i class="fas fa-flag-checkered mr-1"></i> Anda adalah verifikator tahap akhir (Dekan).
                                </div>
                            <?php endif; ?>

                            <div class="border-top pt-2">
                                <button type="submit" name="status" value="2" id="approve" class="btn btn-success btn-sm btn-block mb-1" onclick="return confirm('Apakah anda yakin ingin menyetujui surat ini?');">
                                    <i class="fas fa-check mr-1"></i> Approve (Dengan Nomor)
                                </button>
                                <button type="submit" id="approve-no-nomor" class="btn btn-outline-success btn-sm btn-block mb-1" formaction="<?= site_url('suratpeminjaman/approveWithoutNomor'); ?>" onclick="return confirm('Setujui tanpa nomor surat jawaban dan tanpa validasi PDF?');">
                                    <i class="fas fa-check-circle mr-1"></i> Approve Tanpa Nomor
                                </button>
                                <button type="submit" name="status" value="-1" id="decline" class="btn btn-danger btn-sm btn-block" onclick="return confirm('Jika anda memilih decline, maka surat akan ditolak dan dikembalikan ke pembuat surat. Lanjutkan?');">
                                    <i class="fas fa-times mr-1"></i> Decline
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('js') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.8.0/chart.min.js"></script>
<script src="<?= base_url('pdf.js'); ?>"></script>
<script>
function renderPdfContainer(id, suratPengajuan) {
    var container = document.getElementById(suratPengajuan ? 'pdf-container2' : 'pdf-container');
    container.innerHTML = '<div class="text-center p-3">Loading PDF...</div>';

    var url = suratPengajuan
        ? ("<?= site_url('suratpeminjaman/suratpengajuan/') ?>" + id)
        : ("<?= site_url('suratpeminjaman/suratjawaban/') ?>" + id);

    var pdfjsLib = window['pdfjs-dist/build/pdf'];
    pdfjsLib.GlobalWorkerOptions.workerSrc = '<?= base_url('pdf.worker.js'); ?>';

    pdfjsLib.getDocument(url).promise.then(function(pdf) {
        container.innerHTML = '';
        for (var pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
            pdf.getPage(pageNumber).then(function(page) {
                var viewport = page.getViewport({ scale: 1.1 });
                var wrapper = document.createElement('div');
                var canvas = document.createElement('canvas');
                var context = canvas.getContext('2d');
                wrapper.style.marginBottom = '12px';
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                canvas.style.margin = '0 auto';
                canvas.style.display = 'block';
                canvas.style.border = '1px solid #ccc';
                wrapper.appendChild(canvas);
                container.appendChild(wrapper);
                page.render({ canvasContext: context, viewport: viewport });
            });
        }
    }).catch(function() {
        container.innerHTML = suratPengajuan
            ? '<div class="text-center p-3 text-muted">Tidak ada surat pengajuan</div>'
            : '<div class="text-center p-3 text-muted">Belum ada surat jawaban</div>';
    });
}

$(document).ready(function() {
    $('.btn-verifikasi-modal').on('click', function() {
        var id = $(this).data('id');
        var komentar = $(this).data('komentar') || '';
        $('#form-komentar').attr('action', "<?= site_url('suratpeminjaman/update/') ?>" + id);
        $('#surat_id').val(id);
        $('#komentar').val(komentar);
        $('#modal-pdf').modal('show');
        renderPdfContainer(id, true);
        renderPdfContainer(id, false);
    });

    var ctx = document.getElementById('verifikatorStatusChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Baru', 'Menunggu Pembayaran', 'Terverifikasi', 'Ditolak'],
                datasets: [{
                    data: [
                        <?= (int) $globalCounts['baru'] ?>,
                        <?= (int) $globalCounts['pembayaran'] ?>,
                        <?= (int) $globalCounts['disetujui'] ?>,
                        <?= (int) $globalCounts['ditolak'] ?>
                    ],
                    backgroundColor: ['#007bff', '#ffc107', '#28a745', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
