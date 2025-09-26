<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::create([
            'user' => 'admin', // Nombre de usuario
            'password' => Hash::make('123'),
            'name' => 'adminuser', // Nombre del usuario
            'office' => 1,
            'office_name' => 'AGP', // Nombre de la oficina
        ]);
    }
}
