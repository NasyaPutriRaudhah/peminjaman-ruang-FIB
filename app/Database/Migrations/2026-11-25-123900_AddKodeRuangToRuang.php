<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKodeRuangToRuang extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('ruang')) {
            return;
        }

        $fields = $this->db->getFieldNames('ruang');

        if (!in_array('kode_ruang', $fields, true)) {
            $this->forge->addColumn('ruang', [
                'kode_ruang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
            ]);
        }
        if (!in_array('kode_internal', $this->db->getFieldNames('ruang'), true)) {
            $this->forge->addColumn('ruang', [
                'kode_internal' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
            ]);
        }
        if (!in_array('tipe_ruang', $this->db->getFieldNames('ruang'), true)) {
            $this->forge->addColumn('ruang', [
                'tipe_ruang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('ruang')) {
            return;
        }

        $fields = $this->db->getFieldNames('ruang');
        foreach (['kode_ruang', 'kode_internal', 'tipe_ruang'] as $field) {
            if (in_array($field, $fields, true)) {
                $this->forge->dropColumn('ruang', $field);
            }
        }
    }
}
