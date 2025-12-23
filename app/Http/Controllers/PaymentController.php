<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\InvoiceService;
use App\Services\PushService;

class PaymentController extends Controller
{
    /**
     * 📋 Листа на сите плаќања за најавениот корисник
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $payments = Payment::query()
            ->with(['invoice', 'apartment:id,number,area'])
            ->where('user_id', $user->id)
            ->orderByDesc('issued_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payments,
        ], 200);
    }

    /**
     * 📄 Детали за одредено плаќање
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $payment = Payment::with(['invoice', 'apartment:id,number,area'])->findOrFail($id);

        if ($user->hasRole('resident') && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $payment,
        ], 200);
    }

    /**
     * 💳 Изврши плаќање + генерирај фактура + PUSH известување
     */
    public function pay(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $payment = Payment::with(['invoice', 'apartment'])->findOrFail($id);

        // ❌ Забрана станар да плаќа туѓа сметка
        if ($user->hasRole('resident') && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // ❌ Веќе платено
        if ($payment->status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Оваа фактура е веќе платена.',
                'data'    => $payment,
            ], 409);
        }

        try {
            DB::beginTransaction();

            // 1️⃣ Означи ги сите сметки за истиот стан + месец како платени
            Payment::where('apartment_id', $payment->apartment_id)
                ->where('month', $payment->month)
                ->update([
                    'status'  => 'paid',
                    'paid_at' => now(),
                ]);

            // 2️⃣ Генерирај број на фактура
            $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad($payment->id, 4, '0', STR_PAD_LEFT);

            Storage::disk('public')->makeDirectory('invoices');

            // 3️⃣ Генерирај PDF фактура
            $pdf = Pdf::loadView('invoices.payment', [
                'payment'       => $payment,
                'invoiceNumber' => $invoiceNumber,
                'user'          => $user,
            ]);

            $filePath = "invoices/invoice_{$payment->id}.pdf";
            Storage::disk('public')->put($filePath, $pdf->output());

            // 4️⃣ Save invoice
            $invoice = Invoice::updateOrCreate(
                ['payment_id' => $payment->id],
                ['file_path' => $filePath, 'number' => $invoiceNumber]
            );

            DB::commit();

            // 5️⃣ Исчисти кеш за dashboard
            $userIds = Payment::where('apartment_id', $payment->apartment_id)
                ->pluck('user_id')
                ->unique();

            foreach ($userIds as $uid) {
                Cache::forget("dashboard_user_{$uid}");
            }

            /**
             * -----------------------------------------------------
             * 🔥 PUSH → До сите во станот дека сметката е платена
             * -----------------------------------------------------
             */
            $recipientIds = $userIds->toArray();

            if (!empty($recipientIds)) {
                PushService::make()
                    ->toUsers($recipientIds)
                    ->title("💳 Сметката е платена")
                    ->body("Сметката за {$payment->month} е успешно платена.")
                    ->route("/payments/{$payment->id}")
                    ->data([
                        'type'        => 'payment_paid',
                        'payment_id'  => $payment->id,
                        'month'       => $payment->month,
                    ])
                    ->send();
            }

            return response()->json([
                'success' => true,
                'message' => '✅ Плаќањето е успешно.',
                'payment' => $payment->fresh(['invoice', 'apartment:id,number,area']),
                'invoice' => $invoice,
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('❌ PaymentController@pay failed', [
                'payment_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Настана грешка при плаќањето.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 📥 Download Invoice PDF
     */
    public function downloadInvoice(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $payment = Payment::with('invoice')->findOrFail($id);

        if ($user->hasRole('resident') && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            InvoiceService::ensure($payment);
        } catch (\Throwable $e) {
            Log::error('❌ InvoiceService PDF generation failed', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Неуспешно генерирање на фактура.'], 500);
        }

        $path = InvoiceService::pathFor($payment);

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download(
                $path,
                basename($path),
                ['Content-Type' => 'application/pdf']
            );
        }

        return response()->json(['message' => 'Фактурата не е пронајдена.'], 404);
    }
}
