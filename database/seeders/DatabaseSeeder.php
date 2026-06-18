<?php

namespace Database\Seeders;


use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin User', 'email' => 'admin@gmail.com',
            'password' => Hash::make('password'), 'role' => 'admin',
        ]);


        $cats = [
            ['name' => 'Electronics',  'description' => 'Phones, laptops and gadgets'],
            ['name' => 'Clothing',     'description' => 'Fashion for everyone'],
            ['name' => 'Books',        'description' => 'Books and literature'],
            ['name' => 'Home & Garden','description' => 'Furniture and decor'],
            ['name' => 'Sports',       'description' => 'Sports equipment'],
            ['name' => 'Toys',         'description' => 'Toys and games'],
        ];
        foreach ($cats as $c) Category::create($c);

   

        $this->command->info('✅ Database seeded!');
    }
}
