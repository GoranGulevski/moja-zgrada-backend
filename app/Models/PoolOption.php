<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolOption extends Model
{
    use HasFactory;

    protected $fillable = ['pool_id', 'text'];

    public function pool()
    {
        return $this->belongsTo(Pool::class);
    }

    public function responses()
    {
        return $this->hasMany(PoolResponse::class, 'option_id');
    }
}
