<?php

declare(strict_types=1);

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

final class ExampleSeeder extends Seeder
{
    public function run(): void
    {
        $builder = $this->db->table('factories');

        // Membersihkan data fixture agar seeder idempotent.
        if (!$builder->where('id >', 0)->delete()) {
            throw new RuntimeException(
                'Gagal membersihkan data fixture factories.'
            );
        }

        $factories = [
            [
                'name'    => 'Test Factory',
                'uid'     => 'test001',
                'class'   => 'Factories\Tests\NewFactory',
                'icon'    => 'fas fa-puzzle-piece',
                'summary' => 'Longer sample text for testing',
            ],
            [
                'name'    => 'Widget Factory',
                'uid'     => 'widget',
                'class'   => 'Factories\Tests\WidgetPlant',
                'icon'    => 'fas fa-puzzle-piece',
                'summary' => 'Create widgets in your factory',
            ],
            [
                'name'    => 'Evil Factory',
                'uid'     => 'evil-maker',
                'class'   => 'Factories\Evil\MyFactory',
                'icon'    => 'fas fa-book-dead',
                'summary' => 'Abandon all hope, ye who enter here',
            ],
        ];

        foreach ($factories as $factory) {
            if (!$builder->insert($factory)) {
                throw new RuntimeException(
                    'Gagal memasukkan data fixture factories.'
                );
            }
        }
    }
}
