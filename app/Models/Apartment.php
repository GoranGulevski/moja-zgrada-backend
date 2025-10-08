<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Apartment extends Model
{
    protected $fillable = ['building_id','number','floor','area'];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
                    ->withPivot('role_in_apartment')
                    ->withTimestamps();
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function issues()
    {
        return $this->hasMany(Issue::class);
    }
}
