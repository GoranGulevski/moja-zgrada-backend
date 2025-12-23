<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Apartment extends Model
{
    use HasFactory;

    protected $fillable = [
        'building_id',
        'number',
        'floor',
        'area',
    ];

    /**
     * 🏢 Припаѓа на зграда
     */
    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * 👥 Поврзани корисници (многу-на-многу)
     * Пример: сопственик + членови на семејство + станари.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'apartment_user')
            ->withPivot('role_in_apartment') // "owner", "tenant", "member", итн.
            ->withTimestamps();
    }

    /**
     * 👤 Главен корисник (сопственик или првиот поврзан user)
     * Ова не е релација, туку accessor што враќа User модел или null.
     */
    public function getPrimaryUserAttribute()
    {
        // Прво пробај да најдеш user со role_in_apartment = 'owner'
        $owner = $this->users->firstWhere('pivot.role_in_apartment', 'owner');

        // Ако нема сопственик, земи го првиот корисник
        return $owner ?? $this->users->first();
    }

    /**
     * 📄 Поврзани фактури
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * 🧾 Пријавени проблеми (Issues)
     */
    public function issues()
    {
        return $this->hasMany(Issue::class);
    }
}
