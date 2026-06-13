<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Rice Dishes',  'slug' => 'rice',      'sort_order' => 1],
            ['name' => 'Appetizer',    'slug' => 'appetizer', 'sort_order' => 2],
            ['name' => 'Main Course',  'slug' => 'main',      'sort_order' => 3],
            ['name' => 'Dessert',      'slug' => 'dessert',   'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        $rice      = Category::where('slug', 'rice')->first();
        $appetizer = Category::where('slug', 'appetizer')->first();
        $main      = Category::where('slug', 'main')->first();
        $dessert   = Category::where('slug', 'dessert')->first();

        $dummy = '/images/menu/dummy-food.jpg';

        $items = [
            // Rice
            ['category_id' => $rice->id,      'name' => 'Nasi Tumpeng Komplit',   'price' => 850000, 'desc' => 'Traditional ceremonial rice with chicken, tempeh, egg & vegetables',    'badge' => 'Best Seller', 'sort_order' => 1],
            ['category_id' => $rice->id,      'name' => 'Nasi Box Prasmanan',     'price' => 35000,  'desc' => 'Individual rice box with choice of protein and 2 sides',               'badge' => null,          'sort_order' => 2],
            ['category_id' => $rice->id,      'name' => 'Nasi Goreng Spesial',    'price' => 40000,  'desc' => 'Fried rice with egg, chicken, shrimp crackers',                        'badge' => null,          'sort_order' => 3],
            // Appetizer
            ['category_id' => $appetizer->id, 'name' => 'Gado-Gado Jakarta',      'price' => 30000,  'desc' => 'Mixed vegetables with authentic peanut sauce',                         'badge' => 'Popular',     'sort_order' => 1],
            ['category_id' => $appetizer->id, 'name' => 'Lumpia Semarang',        'price' => 25000,  'desc' => 'Crispy spring rolls filled with bamboo shoots and shrimp',             'badge' => null,          'sort_order' => 2],
            ['category_id' => $appetizer->id, 'name' => 'Ketoprak Betawi',        'price' => 28000,  'desc' => 'Rice cake, tofu, vermicelli with peanut-sweet soy dressing',           'badge' => null,          'sort_order' => 3],
            // Main
            ['category_id' => $main->id,      'name' => 'Soto Ayam Lamongan',     'price' => 45000,  'desc' => 'Clear chicken soup with vermicelli, eggs, and fresh herbs',            'badge' => null,          'sort_order' => 1],
            ['category_id' => $main->id,      'name' => 'Rendang Daging Sapi',    'price' => 75000,  'desc' => 'Slow-cooked beef in rich coconut & spice sauce',                       'badge' => 'Best Seller', 'sort_order' => 2],
            ['category_id' => $main->id,      'name' => 'Ayam Bakar Bumbu Rujak', 'price' => 55000,  'desc' => 'Grilled chicken marinated in tangy spice paste',                       'badge' => null,          'sort_order' => 3],
            // Dessert
            ['category_id' => $dessert->id,   'name' => 'Es Teler',               'price' => 20000,  'desc' => 'Chilled coconut, avocado, jackfruit in sweet coconut milk',            'badge' => null,          'sort_order' => 1],
            ['category_id' => $dessert->id,   'name' => 'Klepon & Kue Lapis',     'price' => 18000,  'desc' => 'Traditional sticky rice balls and layered cake assortment',            'badge' => 'Popular',     'sort_order' => 2],
            ['category_id' => $dessert->id,   'name' => 'Puding Coklat Vla',      'price' => 22000,  'desc' => 'Rich chocolate pudding with silky vanilla custard sauce',              'badge' => null,          'sort_order' => 3],
        ];

        foreach ($items as $item) {
            MenuItem::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'category_id'  => $item['category_id'],
                    'name'         => $item['name'],
                    'slug'         => Str::slug($item['name']),
                    'description'  => $item['desc'],
                    'price'        => $item['price'],
                    'badge'        => $item['badge'],
                    'image'        => $dummy,
                    'is_available' => true,
                    'sort_order'   => $item['sort_order'],
                ]
            );
        }
    }
}
