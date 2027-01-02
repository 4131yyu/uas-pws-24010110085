<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // === START FASE 0: CORE (Abiyyu) ===
        $accounts = [
            ['name' => 'Admin Kampus', 'email' => 'admin@kampus.ac.id', 'role' => Role::Admin, 'password' => 'admin123'],
            ['name' => 'Petugas Peminjaman', 'email' => 'petugas@kampus.ac.id', 'role' => Role::Petugas, 'password' => 'petugas123'],
            ['name' => 'Mahasiswa Peminjam', 'email' => 'mahasiswa@kampus.ac.id', 'role' => Role::Mahasiswa, 'password' => 'mahasiswa123'],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $account['password'],
                    'role' => $account['role'],
                ],
            );
        }
        // === END FASE 0: CORE (Abiyyu) ===

        // === START R1: categories (Abiyyu) ===
        $this->call(CategorySeeder::class);
        // === END R1: categories (Abiyyu) ===
        // === START R5: locations (Haekal) ===
        $this->call(LocationSeeder::class);
        // === END R5: locations (Haekal) ===
    }

    
}
