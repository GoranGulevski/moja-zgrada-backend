<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    protected $fillable = ['name','address'];

    public function apartments()
    {
        return $this->hasMany(Apartment::class);
    }

    public function issues()
    {
        return $this->hasMany(Issue::class);
    }

    public function polls()
    {
        return $this->hasMany(Poll::class);
    }

    public function forumTopics()
    {
        return $this->hasMany(ForumTopic::class);
    }
}
