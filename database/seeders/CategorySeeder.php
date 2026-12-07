<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Cincin', 'code' => 'cincin'],
            ['name' => 'Kalung', 'code' => 'kalung'],
            ['name' => 'Gelang', 'code' => 'gelang'],
            ['name' => 'Anting', 'code' => 'anting'],
            ['name' => 'Liontin', 'code' => 'liontin'],
            ['name' => 'Emas Batangan', 'code' => 'emas-batangan'],
            ['name' => 'Lainnya', 'code' => 'lainnya'],
        ];

        foreach ($categories as $category) {
            Category::query()->firstOrCreate(
                ['code' => $category['code']],
                ['name' => $category['name']],
            );
        }
    }
}
