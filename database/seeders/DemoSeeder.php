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
use App\Models\Pool;
use App\Models\PoolOption;
use App\Models\PoolVote;
use App\Models\ForumPost;
use App\Models\ForumComment;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1️⃣ Админ
        $admin = User::firstOrCreate(
            ['email' => 'admin@zgrada.mk'],
            [
                'name' => 'Администратор',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        // 2️⃣ Зграда
        $building = Building::firstOrCreate(
            ['name' => 'Moja Zgrada Tower'],
            ['address' => 'Бул. Македонија 10, Скопје']
        );

        // 3️⃣ Станови (333)
        $apartments = collect();
        foreach (range(1, 333) as $i) {
            $apartments->push(Apartment::firstOrCreate(
                [
                    'building_id' => $building->id,
                    'number' => (string) $i,
                ],
                [
                    'area' => rand(50, 120),
                ]
            ));
        }

        // 4️⃣ Корисници (по 2 на стан)
        $residents = collect();
        foreach ($apartments as $apartment) {
            foreach (range(1, 2) as $x) {
                $email = "resident_{$apartment->number}_{$x}@zgrada.mk";
                $residents->push(User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => "Станар {$apartment->number}/{$x}",
                        'password' => Hash::make('password'),
                        'role' => 'resident',
                        'apartment_id' => $apartment->id,
                    ]
                ));
            }
        }

        // 5️⃣ Пример проблеми (Issues)
        $exampleUsers = $residents->take(5);
        foreach ($exampleUsers as $user) {
            $issue = Issue::firstOrCreate(
                ['title' => "Проблем #{$user->id} - Влага во подрум"],
                [
                    'description' => 'Пријавена влага и мувла во подрумот кај излезот на гаражата.',
                    'status' => fake()->randomElement(['open', 'in-progress', 'resolved']),
                    'priority' => fake()->randomElement(['low', 'medium', 'high']),
                    'user_id' => $user->id,
                ]
            );

            IssueComment::firstOrCreate(
                ['issue_id' => $issue->id, 'user_id' => $admin->id],
                ['body' => 'Администрацијата ќе испрати техничар во текот на неделата.']
            );
        }

        // 6️⃣ Плаќања (по еден пример за првите 10 станови)
        foreach ($apartments->take(10) as $apt) {
            $usersInApt = $residents->where('apartment_id', $apt->id);
            foreach ($usersInApt as $user) {
                Payment::firstOrCreate(
                    ['user_id' => $user->id, 'description' => 'Месечни трошоци - септември'],
                    [
                        'amount' => rand(2200, 3000),
                        'issued_at' => now()->subDays(rand(5, 25)),
                        'status' => fake()->randomElement(['Paid', 'Unpaid']),
                    ]
                );
            }
        }

        // 7️⃣ Гласање (Voting)
        $poll = Pool::firstOrCreate(
            ['title' => 'Дали да се обнови фасадата на зградата?'],
            [
                'description' => 'Предлог од управниот одбор за реновирање на фасадата и влезот.',
                'status' => 'open',
                'user_id' => $admin->id,
            ]
        );

             $optionYes = PoolOption::firstOrCreate(['pool_id' => $poll->id, 'text' => 'Да']);
             $optionNo = PoolOption::firstOrCreate(['pool_id' => $poll->id, 'text' => 'Не']);


        foreach ($residents->take(100) as $user) {
            PoolVote::firstOrCreate(
                ['pool_id' => $poll->id, 'user_id' => $user->id],
                ['pool_option_id' => rand(0, 1) ? $optionYes->id : $optionNo->id]
            );
        }

        // 8️⃣ Форум (5 теми со коментари)
        foreach (range(1, 5) as $i) {
            $post = ForumPost::firstOrCreate(
                ['title' => "Форум тема #{$i}"],
                [
                    'content' => "Ова е дискусија #{$i} за заеднички активности во зградата.",
                    'status' => (rand(0, 1) ? 'open' : 'closed'),
                    'user_id' => $residents->random()->id,
                ]
            );

            foreach (range(1, rand(2, 4)) as $j) {
                ForumComment::firstOrCreate(
                    [
                        'forum_post_id' => $post->id,
                        'user_id' => $residents->random()->id,
                        'content' => "Коментар {$j} на форум тема #{$i}.",
                    ]
                );
            }
        }
    }
}
