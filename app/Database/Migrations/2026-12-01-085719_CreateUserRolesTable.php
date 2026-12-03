<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserRolesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'user_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'role_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'assigned_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey(['user_id', 'role_id'], true);

        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'RESTRICT'
        );

        $this->forge->addForeignKey(
            'role_id',
            'roles',
            'id',
            'CASCADE',
            'RESTRICT'
        );

        $this->forge->createTable('user_roles', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_roles', true);
    }
}
