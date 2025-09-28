<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBrands extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120, 'unique' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
    $this->forge->addKey('id', true);
        $this->forge->createTable('brands', true);
    }

    public function down()
    {
        $this->forge->dropTable('brands', true);
    }
}
