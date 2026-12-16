<?= $this->extend('layout/app') ?>

<?= $this->section('content') ?>
<?php
$q      = service('request')->getGet('q');
$offset = ($pager->getCurrentPage() - 1) * $pager->getPerPage();
?>

<div class="card">
    <div class="card-header">
        <h4>Gedung</h4>
    </div>
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between mb-3">
            <a class="btn btn-success btn-sm mb-2" href="<?= site_url('gedung/create'); ?>">
                <i class="fa-solid fa-plus"></i> Tambah gedung
            </a>
            <form method="get" action="<?= site_url('gedung'); ?>" class="form-inline mb-2">
                <input type="text" class="form-control form-control-sm mr-2" name="q"
                       placeholder="Cari nama gedung" value="<?= esc($q ?? '') ?>">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-sm mb-4">
                <thead>
                    <tr>
                        <th scope="col" style="width:50px">#</th>
                        <th scope="col">Nama gedung</th>
                        <th scope="col">Lokasi</th>
                        <th scope="col" style="width:150px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)) : ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <?= !empty($q) ? 'Tidak ada gedung yang cocok dengan pencarian.' : 'Belum ada gedung. Klik "Tambah gedung" untuk membuat yang pertama.' ?>
                            </td>
                        </tr>
                    <?php endif ?>
                    <?php foreach ($rows as $i => $row) : ?>
                        <tr>
                            <th scope="row"><?= $offset + $i + 1 ?></th>
                            <td><?= esc($row->nama_gedung) ?></td>
                            <td><?= esc($row->lokasi) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a class="btn btn-info" title="Lihat ruang di gedung ini"
                                       href="<?= site_url('ruang') . '?gedung_id=' . $row->id ?>"><i class="fa-solid fa-door-open"></i></a>
                                    <a class="btn btn-warning" title="Edit"
                                       href="<?= site_url('gedung/edit/' . $row->id); ?>"><i class="fa-solid fa-pencil"></i></a>
                                    <a class="btn btn-danger" title="Hapus"
                                       href="<?= site_url('gedung/delete/' . $row->id); ?>"
                                       onclick="return confirm('Hapus gedung ini? Gedung yang masih memiliki ruang tidak bisa dihapus.')"><i class="fa-solid fa-trash"></i></a>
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
