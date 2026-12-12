<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailNomorSuratModel extends Model
{
    protected $table = "detail_no_surat";
    protected $primaryKey = "id";
    protected $returnType = "object";
    protected $useTimestamps = true;
    protected $allowedFields = ['id', 'no_surat', 'perihal', 'penandatangan', 'pengolah', 'kode_perihal', 'klasifikasi_surat', 'tanggal_surat', 'tujuan_surat', 'sifat_surat', 'user_id'];

    public function saveDetailNomorSuratPeminjaman(string $nomorSurat, $userId, string $perihal): void
    {
        $parts = explode('/', $nomorSurat);
        $penandatangan = $parts[3] ?? 'DEK';
        $pengolah = $parts[4] ?? 'TU';
        $klasifikasiFull = $parts[5] ?? 'PL.01.00';
        $klasParts = explode('.', $klasifikasiFull);
        $kodePerihal = $klasParts[0] ?? 'PL';
        array_shift($klasParts);
        $klasifikasiSurat = implode('.', $klasParts);

        $this->insert([
            'id'                => date('ymdHis') . substr((string) mt_rand(100, 999), 0, 3),
            'no_surat'          => $nomorSurat,
            'perihal'           => $perihal,
            'penandatangan'     => $penandatangan,
            'pengolah'          => $pengolah,
            'kode_perihal'      => $kodePerihal,
            'klasifikasi_surat' => $klasifikasiSurat,
            'tanggal_surat'     => date('Y-m-d'),
            'tujuan_surat'      => 'Peminjaman Ruang',
            'sifat_surat'       => '1',
            'user_id'           => (int) $userId,
        ]);
    }
}
