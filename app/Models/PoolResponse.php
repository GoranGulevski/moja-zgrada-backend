<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolResponse extends Model
{
    use HasFactory;

    protected $fillable = ['pool_id', 'option_id', 'user_id'];

    public function pool()
    {
        return $this->belongsTo(Pool::class);
    }

    public function option()
    {
        return $this->belongsTo(PoolOption::class, 'option_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
