<?php

namespace App\Models;

use CodeIgniter\Model;

class MahasiswaModel extends Model
{
    protected $table = "mahasiswa";
    protected $primaryKey = "id";
    protected $returnType = "object";
    protected $useTimestamps = true;
    protected $allowedFields = ['nama', 'user_id', 'nim', 'program_studi_id', 'prodi', 'tanggal_daftar', 'aktif', 'no_wa'];
}