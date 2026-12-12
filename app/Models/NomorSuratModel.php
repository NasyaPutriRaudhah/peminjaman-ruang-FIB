<?php

namespace App\Models;

use CodeIgniter\Model;

class NomorSuratModel extends Model
{
    protected $table = "no_surat";
    protected $primaryKey = "id";
    protected $returnType = "object";
    protected $useTimestamps = true;
    protected $allowedFields = ['kode_klasifikasi', 'ket_klasifikasi', 'nomor'];

    public function generateNomorSuratPeminjaman($pegawaiId = null, $namaDepartemen = null): string
    {
        $db = \Config\Database::connect();
        $row = $this->where('kode_klasifikasi', 'PL.01.00')->first();
        if (!$row) {
            $row = $this->orderBy('id', 'ASC')->first();
        }

        $nomor = $row ? (int) $row->nomor : 1;
        $kodeKlasifikasi = $row ? $row->kode_klasifikasi : 'PL.01.00';

        if ($row) {
            $db->table('no_surat')->set('nomor', $nomor + 1)->update();
        }

        $tahun = date('Y');
        $pengolah = !empty($namaDepartemen) ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($namaDepartemen, 0, 10))) : 'TU';
        if ($pengolah === '') {
            $pengolah = 'TU';
        }

        return "{$nomor}/UN1/FIB/DEK/{$pengolah}/{$kodeKlasifikasi}/{$tahun}";
    }
}
