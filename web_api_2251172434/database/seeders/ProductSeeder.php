<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('products')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = now();

        $products = [
            // Electronics
            ['name'=>'Bluetooth Headphones','category'=>'Electronics','brand'=>'SoundMax','price'=>59.90,'stock'=>40,'rating'=>4.30,'review_count'=>120],
            ['name'=>'Wireless Mouse','category'=>'Electronics','brand'=>'LogiTechy','price'=>19.99,'stock'=>80,'rating'=>4.10,'review_count'=>340],
            ['name'=>'Mechanical Keyboard','category'=>'Electronics','brand'=>'KeyPro','price'=>79.00,'stock'=>35,'rating'=>4.60,'review_count'=>210],

            // Clothing
            ['name'=>'Basic T-Shirt','category'=>'Clothing','brand'=>'CottonX','price'=>9.99,'stock'=>120,'rating'=>4.00,'review_count'=>500],
            ['name'=>'Denim Jeans','category'=>'Clothing','brand'=>'BlueLine','price'=>39.50,'stock'=>60,'rating'=>4.20,'review_count'=>260],
            ['name'=>'Hoodie','category'=>'Clothing','brand'=>'StreetWave','price'=>29.99,'stock'=>55,'rating'=>4.40,'review_count'=>180],

            // Food
            ['name'=>'Organic Honey','category'=>'Food','brand'=>'BeePure','price'=>12.50,'stock'=>70,'rating'=>4.70,'review_count'=>95],
            ['name'=>'Arabica Coffee Beans','category'=>'Food','brand'=>'MorningRoast','price'=>15.00,'stock'=>90,'rating'=>4.50,'review_count'=>150],
            ['name'=>'Green Tea Pack','category'=>'Food','brand'=>'TeaLeaf','price'=>8.20,'stock'=>110,'rating'=>4.10,'review_count'=>75],

            // Books
            ['name'=>'Learn Laravel Fast','category'=>'Books','brand'=>null,'price'=>22.00,'stock'=>45,'rating'=>4.60,'review_count'=>60],
            ['name'=>'Clean Code Basics','category'=>'Books','brand'=>null,'price'=>28.90,'stock'=>30,'rating'=>4.80,'review_count'=>310],
            ['name'=>'API Design Guide','category'=>'Books','brand'=>null,'price'=>18.75,'stock'=>50,'rating'=>4.30,'review_count'=>140],

            // Toys
            ['name'=>'LEGO Starter Kit','category'=>'Toys','brand'=>'Blocky','price'=>25.00,'stock'=>65,'rating'=>4.70,'review_count'=>220],
            ['name'=>'Remote Control Car','category'=>'Toys','brand'=>'TurboToy','price'=>34.90,'stock'=>40,'rating'=>4.20,'review_count'=>130],
            ['name'=>'Puzzle 1000 Pieces','category'=>'Toys','brand'=>'MindPlay','price'=>14.99,'stock'=>85,'rating'=>4.10,'review_count'=>90],
        ];

        $rows = [];
        foreach ($products as $p) {
            $rows[] = [
                'name' => $p['name'],
                'description' => 'Sample product description for '.$p['name'],
                'price' => $p['price'],
                'category' => $p['category'],
                'brand' => $p['brand'],
                'stock' => $p['stock'],
                'image_url' => null,
                'rating' => $p['rating'],
                'review_count' => $p['review_count'],
                'is_available' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('products')->insert($rows);
    }
}
