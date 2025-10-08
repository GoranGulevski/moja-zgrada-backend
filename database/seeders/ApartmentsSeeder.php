<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Apartment;
use App\Models\Building;

class ApartmentsSeeder extends Seeder
{
    public function run()
    {
        // 1️⃣ Креираме зграда ако не постои
        $building = Building::firstOrCreate([
            'name' => 'Moja Zgrada 1',
            'address' => 'Бул. Македонија 10'
        ]);

        // 2️⃣ Креираме 333 апартмани
        foreach (range(1, 333) as $i) {
            Apartment::firstOrCreate([
                'building_id' => $building->id,
                'number' => (string) $i,
            ]);
        }
    }
}
