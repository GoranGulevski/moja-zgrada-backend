<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoolOption extends Model
{
    use HasFactory;

    protected $table = 'pool_options';
    protected $fillable = ['pool_id', 'text'];

    public function pool()
    {
        return $this->belongsTo(Pool::class, 'pool_id');
    }

    public function votes()
    {
        return $this->hasMany(PoolVote::class, 'pool_option_id');
    }
}
