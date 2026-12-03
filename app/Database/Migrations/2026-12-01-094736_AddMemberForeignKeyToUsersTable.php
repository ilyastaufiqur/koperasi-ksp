<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMemberForeignKeyToUsersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addKey(
            'member_id',
            false,
            true,
            'uq_users_member_id'
        );

        $this->forge->addForeignKey(
            'member_id',
            'members',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_users_member'
        );

        $this->forge->processIndexes('users');
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('users', 'fk_users_member');
        $this->forge->dropKey('users', 'uq_users_member_id');
    }
}
