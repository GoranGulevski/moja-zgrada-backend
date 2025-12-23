<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Payment extends Model
{
    use HasFactory;

    // ────────────────────────────────
    // 🧾 Масовно доделливи полиња
    // ────────────────────────────────
    protected $fillable = [
        'user_id',
        'apartment_id',
        'month',
        'base_amount',
        'price_per_m2',
        'total_amount',
        'description',
        'status',      // 'paid' | 'unpaid' | 'pending'
        'type',        // 'maintenance', 'utility', 'repair', итн.
        'issued_at',
        'paid_at',
    ];

    // ────────────────────────────────
    // 📘 Константи за типови на плаќања
    // ────────────────────────────────
    public const TYPES = [
        'maintenance' => 'Месечни трошоци',
        'utility'     => 'Комуналии',
        'repair'      => 'Ремонт / Поправки',
    ];

    // ────────────────────────────────
    // 🧮 Кастови
    // ────────────────────────────────
    protected $casts = [
        'issued_at'    => 'datetime',
        'paid_at'      => 'datetime',
        'base_amount'  => 'decimal:2',
        'price_per_m2' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // ────────────────────────────────
    // 🔗 Релации
    // ────────────────────────────────

    /** Секое плаќање припаѓа на еден корисник (станар) */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    /** Секое плаќање припаѓа на еден стан */
    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class)->withDefault();
    }

    /** Секое плаќање може да има една фактура */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    // ────────────────────────────────
    // ⚙️ Utility методи
    // ────────────────────────────────

    /** Дали плаќањето е платено */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Дали плаќањето е неплатено */
    public function isUnpaid(): bool
    {
        return $this->status === 'unpaid';
    }

    /** Форматиран износ со две децимали */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->total_amount ?? 0, 2, '.', ',');
    }

    /** Брз пристап до бројот на фактурата (ако постои) */
    public function getInvoiceNumberAttribute(): ?string
    {
        return $this->invoice?->number;
    }

    /** Селектор за корисник */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /** Обележи како платено */
    public function markAsPaid(): void
    {
        $this->status = 'paid';
        $this->paid_at = now();
        $this->save();
    }

    // ────────────────────────────────
    // ⚙️ Default вредности при креирање + кеш логика
    // ────────────────────────────────
    protected static function booted(): void
    {
        // ✅ Default статус
        static::creating(function (Payment $payment) {
            if (empty($payment->status)) {
                $payment->status = 'unpaid';
            }
        });

        // ✅ Автоматско чистење на dashboard кеш при CRUD промени
        static::created(function (Payment $payment) {
            if ($payment->user_id) {
                Cache::forget("dashboard_user_{$payment->user_id}");
            }
        });

        static::updated(function (Payment $payment) {
            if ($payment->user_id) {
                Cache::forget("dashboard_user_{$payment->user_id}");
            }
        });

        static::deleted(function (Payment $payment) {
            if ($payment->user_id) {
                Cache::forget("dashboard_user_{$payment->user_id}");
            }
        });
    }
}
