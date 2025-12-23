<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    /**
     * Масовно доделливи полиња
     */
    protected $fillable = [
        'payment_id',
        'file_path',
        'number',
    ];

    /**
     * 🔗 Секој invoice припаѓа на едно payment
     */
    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * 🔗 Брз пристап до user преку payment (Invoice → Payment → User)
     */
    public function user()
    {
        return $this->hasOneThrough(
            User::class,        // крајна релација
            Payment::class,     // посредничка табела
            'id',               // локален клуч во payments (payment.id)
            'id',               // локален клуч во users (user.id)
            'payment_id',       // странски клуч во invoices
            'user_id'           // странски клуч во payments
        );
    }

    /**
     * 🧾 Враќа целосен системски path до PDF фајлот (ако постои)
     */
    public function getFullPathAttribute()
    {
        return storage_path('app/' . $this->file_path);
    }

    /**
     * 💡 Проверува дали фактурата постои физички во storage
     */
    public function existsInStorage(): bool
    {
        return file_exists($this->getFullPathAttribute());
    }
}
