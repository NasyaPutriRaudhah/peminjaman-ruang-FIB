<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<?php
$q        = service('request')->getGet('q');
$gedungId = service('request')->getGet('gedung_id');
$offset   = ($pager->getCurrentPage() - 1) * $pager->getPerPage();
?>

<div class="card">
    <div class="card-header">
        <h4>Ruang</h4>
    </div>
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between mb-3">
            <a class="btn btn-success btn-sm mb-2"
               href="<?= site_url('ruang/create') . (!empty($gedungId) ? '?gedung_id=' . (int) $gedungId : '') ?>">
                <i class="fa-solid fa-plus"></i> Tambah ruang
            </a>
            <form method="get" action="<?= site_url('ruang'); ?>" class="form-inline mb-2">
                <select name="gedung_id" class="form-control form-control-sm mr-2">
                    <option value="">Semua gedung</option>
                    <?php foreach ($gedungs as $gid => $gnama) : ?>
                        <option value="<?= $gid ?>" <?= (string) $gedungId === (string) $gid ? 'selected' : '' ?>><?= esc($gnama) ?></option>
                    <?php endforeach ?>
                </select>
                <input type="text" class="form-control form-control-sm mr-2" name="q"
                       placeholder="Cari nama ruang" value="<?= esc($q ?? '') ?>">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-sm mb-4">
                <thead>
                    <tr>
                        <th scope="col" style="width:50px">#</th>
                        <th scope="col">Nama ruang</th>
                        <th scope="col">Gedung</th>
                        <th scope="col">Lokasi</th>
                        <th scope="col">Kapasitas</th>
                        <th scope="col">Dapat dipinjam</th>
                        <th scope="col">Harga sewa / hari</th>
                        <th scope="col" style="width:150px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?= (!empty($q) || !empty($gedungId)) ? 'Tidak ada ruang yang cocok dengan filter.' : 'Belum ada ruang. Tambahkan gedung terlebih dahulu, lalu klik "Tambah ruang".' ?>
                            </td>
                        </tr>
                    <?php endif ?>
                    <?php foreach ($rows as $i => $row) : ?>
                        <tr>
                            <th scope="row"><?= $offset + $i + 1 ?></th>
                            <td>
                                <?= esc($row->nama_ruang) ?>
                                <?php if (!empty($row->kode_ruang)) : ?>
                                    <br><small class="text-muted"><?= esc($row->kode_ruang) ?></small>
                                <?php endif ?>
                            </td>
                            <?php $rawGedungId = $row->toRawArray()['gedung_id'] ?? null; // $row->gedung_id adalah accessor yang mengembalikan objek gedung ?>
                            <td><?= esc($gedungs[$rawGedungId] ?? '-') ?></td>
                            <td><?= esc($row->lokasi) ?></td>
                            <td><?= $row->kapasitas !== null && $row->kapasitas !== '' ? (int) $row->kapasitas . ' orang' : '-' ?></td>
                            <td><?= (bool) $row->dapat_disewa ? 'Ya' : 'Tidak' ?></td>
                            <td><?= (float) $row->harga_sewa_bawaan > 0 ? 'Rp ' . number_format((float) $row->harga_sewa_bawaan, 0, ',', '.') : 'Gratis' ?></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-info" title="Detail"
                                       href="<?= site_url('ruang/show/' . $row->id); ?>"><i class="fa-solid fa-eye"></i></a>
                                    <a class="btn btn-warning" title="Edit"
                                       href="<?= site_url('ruang/edit/' . $row->id) . '?page=' . $pager->getCurrentPage(); ?>"><i class="fa-solid fa-pencil"></i></a>
                                    <a class="btn btn-danger" title="Hapus"
                                       href="<?= site_url('ruang/delete/' . $row->id); ?>"
                                       onclick="return confirm('Hapus ruang ini?')"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= str_replace('<a ', '<a class="page-link" ', str_replace('<li class="', '<li class="page-item ', $pager->links())); ?>
    </div>
</div>

<?= $this->endSection() ?>
