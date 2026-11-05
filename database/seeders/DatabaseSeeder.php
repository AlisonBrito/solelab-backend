<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Alison Teste',
            'email' => 'alison@teste.com',
            'password' => 'senha12345',
        ]);

        $this->call([
            CatalogSeeder::class,
        ]);
    }
}