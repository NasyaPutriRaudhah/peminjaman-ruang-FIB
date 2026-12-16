<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>

<div class="card">
  <div class="card-header">
    <h4><?= $action == 'update' ? 'Edit' : 'Tambah'; ?> gedung</h4>
  </div>
  <div class="card-body">

    <form action="<?= site_url('gedung/' . $action) . ($action == 'update' ? '/' . $row->id : '') ?>" method="post">
      <div class="form-group">
        <label for="nama_gedung">Nama gedung <span style="color: red;">*</span></label>
        <input type="text" id="nama_gedung" class="form-control" name="nama_gedung" required
               placeholder="Contoh: Gedung Margono" value="<?= esc($row->nama_gedung ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="lokasi">Lokasi</label>
        <input type="text" id="lokasi" class="form-control" name="lokasi"
               placeholder="Contoh: Kompleks FIB UGM, Bulaksumur" value="<?= esc($row->lokasi ?? '') ?>">
      </div>
      <div class="form-group">
        <a href="<?= site_url('gedung') ?>" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-success">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
