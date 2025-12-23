<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PushLog extends Model
{
    use HasFactory;

    protected $table = 'push_logs';

    protected $fillable = [
        'title',
        'body',
        'target_type',
        'building_id',
        'user_id',
        'user_ids',
        'targets',
        'route',
        'data',
        'meta',
        'sent_count',
        'failed_count',
        'created_by',
    ];

    protected $casts = [
        'user_ids'    => 'array',
        'targets'     => 'array',
        'data'        => 'array',
        'meta'        => 'array',
        'sent_count'  => 'integer',
        'failed_count'=> 'integer',
    ];

    // 👤 Админ кој ја испратил
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // 🏢 (опционално) ако имаш Building модел
    public function building()
    {
        return $this->belongsTo(Building::class, 'building_id');
    }

    // 👤 (опционално) user за "Specific user"
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
