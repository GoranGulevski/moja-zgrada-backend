<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ForumPost extends Model
{
    use HasFactory;

    protected $table = 'forum_posts';

    protected $fillable = [
        'title',
        'content',
        'status',      // 'open' | 'closed'
        'user_id',
        'building_id', // ќе биде игнорирано ако колоната не постои, но е корисно ако ја додадеш подоцна
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function comments()
    {
        return $this->hasMany(ForumComment::class, 'forum_post_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Филтер по статус: open / closed / all
     */
    public function scopeStatus($q, ?string $status)
    {
        if (in_array($status, ['open', 'closed'], true)) {
            $q->where('status', $status);
        }

        return $q;
    }

    /**
     * Full-text search по title + content
     */
    public function scopeSearch($q, ?string $search)
    {
        if ($search) {
            $q->where(function ($qq) use ($search) {
                $qq->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        return $q;
    }
}
