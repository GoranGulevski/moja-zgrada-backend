<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Главниот демо-сидер што ги полни сите модули
        $this->call(DemoSeeder::class);
    }
}
