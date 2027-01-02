<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            ['name' => 'Ruang Kuliah A-101', 'building' => 'Gedung A', 'floor' => '1', 'room' => 'A-101', 'capacity' => 40],
            ['name' => 'Ruang Kuliah A-102', 'building' => 'Gedung A', 'floor' => '1', 'room' => 'A-102', 'capacity' => 40],
            ['name' => 'Laboratorium Komputer B-201', 'building' => 'Gedung B', 'floor' => '2', 'room' => 'B-201', 'capacity' => 30],
            ['name' => 'Aula Serbaguna', 'building' => 'Gedung C', 'floor' => '1', 'room' => 'C-001', 'capacity' => 200],
            ['name' => 'Ruang Rapat D-301', 'building' => 'Gedung D', 'floor' => '3', 'room' => 'D-301', 'capacity' => 20],
            ['name' => 'Gudang Logistik', 'building' => 'Gedung D', 'floor' => '1', 'room' => 'D-001', 'capacity' => null],
        ];

        foreach ($locations as $location) {
            $locationModel = Location::withTrashed()->firstOrCreate([
                'name' => $location['name'],
                'building' => $location['building'],
                'floor' => $location['floor'],
                'room' => $location['room'],
            ]);

            $locationModel->fill($location);
            $locationModel->deleted_at = null;
            $locationModel->save();
        }
    }
}