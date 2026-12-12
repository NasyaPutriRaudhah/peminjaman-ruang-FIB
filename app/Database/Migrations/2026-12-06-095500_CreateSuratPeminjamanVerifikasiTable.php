<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuratPeminjamanVerifikasiTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'surat_peminjaman_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'pegawai_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'golongan' => [
                'type'       => 'TINYINT',
                'constraint' => 2,
                'default'    => 1,
            ],
            'aksi' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'target_pegawai_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'catatan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('surat_peminjaman_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('pegawai_id');
        $this->forge->createTable('surat_peminjaman_verifikasi', true);
    }

    public function down()
    {
        $this->forge->dropTable('surat_peminjaman_verifikasi', true);
    }
}
