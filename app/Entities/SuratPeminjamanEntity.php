<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class SuratPeminjamanEntity extends Entity
{
    protected $datamap = [
        'user' => 'user_id',
    ];
    protected $dates = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts = [];

    function getUserId()
    {
        return (new \App\Models\UserModel())
            ->select('id, username, nama')
            ->find($this->attributes['user_id']);
    }

    function setUserId($id)
    {
        return (new \App\Models\UserModel())->update($this->attributes['user_id'], ['id' => $id]);
    }

    function namaVerifikasiVerifikator()
    {
        $result = (new \App\Models\PegawaiModel())
            ->select('id, nama_publikasi')
            ->where( 'id', $this->attributes['verifikasi_verifikator'])->first();
        return $result ? $result->nama_publikasi : null;
    }

    function namaVerifikasiDepartemen()
    {
        $result = (new \App\Models\PegawaiModel())
            ->select('id, nama_publikasi')
            ->where( 'id', $this->attributes['verifikasi_departemen'])->first();
        return $result ? $result->nama_publikasi : null;
    }

    function getJadwals()
    {
        return (new \App\Models\SuratPeminjamanJadwalModel())
            ->where('surat_peminjaman_id', $this->attributes['id'])
            ->findAll();
    }

    function getNamaTembusan($tembusan_ids = null)
    {
        $raw = $tembusan_ids ?? ($this->attributes['tembusan_ids'] ?? null);
        if (empty($raw)) {
            return [];
        }

        $ids = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($ids) || empty($ids)) {
            return [];
        }

        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return [];
        }

        $db = \Config\Database::connect();
        $rows = $db->table('pegawais p')
            ->select('p.id, p.nama_publikasi, u.nama, vp.golongan')
            ->join('users u', 'u.id = p.user_id', 'left')
            ->join('verifikator_peminjaman vp', 'vp.pegawai_id = p.id', 'left')
            ->whereIn('p.id', $ids)
            ->orderBy('vp.golongan', 'ASC')
            ->get()
            ->getResult();

        $names = [];
        foreach ($rows as $row) {
            $label = $row->nama ?: $row->nama_publikasi;
            if (!empty($row->golongan)) {
                $label .= ' (Tahap ' . (int) $row->golongan . ')';
            }
            $names[] = $label;
        }

        return $names;
    }

    function getVerifikasiHistory()
    {
        $db = \Config\Database::connect();
        return $db->table('surat_peminjaman_verifikasi spv')
            ->select('spv.*, u.nama AS nama_verifikator, u.username AS email_verifikator, tu.nama AS nama_target')
            ->join('users u', 'u.id = spv.user_id', 'left')
            ->join('pegawais tp', 'tp.id = spv.target_pegawai_id', 'left')
            ->join('users tu', 'tu.id = tp.user_id', 'left')
            ->where('spv.surat_peminjaman_id', $this->attributes['id'])
            ->orderBy('spv.created_at', 'ASC')
            ->orderBy('spv.id', 'ASC')
            ->get()
            ->getResult();
    }
}