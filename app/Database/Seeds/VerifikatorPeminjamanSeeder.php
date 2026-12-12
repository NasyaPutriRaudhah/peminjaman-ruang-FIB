<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class VerifikatorPeminjamanSeeder extends Seeder
{
    public function run()
    {
        $accounts = [
            [
                'username'      => 'admin@gmail.com',
                'golongan'      => 1,
                'departemen_id' => 5,
            ],
            [
                'username'      => 'ksku.fib@ugm.ac.id',
                'golongan'      => 2,
                'departemen_id' => 5,
            ],
            [
                'username'      => 'kka.fib@ugm.ac.id',
                'golongan'      => 3,
                'departemen_id' => 5,
            ],
            [
                'username'      => 'wd1.fib@ugm.ac.id',
                'golongan'      => 4,
                'departemen_id' => 5,
            ],
            [
                'username'      => 'dekan.fib@ugm.ac.id',
                'golongan'      => 5,
                'departemen_id' => 5,
            ],
        ];

        $now = date('Y-m-d H:i:s');

        foreach ($accounts as $acc) {
            $user = $this->db->table('users')
                ->where('username', $acc['username'])
                ->get()
                ->getRow();

            if (!$user) {
                continue;
            }

            $pegawai = $this->db->table('pegawais')
                ->where('user_id', $user->id)
                ->get()
                ->getRow();

            if (!$pegawai) {
                continue;
            }

            $existing = $this->db->table('verifikator_peminjaman')
                ->where('user_id', $user->id)
                ->get()
                ->getRow();

            $payload = [
                'user_id'       => (int) $user->id,
                'pegawai_id'    => (int) $pegawai->id,
                'departemen_id' => (int) ($pegawai->departemen_id ?: $acc['departemen_id']),
                'golongan'      => (int) $acc['golongan'],
                'updated_at'    => $now,
            ];

            if ($existing) {
                $this->db->table('verifikator_peminjaman')
                    ->where('id', $existing->id)
                    ->update($payload);
            } else {
                $payload['created_at'] = $now;
                $this->db->table('verifikator_peminjaman')->insert($payload);
            }
        }
    }
}
