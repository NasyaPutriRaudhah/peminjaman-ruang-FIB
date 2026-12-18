<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<?php
// $row bisa berupa RuangModel kosong (tambah) atau RuangEntity (edit).
$val = static fn(string $field, $default = '') => $row->$field ?? $default;

$fotoLama = $val('foto', []);
if (!is_array($fotoLama)) {
    $fotoLama = json_decode((string) $fotoLama, true) ?: [];
}

// Saat tambah ruang dari halaman gedung, gedung langsung terpilih.
// Catatan: $row->gedung_id pada RuangEntity mengembalikan objek gedung, jadi ambil nilai mentahnya.
$gedungTerpilih = $row instanceof \CodeIgniter\Entity\Entity
    ? ($row->toRawArray()['gedung_id'] ?? '')
    : ($request['gedung_id'] ?? '');
$page           = $request['page'] ?? '';
$formAction     = site_url('ruang/' . $action) . ($action == 'update' ? '/' . $row->id . '?page=' . urlencode((string) $page) : '');
?>

<div class="card">
  <div class="card-header">
    <h4><?= $action == 'update' ? 'Edit' : 'Tambah'; ?> ruang</h4>
  </div>
  <div class="card-body">

    <form action="<?= $formAction ?>" method="post" enctype="multipart/form-data">
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="gedung_id">Gedung <span style="color: red;">*</span></label>
            <select id="gedung_id" name="gedung_id" class="form-control" required>
              <option value="">Pilih gedung</option>
              <?php foreach ($gedungs as $g) : ?>
                <option value="<?= $g->id ?>" <?= (string) $gedungTerpilih === (string) $g->id ? 'selected' : '' ?>><?= esc($g->nama_gedung) ?></option>
              <?php endforeach ?>
            </select>
            <?php if (empty($gedungs)) : ?>
              <small class="text-danger">Belum ada gedung. <a href="<?= site_url('gedung/create') ?>">Tambah gedung dulu</a>.</small>
            <?php endif ?>
          </div>
          <div class="form-group">
            <label for="nama_ruang">Nama ruang <span style="color: red;">*</span></label>
            <input type="text" id="nama_ruang" class="form-control" name="nama_ruang" required
                   value="<?= esc($val('nama_ruang')) ?>">
          </div>
          <div class="form-group">
            <label for="departemen_id">Departemen pengelola</label>
            <select id="departemen_id" name="departemen_id" class="form-control">
              <option value="">Fakultas (tidak spesifik departemen)</option>
              <?php foreach ($departemens as $d) : ?>
                <option value="<?= $d->id ?>" <?= (string) $val('departemen_id') === (string) $d->id ? 'selected' : '' ?>><?= esc($d->nama_departemen) ?></option>
              <?php endforeach ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="kode_ruang">Kode ruang</label>
              <input type="text" id="kode_ruang" class="form-control" name="kode_ruang" value="<?= esc($val('kode_ruang')) ?>">
            </div>
            <div class="form-group col-md-6">
              <label for="kode_internal">Kode internal</label>
              <input type="text" id="kode_internal" class="form-control" name="kode_internal" value="<?= esc($val('kode_internal')) ?>">
            </div>
          </div>
          <div class="form-group">
            <label for="tipe_ruang">Tipe ruang</label>
            <input type="text" id="tipe_ruang" class="form-control" name="tipe_ruang"
                   placeholder="Contoh: Ruang kelas, Aula, Laboratorium" value="<?= esc($val('tipe_ruang')) ?>">
          </div>
        </div>

        <div class="col-md-6">
          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="kapasitas">Kapasitas (orang)</label>
              <input type="number" min="0" id="kapasitas" class="form-control" name="kapasitas" value="<?= esc($val('kapasitas')) ?>">
            </div>
            <div class="form-group col-md-6">
              <label for="lokasi">Lokasi / lantai</label>
              <input type="text" id="lokasi" class="form-control" name="lokasi" placeholder="Contoh: Lantai 2" value="<?= esc($val('lokasi')) ?>">
            </div>
          </div>
          <div class="form-group">
            <label for="harga_sewa_bawaan">Harga sewa (Rp)</label>
            <input type="number" min="0" step="1000" id="harga_sewa_bawaan" class="form-control" name="harga_sewa_bawaan"
                   value="<?= esc($val('harga_sewa_bawaan', 0)) ?>">
            <small class="text-muted">Isi 0 jika gratis. Untuk ruang khusus, isi dengan harga Internal UGM. Angka ini hanya ditampilkan ke pemohon; total biaya tetap diisi verifikator di surat.</small>
          </div>
          <div class="form-group form-check">
            <input type="hidden" name="dapat_disewa" value="0">
            <input type="checkbox" id="dapat_disewa" class="form-check-input" name="dapat_disewa" value="1"
                   <?= $action == 'store' || (bool) $val('dapat_disewa', 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="dapat_disewa">Dapat dipinjam</label>
          </div>
          <div class="form-group form-check">
            <input type="hidden" name="ruang_khusus" value="0">
            <input type="checkbox" id="ruang_khusus" class="form-check-input" name="ruang_khusus" value="1"
                   <?= (bool) $val('ruang_khusus', 0) ? 'checked' : '' ?>>
            <label class="form-check-label" for="ruang_khusus">Ruang khusus (berbayar)</label>
          </div>
          <div class="form-group">
            <label for="harga_sewa_eksternal">Harga sewa Eksternal UGM (Rp)</label>
            <input type="number" min="0" step="1" id="harga_sewa_eksternal" class="form-control" name="harga_sewa_eksternal"
                   value="<?= esc($val('harga_sewa_eksternal', 0)) ?>">
            <small class="text-muted">Dipakai untuk ruang khusus. Harga Internal UGM diisi di kolom harga sewa di atas.</small>
          </div>
          <div class="form-group">
            <label for="fasilitas">Fasilitas ruang</label>
            <textarea id="fasilitas" class="form-control" name="fasilitas" rows="3"
                      placeholder="Contoh: AC, proyektor, sound system"><?= esc($val('fasilitas')) ?></textarea>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="catatan">Catatan</label>
        <textarea id="catatan" class="form-control" name="catatan" rows="2"><?= esc($val('catatan')) ?></textarea>
      </div>

      <div class="form-group">
        <label>Foto ruang</label>
        <?php if (!empty($fotoLama)) : ?>
          <div class="mb-2">
            <?php foreach ($fotoLama as $f) : ?>
              <img src="<?= base_url('upload/foto_ruang/' . $f) ?>" alt="Foto ruang" class="img-thumbnail mr-1 mb-1" style="height:80px">
            <?php endforeach ?>
            <small class="d-block text-muted">Mengunggah foto baru akan mengganti semua foto di atas.</small>
          </div>
        <?php endif ?>
        <input type="file" name="images[]" class="form-control-file" accept="image/*" multiple>
      </div>

      <div class="form-group">
        <a href="<?= site_url('ruang') ?>" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-success">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?= $this->endSection() ?>
