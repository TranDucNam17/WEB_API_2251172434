<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('customers')->insert([
            [
            'email' => 'nam@gmail.com',
            'password' => Hash::make('123456'),
            'full_name' => 'Đức Nam',
            'phone_number' => '0123456789',
            'address' => 'Hà Nội',
            'city' => 'Hà Nội',
            'postal_code' => '100000',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'email' => 'test@gmail.com',
            'password' => Hash::make('123456'),
            'full_name' => 'Test User',
            'phone_number' => null,
            'address' => null,
            'city' => null,
            'postal_code' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        ]);
    }
}
