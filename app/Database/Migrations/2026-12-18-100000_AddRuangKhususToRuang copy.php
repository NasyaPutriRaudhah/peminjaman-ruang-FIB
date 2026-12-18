<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menandai ruang khusus (berbayar) dan menambah harga untuk pihak eksternal.
 * Harga Internal UGM memakai kolom yang sudah ada: harga_sewa_bawaan.
 */
class AddRuangKhususToRuang extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('ruang')) {
            return;
        }

        $fields = $this->db->getFieldNames('ruang');

        if (!in_array('ruang_khusus', $fields, true)) {
            $this->forge->addColumn('ruang', [
                'ruang_khusus' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
            ]);
        }
        if (!in_array('harga_sewa_eksternal', $fields, true)) {
            $this->forge->addColumn('ruang', [
                'harga_sewa_eksternal' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => 0,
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
        foreach (['ruang_khusus', 'harga_sewa_eksternal'] as $col) {
            if (in_array($col, $fields, true)) {
                $this->forge->dropColumn('ruang', $col);
            }
        }
    }
}
