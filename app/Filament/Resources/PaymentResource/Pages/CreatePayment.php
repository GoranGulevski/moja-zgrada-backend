<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Resources\PaymentResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;


// 👉 ВАЖНО: го увезуваме глобалниот helper push()
use function push;

class CreatePayment extends CreateRecord
{
    protected static string $resource = PaymentResource::class;

    /**
     * После успешно креирање на Payment
     */
    protected function afterCreate(): void
    {
        /** @var Payment $payment */
        $payment = $this->record;

        if (!$payment || !$payment->id || !$payment->user_id) {
            return;
        }

        // 🔥 Auto Push → "Нова сметка"
        push()
            ->toUser($payment->user_id)
            ->title('💳 Нова сметка')
            ->body("Вашата сметка #{$payment->id} е издадена.")
            ->route("/payments/{$payment->id}")
            ->data([
                'type'       => 'payment_created',
                'payment_id' => $payment->id,
            ])
            ->send();

        // 🔄 Исчисти dashboard cache за тој корисник
        Cache::forget("dashboard_user_{$payment->user_id}");
    }
}
