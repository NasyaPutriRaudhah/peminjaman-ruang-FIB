<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMrbsParticipantsAndZoneinfo extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('mrbs_participants')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'entry_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                ],
                'username' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 191,
                    'null'       => true,
                ],
                'create_by' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'registered' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['entry_id', 'username'], 'uq_entryid_username');
            $this->forge->createTable('mrbs_participants', true);
        }

        if (!$this->db->tableExists('mrbs_zoneinfo')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'timezone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'default'    => '',
                ],
                'outlook_compatible' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'vtimezone' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'last_updated' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('mrbs_zoneinfo', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('mrbs_participants', true);
        $this->forge->dropTable('mrbs_zoneinfo', true);
    }
}
