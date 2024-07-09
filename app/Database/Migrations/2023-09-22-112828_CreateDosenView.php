<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDosenView extends Migration
{
    public function up()
    {
        $sql = "
            CREATE VIEW dosen AS
            SELECT pegawais.id, user_id, pegawais.nip, nama_publikasi AS nama, pegawais.created_at, pegawais.updated_at
            FROM pegawais
            JOIN users ON users.id = pegawais.user_id
            WHERE jenis_user = 'dosen'
        ";

        $this->db->query($sql);
    }

    public function down()
    {
        $sql = "DROP VIEW IF EXISTS dosen";
        $this->db->query($sql);
    }
}