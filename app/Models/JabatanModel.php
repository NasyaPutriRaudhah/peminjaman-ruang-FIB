<?php

namespace App\Models;

use CodeIgniter\Model;

class JabatanModel extends Model
{
    protected $table            = 'jabatan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'pegawai_jabatan_id',
        'pegawai_user_id',
        'departemen_id',
        'nama_jabatan'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [
        'pegawai_jabatan_id' => 'required|integer',
        'pegawai_user_id'    => 'required|integer',
        'departemen_id'      => 'required|integer',
        'nama_jabatan'       => 'required|min_length[3]|max_length[255]',
    ];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function getNamaPublikasi($jabatanId = null)
    {
        $db = \Config\Database::connect();
        
        $builder = $db->table('jabatan')
                    ->select('pegawais.nama_publikasi')
                    ->join('pegawais', 'pegawais.user_id = jabatan.pegawai_user_id', 'left');
        
        if ($jabatanId !== null) {
            $builder->where('jabatan.id', $jabatanId);
            return $builder->get()->getRow('nama_publikasi');
        } else {
            // If we're in the context of a specific model instance
            if (isset($this->attributes['id'])) {
                $builder->where('jabatan.id', $this->attributes['id']);
                return $builder->get()->getRow('nama_publikasi');
            }
        }
        
        return null;
    }

    public function getNIP($jabatanId = null)
    {
        $db = \Config\Database::connect();
        
        $builder = $db->table('jabatan')
                    ->select('pegawais.nip')
                    ->join('pegawais', 'pegawais.user_id = jabatan.pegawai_user_id', 'left');
        
        if ($jabatanId !== null) {
            $builder->where('jabatan.id', $jabatanId);
            return $builder->get()->getRow('nip');
        } else {
            // If we're in the context of a specific model instance
            if (isset($this->attributes['id'])) {
                $builder->where('jabatan.id', $this->attributes['id']);
                return $builder->get()->getRow('nip');
            }
        }
        
        return null;
    }
    
}