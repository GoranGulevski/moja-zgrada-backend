<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssueMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_id',
        'file_path',
        'mime_type',
        'user_id',
    ];

    // 🔗 Припаѓа на проблем
    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

    // 🔗 Корисник што ја прикачил сликата
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
