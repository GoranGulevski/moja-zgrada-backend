<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pool extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'user_id',
        'building_id',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'date',
    ];

    // ------------------------------------------------------------
    //  RELATIONSHIPS
    // ------------------------------------------------------------

    /**
     * ✔️ Кој админ го креирал гласањето
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * ✔️ ЗГРАДАТА НА ГЛАСАЊЕТО (Ова недостигаше и го кршеше PushService)
     */
    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * ✔️ Опции на гласањето
     */
    public function options()
    {
        return $this->hasMany(PoolOption::class);
    }

    /**
     * ✔️ Гласови
     */
    public function votes()
    {
        return $this->hasMany(PoolVote::class);
    }

    /**
     * ✔️ Дали е затворено?
     */
    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    /**
     * ✔ Автоматско затворање според expires_at
     */
    public function checkIfShouldAutoClose(): bool
    {
        if ($this->isClosed()) {
            return false;
        }

        if ($this->expires_at && now()->greaterThan($this->expires_at)) {
            $this->update(['status' => 'closed']);
            return true;
        }

        return false;
    }
}
