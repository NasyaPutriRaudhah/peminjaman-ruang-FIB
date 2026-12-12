<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMrbsVariables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('mrbs_variables')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'variable_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'variable_content' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('variable_name', false, true);
            $this->forge->createTable('mrbs_variables', true);
        }

        $versions = [
            'db_version'       => '82',
            'local_db_version' => '1',
        ];

        foreach ($versions as $name => $version) {
            $exists = $this->db->table('mrbs_variables')
                ->where('variable_name', $name)
                ->countAllResults() > 0;

            if (!$exists) {
                $this->db->table('mrbs_variables')->insert([
                    'variable_name'    => $name,
                    'variable_content' => $version,
                ]);
            }
        }
    }

    public function down()
    {
        // Metadata is retained to avoid triggering an MRBS schema upgrade on rollback.
    }
}
