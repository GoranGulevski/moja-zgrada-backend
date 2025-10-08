<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Apartment;
use App\Http\Resources\InvoiceResource;

class InvoiceController extends Controller
{
    public function listForApartment($id, Request $request)
    {
        $apartment = Apartment::with('invoices.payment')->findOrFail($id);
        return InvoiceResource::collection($apartment->invoices);
    }
}
