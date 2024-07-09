<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAksesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                => [
                'type'           => 'INT',
                'constraint'     => 5,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'akses'         => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'user_id'         => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'prodi_id'         => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_at'        => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at'        => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('user_admin_prodi');
    }

    public function down()
    {
        $this->forge->dropTable('user_admin_prodi');
    }
}
