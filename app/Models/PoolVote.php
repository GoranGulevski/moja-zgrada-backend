<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolVote extends Model
{
    use HasFactory;

    protected $table = 'pool_votes';
    protected $fillable = ['pool_id', 'pool_option_id', 'user_id'];

    public function pool()
    {
        return $this->belongsTo(Pool::class, 'pool_id');
    }

    public function option()
    {
        return $this->belongsTo(PoolOption::class, 'pool_option_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
