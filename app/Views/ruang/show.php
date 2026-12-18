<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<div class="card">
  <div class="card-header">
    <h4><?= esc($row->nama_ruang) ?></h4>
  </div>
  <div class="card-body">
    <?php $fotos = is_array($row->foto) ? $row->foto : []; ?>
    <?php if (!empty($fotos)) : ?>
      <div class="mb-3">
        <?php foreach ($fotos as $f) : ?>
          <img src="<?= base_url('upload/foto_ruang/' . $f) ?>" alt="Foto <?= esc($row->nama_ruang) ?>" class="img-thumbnail mr-1 mb-1" style="height:140px">
        <?php endforeach ?>
      </div>
    <?php endif ?>

    <table class="table table-sm">
      <tbody>
        <?php $gedung = $row->gedung_id; // accessor: objek gedung atau null ?>
        <tr><th style="width:200px">Gedung</th><td><?= esc($gedung->nama_gedung ?? '-') ?></td></tr>
        <tr><th>Kode ruang</th><td><?= esc($row->kode_ruang ?: '-') ?></td></tr>
        <tr><th>Kode internal</th><td><?= esc($row->kode_internal ?: '-') ?></td></tr>
        <tr><th>Tipe ruang</th><td><?= esc($row->tipe_ruang ?: '-') ?></td></tr>
        <tr><th>Lokasi</th><td><?= esc($row->lokasi ?: '-') ?></td></tr>
        <tr><th>Kapasitas</th><td><?= $row->kapasitas ? (int) $row->kapasitas . ' orang' : '-' ?></td></tr>
        <tr><th>Fasilitas</th><td><?= nl2br(esc($row->fasilitas ?: '-')) ?></td></tr>
        <tr><th>Ruang khusus (berbayar)</th><td><?= (bool) ($row->ruang_khusus ?? 0) ? 'Ya' : 'Tidak' ?></td></tr>
        <?php if ((bool) ($row->ruang_khusus ?? 0)) : ?>
        <tr><th>Harga Eksternal UGM</th><td>Rp <?= number_format((float) $row->harga_sewa_eksternal, 0, ',', '.') ?></td></tr>
        <?php endif ?>
        <tr><th>Dapat dipinjam</th><td><?= (bool) $row->dapat_disewa ? 'Ya' : 'Tidak' ?></td></tr>
        <tr><th><?= (bool) ($row->ruang_khusus ?? 0) ? 'Harga Internal UGM' : 'Harga sewa / hari' ?></th><td><?= (float) $row->harga_sewa_bawaan > 0 ? 'Rp ' . number_format((float) $row->harga_sewa_bawaan, 0, ',', '.') : 'Gratis' ?></td></tr>
        <tr><th>Catatan</th><td><?= nl2br(esc($row->catatan ?: '-')) ?></td></tr>
      </tbody>
    </table>

    <a href="<?= site_url('ruang') ?>" class="btn btn-secondary">Kembali</a>
    <a href="<?= site_url('ruang/edit/' . $row->id) ?>" class="btn btn-warning">Edit</a>
  </div>
</div>
<?= $this->endSection() ?>
