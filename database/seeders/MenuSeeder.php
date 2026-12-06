<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = [
            [
                'menu_name' => 'Dimsum Ayam Original',
                'selling_price' => 15000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Dimsum Udang',
                'selling_price' => 18000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Dimsum Kepiting',
                'selling_price' => 18000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Dimsum Jamur',
                'selling_price' => 16000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Dimsum Mentai',
                'selling_price' => 22000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Gyoza Panggang',
                'selling_price' => 20000.00,
                'is_active' => true,
            ],
            [
                'menu_name' => 'Chili Oil Extra',
                'selling_price' => 5000.00,
                'is_active' => true,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(
                ['menu_name' => $menu['menu_name']],
                [
                    'selling_price' => $menu['selling_price'],
                    'is_active' => $menu['is_active'],
                ]
            );
        }
    }
}
