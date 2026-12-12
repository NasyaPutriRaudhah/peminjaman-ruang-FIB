<?php

namespace App\Models;

use CodeIgniter\Model;

class SuratPeminjamanVerifikasiModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'surat_peminjaman_verifikasi';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'surat_peminjaman_id',
        'user_id',
        'pegawai_id',
        'golongan',
        'aksi',
        'target_pegawai_id',
        'catatan',
        'created_at',
    ];
    protected $useTimestamps    = false;
}
