<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssueComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_id',
        'user_id',
        'body',
    ];

    // 🔗 Припаѓа на проблем
    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

    // 🔗 Корисник што го напишал коментарот
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
