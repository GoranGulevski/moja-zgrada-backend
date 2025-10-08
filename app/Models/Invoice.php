<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = ['apartment_id','period','amount','currency','status','due_at'];

    public function apartment()
    {
        return $this->belongsTo(Apartment::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
