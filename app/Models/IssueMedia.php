<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IssueMedia extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_id',
        'user_id',
        'file_path',
        'mime_type',
    ];

    // ✅ автоматски додава file_url во JSON
    protected $appends = ['file_url'];

    // ✅ враќа целосен URL за frontend
    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path
            ? Storage::disk('public')->url($this->file_path)
            : null;
    }

    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
