<?php

namespace App\Models;

use CodeIgniter\Model;

class SuratPeminjamanModel extends Model
{
    protected $DBGroup = 'default';
    protected $table = 'surat_peminjaman';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = false;
    protected $returnType = \App\Entities\SuratPeminjamanEntity::class;
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'id',
        'no_surat',
        'nama_surat',
        'isi_surat',
        'tipe',
        'no_kontak',
        'surat_pengajuan',
        'perlu_surat_jawaban',
        'biaya_total',
        'verifikasi_verifikator',
        'verifikasi_departemen',
        'komentar',
        'status',
        'user_id',
        'tembusan_ids',
        'ketua_kegiatan',
        'tanggal_surat',
        'no_surat_jawaban',
        'perihal',
        'fasilitas_tambahan',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];
}

