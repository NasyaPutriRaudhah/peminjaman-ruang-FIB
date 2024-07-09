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
}