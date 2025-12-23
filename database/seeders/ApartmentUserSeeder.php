<?php



namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class ApartmentUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::whereNotNull('apartment_id')->get();

        foreach ($users as $user) {
            $user->apartments()->syncWithoutDetaching([
                $user->apartment_id => ['role_in_apartment' => 'owner']
            ]);
        }
    }
}
