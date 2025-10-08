<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoSeeder::class,    // веќе постоечкиот демо сидер (users, buildings, apartments, problems, payments)
            PoolSeeder::class,    // сидер за гласања
            ForumSeeder::class,   // сидер за форум постови и коментари
        ]);
    }
}
