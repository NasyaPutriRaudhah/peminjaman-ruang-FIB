<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameUpdateAtColumnInPegawais extends Migration
{

    public function up()
    {
        $this->forge->modifyColumn('pegawais', [
            'update_at' => [
                'name' => 'updated_at',
                'type' => 'DATETIME',
                'null' => true,
            ]
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('pegawais', [
            'updated_at' => [
                'name' => 'update_at',
                'type' => 'DATETIME',
                'null' => true,
            ]
        ]);
    }
}