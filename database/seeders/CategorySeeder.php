<?php

namespace Database\Seeders;

use App\Models\Categories;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Categories::create([
            'name' => 'Makanana',
            'slug' => 'makanana',
        ]);
        Categories::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
        ]);
        Categories::create([
            'name' => 'Sembako',
            'slug' => 'sembako',
        ]);
        Categories::create([
            'name' => 'Rokok',
            'slug' => 'rokok',
        ]);
    }
}
