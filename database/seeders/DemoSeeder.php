<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Building;
use App\Models\Apartment;
use App\Models\Payment;
use App\Models\Issue;
use App\Models\IssueComment;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1️⃣ Админ (ако постои -> го враќа, ако не -> го креира)
        $admin = User::firstOrCreate(
            ['email' => 'admin@zgrada.mk'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'role' => 'admin'
            ]
        );

        // 2️⃣ Жители (ќе се креираат само ако не постојат по email)
        $residents = collect();
        foreach (range(1, 333) as $i) {
            $residents->push(User::firstOrCreate(
                ['email' => "resident{$i}@zgrada.mk"],
                [
                    'name' => "Resident {$i}",
                    'password' => Hash::make('password'),
                    'role' => 'resident'
                ]
            ));
        }

        // 3️⃣ Зграда (ако постои со исто име -> врати, ако не -> креирај)
        $building = Building::firstOrCreate(
            ['name' => 'Moja Zgrada 1'],
            ['address' => 'Бул. Македонија 10']
        );

        // 4️⃣ Станови (секој станар во свој стан)
        foreach (range(1, 333) as $i) {
            $apartment = Apartment::firstOrCreate(
                [
                    'building_id' => $building->id,
                    'number' => (string) $i,
                ]
            );

            // врзување на корисник со стан (update ако е празно)
            if (!$residents[$i-1]->apartment_id) {
                $residents[$i-1]->update(['apartment_id' => $apartment->id]);
            }
        }

        // 5️⃣ Проблеми (Issues) – само ако не постои
        $issue = Issue::firstOrCreate(
            ['title' => 'Лифтот не работи'],
            [
                'description' => 'Заглавува на 3-ти спрат.',
                'status' => 'open',
                'priority' => 'high',
                'user_id' => $residents[0]->id,
            ]
        );

        IssueComment::firstOrCreate(
            [
                'issue_id' => $issue->id,
                'user_id' => $residents[1]->id,
            ],
            ['body' => 'Да, и кај мене се случи ова денес.']
        );

        // 6️⃣ Плаќања (Payments) – нема да се дуплираат по user_id + description
        Payment::firstOrCreate(
            ['user_id' => $residents[0]->id, 'description' => 'Месечни трошоци - септември'],
            [
                'amount' => 2500,
                'issued_at' => now()->subDays(7),
                'status' => 'Unpaid',
            ]
        );

        Payment::firstOrCreate(
            ['user_id' => $residents[1]->id, 'description' => 'Месечни трошоци - август'],
            [
                'amount' => 3000,
                'issued_at' => now()->subMonth(),
                'status' => 'Paid',
            ]
        );

        Payment::firstOrCreate(
            ['user_id' => $residents[2]->id, 'description' => 'Месечни трошоци - јули'],
            [
                'amount' => 2800,
                'issued_at' => now()->subMonths(3),
                'status' => 'Paid',
            ]
        );
    }
}
