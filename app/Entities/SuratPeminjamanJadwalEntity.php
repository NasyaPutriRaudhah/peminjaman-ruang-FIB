<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class SuratPeminjamanJadwalEntity extends Entity
{
    protected $datamap = [
        'ruang' => 'ruang_id',
    ];
    protected $dates = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts = [];

    function getRuangId()
    {
        return (new \App\Models\RuangModel())
            ->find($this->attributes['ruang_id']);
    }

    function setRuangId($id)
    {
        return (new \App\Models\RuangModel())->update($this->attributes['ruang_id'], ['id' => $id]);
    }
}