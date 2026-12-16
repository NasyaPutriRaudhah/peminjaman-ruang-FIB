<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFasilitasTambahanToSuratPeminjaman extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('surat_peminjaman')) {
            return;
        }
        $fields = $this->db->getFieldNames('surat_peminjaman');
        if (!in_array('fasilitas_tambahan', $fields, true)) {
            $this->forge->addColumn('surat_peminjaman', [
                'fasilitas_tambahan' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'isi_surat',
                ],
            ]);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('surat_peminjaman')) {
            return;
        }
        $fields = $this->db->getFieldNames('surat_peminjaman');
        if (in_array('fasilitas_tambahan', $fields, true)) {
            $this->forge->dropColumn('surat_peminjaman', 'fasilitas_tambahan');
        }
    }
}
