<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, HasRoles;

    /**
     * Масовно доделливи полиња
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar',
        'apartment_id',
    ];

    /**
     * Скриени полиња при JSON одговор
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * 🏢 Еден user припаѓа на еден стан (apartment)
     */
    public function apartment()
    {
        return $this->belongsTo(Apartment::class, 'apartment_id');
    }

    /**
     * 🏢 Многу-на-многу (user може да припаѓа на повеќе станови)
     */
    public function apartments()
    {
        return $this->belongsToMany(Apartment::class, 'apartment_user')
            ->withPivot('role_in_apartment')
            ->withTimestamps();
    }

    /**
     * ✅ Автоматско полнење на apartment_user pivot табелата
     *    кога креираме или ажурираме User кој има apartment_id
     */
    protected static function booted()
    {
        // При создавање
        static::created(function ($user) {
            if ($user->apartment_id) {
                $user->apartments()->syncWithoutDetaching([
                    $user->apartment_id => ['role_in_apartment' => 'owner'],
                ]);
            }
        });

        // При ажурирање (ако му смениме apartment_id во Admin Panel)
        static::updated(function ($user) {
            if ($user->isDirty('apartment_id') && $user->apartment_id) {
                $user->apartments()->syncWithoutDetaching([
                    $user->apartment_id => ['role_in_apartment' => 'owner'],
                ]);
            }
        });
    }

    /**
     * 🧾 Сите плаќања (payments) на овој корисник
     */
    public function payments()
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    /**
     * 📄 Сите фактури (invoices) преку payments
     */
    public function invoices()
    {
        return $this->hasManyThrough(Invoice::class, Payment::class, 'user_id', 'payment_id');
    }

    /**
     * 🧰 Проблеми (issues) што ги креирал овој user
     */
    public function issues()
    {
        return $this->hasMany(Issue::class, 'created_by');
    }

    /**
     * 🔔 Известувања
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * 💬 Форум постови
     */
    public function forumPosts()
    {
        return $this->hasMany(ForumPost::class);
    }

    /**
     * 📚 Форум теми што ги креирал user-от
     */
    public function forumTopics()
    {
        return $this->hasMany(ForumTopic::class, 'created_by');
    }

    /**
     * 🗳️ Гласови во анкети
     */
    public function pollVotes()
    {
        return $this->hasMany(PollVote::class);
    }

    public function deviceTokens()
{
    return $this->hasMany(DeviceToken::class);
}
}
