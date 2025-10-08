<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;


Route::get('/payments/{id}/invoice', [PaymentController::class, 'downloadInvoice'])
    ->name('payments.invoice');
