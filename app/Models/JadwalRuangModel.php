<?php

namespace App\Models;

use CodeIgniter\Model;

class JadwalRuangModel extends Model
{
    protected $table = 'jadwal_ruang';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nama', 'kapasitas'];
    protected $useTimestamps = true;
    protected $returnType       = 'object';

    // Optional: Define validation rules
    protected $validationRules = [
        'nama' => 'required|string|max_length[100]',
        'kapasitas' => 'required|integer|less_than[10000]', // Assuming capacity won't exceed 9999
    ];

    // Optional: Custom error messages for validation
    protected $validationMessages = [
        'nama' => [
            'required' => 'Nama is required',
            'max_length' => 'Nama must not exceed 100 characters',
        ],
        'kapasitas' => [
            'required' => 'Kapasitas is required',
            'integer' => 'Kapasitas must be an integer',
            'less_than' => 'Kapasitas must be less than 10000',
        ],
    ];
}
