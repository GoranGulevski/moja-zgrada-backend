<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'period' => $this->period,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'due_at' => $this->due_at,
            'payment' => new PaymentResource($this->whenLoaded('payment')),
        ];
    }
}
