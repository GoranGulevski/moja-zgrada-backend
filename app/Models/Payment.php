<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'description',
        'status',     // 'Paid' | 'Unpaid'
        'issued_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}