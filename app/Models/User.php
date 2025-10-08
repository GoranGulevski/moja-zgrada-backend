<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar',
        'apartment_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Еден user може да припаѓа на еден apartment преку users.apartment_id
     */
    public function apartment()
    {
        return $this->belongsTo(Apartment::class, 'apartment_id');
    }

    /**
     * Ако сакаш user ↔ apartments да биде many-to-many (со pivot role_in_apartment)
     */
    public function apartments()
    {
        return $this->belongsToMany(Apartment::class)
                    ->withPivot('role_in_apartment')
                    ->withTimestamps();
    }

    public function issues()
    {
        return $this->hasMany(Issue::class, 'created_by');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function forumPosts()
    {
        return $this->hasMany(ForumPost::class);
    }

    public function forumTopics()
    {
        return $this->hasMany(ForumTopic::class, 'created_by');
    }

    public function pollVotes()
    {
        return $this->hasMany(PollVote::class);
    }
}
