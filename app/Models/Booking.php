<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    public const BOOKING_TYPES = [
        'lab_only' => 'Hanya Pinjam Lab',
        'item_only' => 'Hanya Pinjam Barang',
        'both' => 'Pinjam Lab & Barang',
    ];

    public const ACTIVITY_CATEGORIES = [
        'seminar_proposal' => 'Seminar Proposal',
        'seminar_hasil' => 'Seminar Hasil',
        'pengerjaan_tugas' => 'Pengerjaan Tugas',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'user_id',
        'laboratory_id',
        'booking_type',
        'start_time',
        'end_time',
        'status',
        'purpose',
        'activity_category',
        'equipment_checklist',
        'attachment_path',
        'attachment_name',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'equipment_checklist' => 'array',
    ];

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function getBookingTypeLabelAttribute(): string
    {
        return self::BOOKING_TYPES[$this->booking_type ?? 'both'] ?? 'Pinjam Lab & Barang';
    }

    public function usesLabRoom(): bool
    {
        return in_array($this->booking_type ?? 'both', ['lab_only', 'both'], true);
    }

    public function getActivityCategoryLabelAttribute(): ?string
    {
        if (! $this->activity_category) {
            return null;
        }

        return self::ACTIVITY_CATEGORIES[$this->activity_category] ?? $this->activity_category;
    }

    public function hasUnreturnedItems(): bool
    {
        if (in_array($this->status, ['rejected', 'cancelled'], true)) {
            return false;
        }

        return $this->items->contains(function (BookingItem $item): bool {
            return $item->remainingQuantity() > 0;
        });
    }

    public function isItemsOverdue(): bool
    {
        if (! in_array($this->status, ['approved', 'approved_admin', 'approved_dosen', 'approved_laboran'], true)) {
            return false;
        }

        return $this->end_time !== null
            && $this->end_time->isPast()
            && $this->hasUnreturnedItems();
    }

    public function getItemsReturnSummaryAttribute(): string
    {
        if ($this->items->isEmpty()) {
            return 'Tidak Ada Barang';
        }

        $totalQty = $this->items->sum('quantity');
        $returnedQty = $this->items->sum('returned_quantity');

        if ($returnedQty <= 0) {
            return 'Belum Dikembalikan';
        }

        if ($returnedQty < $totalQty) {
            return 'Kembali Sebagian';
        }

        return 'Sudah Dikembalikan';
    }
}
