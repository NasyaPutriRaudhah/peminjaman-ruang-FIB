<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProgramStudiIdColumnToMahasiswa extends Migration
{
    public function up()
    {
        $db = db_connect();
        if (!$db->fieldExists('program_studi_id', 'mahasiswa')) {
            $this->forge->addColumn('mahasiswa', [
                'program_studi_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'after'      => 'nama',
                ],
            ]);
        }
    }

    public function down()
    {
        // $this->forge->dropColumn('mahasiswa', 'program_studi_id');
    }
}
