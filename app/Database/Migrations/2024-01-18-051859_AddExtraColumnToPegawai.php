<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddExtraColumnToPegawai extends Migration
{
    public function up()
    {
        $db = db_connect();
        if (!$db->fieldExists('program_studi_id', 'pegawais')) {
            $this->forge->addColumn('pegawais', [
                'nama_kepegawaian' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'user_id',
                ],
                'nama_lengkap' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'nama_publikasi',
                ],
                'unit_kerja' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'nama_lengkap',
                ],
                'nidn' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'nip',
                ],
                'nik' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'nidn',
                ],
                'kategori_staff' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'nik',
                ],
                'no_hp' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'kategori_staff',
                ],
                'ttl' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'no_hp',
                ],
                'jenis_kelamin' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'ttl',
                ],
                'agama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'tmt',
                ],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('pegawais', 'nama_kepegawaian');
        $this->forge->dropColumn('pegawais', 'nama_lengkap');
        $this->forge->dropColumn('pegawais', 'uni_kerja');
        $this->forge->dropColumn('pegawais', 'nidn');
        $this->forge->dropColumn('pegawais', 'nik');
        $this->forge->dropColumn('pegawais', 'kategori_staff');
        $this->forge->dropColumn('pegawais', 'no_hp');
        $this->forge->dropColumn('pegawais', 'ttl');
        $this->forge->dropColumn('pegawais', 'jenis_kelamin');
        $this->forge->dropColumn('pegawais', 'agama');
    }
}
