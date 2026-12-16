<?php
// Potongan HTML (tanpa layout) yang dimuat lewat AJAX dari form peminjaman.
// Variabel: $row (ruang), $jadwals (jadwal terpakai), $check_in_date, $check_out_date.
?>
<div class="mb-3">
  <h5 class="mb-1"><?= esc($row->nama_ruang) ?></h5>
  <small class="text-muted">
    Kapasitas: <?= $row->kapasitas ? (int) $row->kapasitas . ' orang' : '-' ?>
    <?php if (!empty($row->fasilitas)) : ?>
      &middot; Fasilitas: <?= esc($row->fasilitas) ?>
    <?php endif ?>
  </small>
</div>

<h6>
  Jadwal terpakai
  <?php if (!empty($check_in_date) && !empty($check_out_date)) : ?>
    <small class="text-muted">(<?= esc(date('d/m/Y', strtotime($check_in_date))) ?> - <?= esc(date('d/m/Y', strtotime($check_out_date))) ?>)</small>
  <?php endif ?>
</h6>

<?php if (empty($jadwals)) : ?>
  <p class="text-muted mb-0">Tidak ada peminjaman pada rentang tanggal ini. Ruang tersedia.</p>
<?php else : ?>
  <div class="table-responsive">
    <table class="table table-sm table-bordered">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Jam</th>
          <th>Kegiatan</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($jadwals as $j) : ?>
          <tr>
            <td>
              <?= esc(date('d/m/Y', strtotime($j->tanggal_mulai_pinjam))) ?>
              <?php if ($j->tanggal_selesai_pinjam !== $j->tanggal_mulai_pinjam) : ?>
                - <?= esc(date('d/m/Y', strtotime($j->tanggal_selesai_pinjam))) ?>
              <?php endif ?>
            </td>
            <td><?= esc(substr($j->jam_mulai_pinjam, 0, 5)) ?> - <?= esc(substr($j->jam_selesai_pinjam, 0, 5)) ?></td>
            <td><?= esc($j->nama_surat) ?></td>
            <td>
              <?php if ((int) $j->status === 2) : ?>
                <span class="badge badge-success">Disetujui</span>
              <?php else : ?>
                <span class="badge badge-warning">Menunggu</span>
              <?php endif ?>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
