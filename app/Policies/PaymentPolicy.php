<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Payment;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id;
    }

    public function pay(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id;
    }
}
