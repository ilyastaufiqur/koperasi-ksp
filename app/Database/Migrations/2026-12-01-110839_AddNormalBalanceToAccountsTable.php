<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNormalBalanceToAccountsTable extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('normal_balance', 'accounts')) {
            $this->forge->addColumn('accounts', [
                'normal_balance' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'debit',
                    'null'       => false,
                    'after'      => 'category_id',
                ],
            ]);
        }

        $this->db->query("
            UPDATE accounts a
            INNER JOIN account_categories c
                ON c.id = a.category_id
            SET a.normal_balance = c.normal_balance
        ");

        $this->db->table('accounts')
            ->where('code', '1202')
            ->update(['normal_balance' => 'credit']);
    }

    public function down(): void
    {
        if ($this->db->fieldExists('normal_balance', 'accounts')) {
            $this->forge->dropColumn('accounts', 'normal_balance');
        }
    }
}
