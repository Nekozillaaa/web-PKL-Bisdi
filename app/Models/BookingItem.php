<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    use HasFactory;

    public const RETURN_CONDITIONS = [
        'good' => 'Baik',
        'slightly_damaged' => 'Rusak Ringan',
        'damaged' => 'Rusak Berat',
        'lost' => 'Hilang',
    ];

    public const RETURN_STATUSES = [
        'borrowed' => 'Sedang Dipinjam',
        'partial' => 'Kembali Sebagian',
        'returned' => 'Sudah Dikembalikan',
    ];

    protected $fillable = [
        'booking_id',
        'lab_item_id',
        'quantity',
        'returned_quantity',
        'return_status',
        'returned_at',
        'return_condition',
        'return_notes',
        'received_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'returned_quantity' => 'integer',
        'returned_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function labItem()
    {
        return $this->belongsTo(LabItem::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function remainingQuantity(): int
    {
        return max(0, (int) $this->quantity - (int) $this->returned_quantity);
    }

    public function getReturnStatusLabelAttribute(): string
    {
        return self::RETURN_STATUSES[$this->return_status ?? 'borrowed'] ?? 'Sedang Dipinjam';
    }

    public function getReturnConditionLabelAttribute(): ?string
    {
        if (! $this->return_condition) {
            return null;
        }

        return self::RETURN_CONDITIONS[$this->return_condition] ?? $this->return_condition;
    }
}
