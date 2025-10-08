<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'status',
        'priority',
    ];

    // 🔗 Кој го креирал проблемот
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 🔗 Коментари
    public function comments()
    {
        return $this->hasMany(IssueComment::class);
    }

    // 🔗 Медија (слики, видеа)
    public function media()
    {
        return $this->hasMany(IssueMedia::class);
    }
}
