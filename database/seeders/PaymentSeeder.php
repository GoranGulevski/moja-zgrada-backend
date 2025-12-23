<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Payment;
use App\Models\Invoice;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Осигурај се дека има барем еден user
        if (User::count() === 0) {
            User::factory()->create([
                'name' => 'Demo User',
                'email' => 'demo@zgrada.mk',
                'password' => bcrypt('123456'),
            ]);
        }

        $users = User::all();

        foreach ($users as $user) {
            // 🔹 Генерирај 3 примерни плаќања по user
            foreach (range(1, 3) as $i) {
                $payment = Payment::create([
                    'user_id'     => $user->id,
                    'amount'      => fake()->numberBetween(1500, 4000),
                    'description' => "Месечни трошоци - " . fake()->monthName(),
                    'status'      => fake()->randomElement(['Paid', 'Unpaid']),
                    'type'        => 'maintenance',
                    'issued_at'   => now()->subDays(rand(10, 90)),
                ]);

                // 🔹 Додај Invoice record во база (без PDF фајл)
                if ($payment->status === 'Paid') {
                    $invoiceNumber = date('Y') . '-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT);

                    Invoice::updateOrCreate(
                        ['payment_id' => $payment->id],
                        [
                            'file_path' => null, // 📭 нема физички PDF при seed
                            'number'    => $invoiceNumber,
                        ]
                    );
                }
            }
        }
    }
}
