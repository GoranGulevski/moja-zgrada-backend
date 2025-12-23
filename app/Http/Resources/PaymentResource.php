<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class PaymentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'          => (string) $this->id,
            'month'       => $this->due_date 
                                ? Carbon::parse($this->due_date)->format('F Y')
                                : null,
            'amount'      => (int) $this->amount,
            'description' => $this->description,
            'date'        => $this->issued_at 
                                ? Carbon::parse($this->issued_at)->toDateString()
                                : $this->created_at->toDateString(),
            'dueDate'     => $this->due_date 
                                ? Carbon::parse($this->due_date)->toDateString()
                                : null,
            'status'      => $this->status === 'paid' ? 'paid' : 'unpaid',
            'type'        => $this->type ?? 'maintenance',
        ];
    }
}
