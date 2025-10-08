<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        // враќа сите плаќања на тековниот корисник
        $payments = Payment::where('user_id', $request->user()->id)->get();
        return response()->json($payments);
    }

    public function show($id)
    {
        $payment = Payment::findOrFail($id);
        return response()->json($payment);
    }

    public function downloadInvoice($id)
    {
        $payment = Payment::findOrFail($id);

        // проверка дали корисникот има право на пристап
        if ($payment->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // генерираме PDF со DomPDF (без да го чуваме во storage)
        $pdf = Pdf::loadView('invoices.payment', compact('payment'));

        // врати го како download
        return $pdf->download("invoice_{$payment->id}.pdf");
    }

    public function pay($id)
    {
        $payment = Payment::findOrFail($id);
        $payment->status = 'Paid';
        $payment->save();

        return response()->json([
            'success' => true,
            'message' => 'Сметката е успешно платена!',
            'payment' => $payment
        ]);
    }
}
