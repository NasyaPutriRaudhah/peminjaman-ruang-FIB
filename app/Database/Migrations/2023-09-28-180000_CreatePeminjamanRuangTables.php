<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePeminjamanRuangTables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('gedung')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'nama_gedung' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'lokasi' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('gedung', true);
        }

        if (!$this->db->tableExists('ruang')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'gedung_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'departemen_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'nama_ruang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'kapasitas' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'fasilitas' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'dapat_disewa' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'harga_sewa_bawaan' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0,
                ],
                'lokasi' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'catatan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'foto' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('gedung_id');
            $this->forge->addKey('departemen_id');
            $this->forge->createTable('ruang', true);
        }

        if (!$this->db->tableExists('surat_peminjaman')) {
            $this->forge->addField([
                'id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                ],
                'no_surat' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'nama_surat' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'isi_surat' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'tipe' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'null'       => true,
                ],
                'no_kontak' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'surat_pengajuan' => [
                    'type' => 'MEDIUMBLOB',
                    'null' => true,
                ],
                'perlu_surat_jawaban' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'biaya_total' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0,
                ],
                'verifikasi_verifikator' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'verifikasi_departemen' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
                'komentar' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'status' => [
                    'type'       => 'TINYINT',
                    'constraint' => 2,
                    'default'    => 0,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'tembusan_ids' => [
                    'type' => 'JSON',
                    'null' => true,
                ],
                'ketua_kegiatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'tanggal_surat' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'no_surat_jawaban' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'perihal' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'deleted_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('user_id');
            $this->forge->addKey('status');
            $this->forge->addKey('created_at');
            $this->forge->createTable('surat_peminjaman', true);
        }

        if (!$this->db->tableExists('surat_peminjaman_jadwal')) {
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
                'ruang_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'tanggal_mulai_pinjam' => [
                    'type' => 'DATETIME',
                ],
                'tanggal_selesai_pinjam' => [
                    'type' => 'DATETIME',
                ],
                'jam_mulai_pinjam' => [
                    'type' => 'TIME',
                    'null' => true,
                ],
                'jam_selesai_pinjam' => [
                    'type' => 'TIME',
                    'null' => true,
                ],
                'hari_pinjam' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                ],
                'repeat_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('surat_peminjaman_id');
            $this->forge->addKey('ruang_id');
            $this->forge->addKey('repeat_id');
            $this->forge->addKey(['ruang_id', 'tanggal_mulai_pinjam', 'tanggal_selesai_pinjam']);
            $this->forge->createTable('surat_peminjaman_jadwal', true);
        }

        if (!$this->db->tableExists('verifikator_peminjaman')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'pegawai_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'departemen_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'golongan' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('user_id', false, true);
            $this->forge->addKey('pegawai_id', false, true);
            $this->forge->addKey('departemen_id');
            $this->forge->createTable('verifikator_peminjaman', true);
        }

        if (!$this->db->tableExists('mrbs_repeat')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'start_time' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'end_time' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'rep_type' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'end_date' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'rep_opt' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                ],
                'room_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'null'       => true,
                ],
                'rep_interval' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 1,
                ],
                'month_absolute' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                ],
                'month_relative' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('room_id');
            $this->forge->createTable('mrbs_repeat', true);
        }
    }

    public function down()
    {
        // Tables are intentionally retained to avoid deleting booking data on rollback.
    }
}
