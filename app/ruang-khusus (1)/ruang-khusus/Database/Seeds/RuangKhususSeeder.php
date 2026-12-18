<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Menandai 4 ruang berbayar sesuai surat Nomor 917/UN1/FIB.1.2/TU/TR.01.00/2026.
 * Ruang dicocokkan lewat kode_ruang, jadi jalankan DaftarRuangFib lebih dulu.
 * Keempat ruang dipindahkan ke gedung "Ruang Khusus" (dibuat jika belum ada).
 * Catatan: menjalankan DaftarRuangFib lagi akan mengembalikan gedung ruang-ruang ini,
 * jadi jalankan seeder ini lagi sesudahnya.
 *
 *   php spark db:seed RuangKhususSeeder
 */
class RuangKhususSeeder extends Seeder
{
    public function run()
    {
        $fasilitas = 'Koneksi internet, sound system, LCD proyektor';

        $ruang = [
            ['4.1.4.3.L3.004',  'Auditorium Poerbatjaraka', 12500000, 15416667],
            ['4.1.4.19.L7.005', 'Auditorium Soegondo',      12500000, 15416667],
            ['4.1.4.19.L7.018', 'Soegondo 709',              2000000,  2220000],
            ['4.1.4.19.L7.012', 'Soegondo 721',               500000,   616667],
        ];

        $gedung = $this->db->table('gedung')->where('nama_gedung', 'Ruang Khusus')->get()->getRow();
        if ($gedung) {
            $gedungId = (int) $gedung->id;
        } else {
            $this->db->table('gedung')->insert([
                'nama_gedung' => 'Ruang Khusus',
                'lokasi'      => 'Fakultas Ilmu Budaya UGM',
            ]);
            $gedungId = (int) $this->db->insertID();
        }

        foreach ($ruang as [$kode, $nama, $internal, $eksternal]) {
            $row = $this->db->table('ruang')->where('kode_ruang', $kode)->get()->getRow();
            if (!$row) {
                echo "TIDAK DITEMUKAN: $nama ($kode)\n";
                continue;
            }

            $data = [
                'gedung_id'            => $gedungId,
                'ruang_khusus'         => 1,
                'harga_sewa_bawaan'    => $internal,
                'harga_sewa_eksternal' => $eksternal,
            ];
            if (trim((string) $row->fasilitas) === '') {
                $data['fasilitas'] = $fasilitas;
            }

            $this->db->table('ruang')->where('id', $row->id)->update($data);
            echo "OK: $nama\n";
        }
    }
}
