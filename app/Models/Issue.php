<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'user_id',
        'building_id',
        'apartment_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ✅ Default status = open (ако не е поставен)
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->status) {
                $model->status = 'open';
            }
        });
    }

    // ─────────────────────────────
    // ✅ RELATIONS
    // ─────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(IssueComment::class)->latest();
    }

    public function media()
    {
        return $this->hasMany(IssueMedia::class)->latest();
    }

    // ─────────────────────────────
    // ✅ Query scopes
    // ─────────────────────────────

    // Не auto-load по default; ќе користиме with()/withCount() селективно
    protected $with = [];

    // Корисен scope за филтрирање по зграда
    public function scopeForBuilding($query, $buildingId)
    {
        return $query->where('building_id', $buildingId);
    }
}
