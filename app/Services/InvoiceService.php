<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Payment;

class InvoiceService
{
    /**
     * 📁 Локација на PDF фајлот за дадено плаќање
     */
    public static function pathFor(Payment $payment): string
    {
        return "invoices/invoice_{$payment->id}.pdf";
    }

    /**
     * 🔍 Проверка дали PDF веќе постои
     */
    public static function exists(Payment $payment): bool
    {
        return Storage::disk('public')->exists(self::pathFor($payment));
    }

    /**
     * 🧾 Генерира PDF за дадено плаќање
     */
    public static function generate(Payment $payment): void
    {
        // 🚫 Не генерирај PDF при сејдинг (migrate, db:seed итн.)
        if (app()->runningInConsole()) {
            return;
        }

        // 👉 Ова е Blade view што ќе го користиш за PDF (може да се менува)
        $pdf = Pdf::loadView('invoices.show', ['payment' => $payment]);

        // 💾 Снимај го во storage
        Storage::disk('public')->put(self::pathFor($payment), $pdf->output());
    }

    /**
     * ⚡ Генерира PDF само ако не постои (lazy cache)
     */
    public static function ensure(Payment $payment): void
    {
        if (!self::exists($payment)) {
            self::generate($payment);
        }
    }
}
