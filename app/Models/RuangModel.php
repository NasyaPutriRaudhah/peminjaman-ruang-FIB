<?php

namespace App\Models;

use CodeIgniter\Model;

class RuangModel extends Model
{
    protected $DBGroup = 'default';
    protected $table = 'ruang';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = \App\Entities\RuangEntity::class;
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = ['gedung_id', 'departemen_id', 'nama_ruang', 'kode_ruang', 'kode_internal', 'tipe_ruang', 'kapasitas', 'fasilitas', 'dapat_disewa', 'harga_sewa_bawaan', 'ruang_khusus', 'harga_sewa_eksternal', 'lokasi', 'catatan', 'foto'];

    // Dates
    protected $useTimestamps = false;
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
