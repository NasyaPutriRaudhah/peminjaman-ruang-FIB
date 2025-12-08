<?php

namespace App\Models;

use CodeIgniter\Model;

class BimbinganTAModel extends Model
{
    protected $table = "pendadaran";
    protected $primaryKey = "idPendadaran";
    protected $returnType = "object";
    protected $useTimestamps = true;
    protected $allowedFields = [
        'idPendadaran', 'mhsNiu', 'semId', 'judul', 'ketua', 'penguji1', 'dps', 'dps2','dps3','hariPendadaran', 'tglPendadaran',
        'waktuAwal', 'waktuAkhir', 'ruang', 'nmrSurat', 'nmrSurat2',
        'tglSurat', 'created_at', 'createdUser', 'updated_at', 'LastUpdateUser', 'pejabatNip', 'pejabatJabatan','penguji2','penguji3'
    ];
}
