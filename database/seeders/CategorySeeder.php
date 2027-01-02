<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'description' => 'Perangkat elektronik seperti laptop, proyektor, dan kamera.'],
            ['name' => 'Peralatan Laboratorium', 'description' => 'Peralatan dan instrumen untuk kegiatan praktikum di laboratorium.'],
            ['name' => 'Perlengkapan Olahraga', 'description' => 'Perlengkapan dan peralatan untuk kegiatan olahraga.'],
            ['name' => 'Furnitur', 'description' => 'Meja, kursi, lemari, dan perabot ruangan lainnya.'],
            ['name' => 'Alat Kebersihan', 'description' => 'Peralatan untuk menunjang kebersihan lingkungan kampus.'],
        ];

        foreach ($categories as $category) {
            $categoryModel = Category::withTrashed()->firstOrNew([
                'name' => $category['name'],
            ]);

            $categoryModel->description = $category['description'];
            $categoryModel->deleted_at = null;
            $categoryModel->save();
        }
    }
}
