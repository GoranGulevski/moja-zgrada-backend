<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Pool;
use App\Models\PoolOption;
use App\Models\PoolVote;


class PoolSeeder extends Seeder
{
    public function run(): void
    {
        // земи го админот креиран во DemoSeeder
        $admin = User::where('email', 'admin@zgrada.mk')->first();

        // ако го нема (fallback)
        if (!$admin) {
            $admin = User::create([
                'name' => 'Admin User',
                'email' => 'admin@zgrada.mk',
                'password' => bcrypt('password'),
                'role' => 'admin'
            ]);
        }

        // земи први двајца жители
        $user1 = User::where('email', 'resident1@zgrada.mk')->first();
        $user2 = User::where('email', 'resident2@zgrada.mk')->first();

        // 🔹 Прво гласање (отворено)
        $pool1 = Pool::create([
            'title'       => 'Дали да се реновира фасадата?',
            'description' => 'Се разгледува можност за реновирање на фасадата на зградата.',
            'status'      => 'open',
            'user_id'     => $admin->id,
        ]);

        $opt1 = PoolOption::create(['pool_id' => $pool1->id, 'text' => 'Да']);
        $opt2 = PoolOption::create(['pool_id' => $pool1->id, 'text' => 'Не']);

        // 🔹 Второ гласање (затворено)
        $pool2 = Pool::create([
            'title'       => 'Избор на фирма за чистење',
            'description' => 'Гласање за избор на фирма за редовно чистење на зградата.',
            'status'      => 'closed',
            'user_id'     => $admin->id,
        ]);

        $opt21 = PoolOption::create(['pool_id' => $pool2->id, 'text' => 'Фирма А']);
        $opt22 = PoolOption::create(['pool_id' => $pool2->id, 'text' => 'Фирма Б']);

        // 🔹 Неколку пример гласови
        if ($user1) {
            PoolVote::create([
                'pool_id'   => $pool1->id,
                'pool_option_id' => $opt1->id,
                'user_id'   => $user1->id,
            ]);

            PoolVote::create([
                'pool_id'   => $pool2->id,
                'pool_option_id' => $opt21->id,
                'user_id'   => $user1->id,
            ]);
        }

        if ($user2) {
            PoolVote::create([
                'pool_id'   => $pool1->id,
                'pool_option_id' => $opt2->id,
                'user_id'   => $user2->id,
            ]);
        }
    }
}
