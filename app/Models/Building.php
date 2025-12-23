<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    protected $fillable = ['name', 'address'];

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

    /**
     * 🏢 Сите корисници (станари) во оваа зграда преку станови (apartments)
     */
    public function users()
    {
        return $this->hasManyThrough(
            User::class,
            Apartment::class,
            'building_id',  // foreign key на apartments кон buildings
            'apartment_id', // foreign key на users кон apartments
            'id',           // local key на buildings
            'id'            // local key на apartments
        );
    }
}
