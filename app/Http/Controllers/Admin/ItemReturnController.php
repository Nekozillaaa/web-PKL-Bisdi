<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\LabItem;
use App\Notifications\BookingStatusUpdatedNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ItemReturnController extends Controller
{
    public function index(Request $request)
    {
        $now = Carbon::now();
        $approvedStatuses = ['approved', 'approved_admin', 'approved_dosen', 'approved_laboran'];

        $query = Booking::with(['user', 'laboratory', 'items.labItem', 'items.receivedBy'])
            ->has('items')
            ->whereNotIn('status', ['rejected', 'cancelled']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim_nip', 'like', "%{$search}%");
                })->orWhere('purpose', 'like', "%{$search}%")
                    ->orWhereHas('items.labItem', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $returnState = $request->input('return_state');
        if ($returnState === 'active') {
            $query->whereIn('status', $approvedStatuses)
                ->whereHas('items', fn ($q) => $q->whereColumn('returned_quantity', '<', 'quantity'));
        } elseif ($returnState === 'overdue') {
            $query->whereIn('status', $approvedStatuses)
                ->where('end_time', '<', $now)
                ->whereHas('items', fn ($q) => $q->whereColumn('returned_quantity', '<', 'quantity'));
        } elseif ($returnState === 'returned') {
            $query->whereDoesntHave('items', fn ($q) => $q->whereColumn('returned_quantity', '<', 'quantity'));
        } elseif ($returnState === 'pending') {
            $query->where('status', 'pending');
        }

        $bookings = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $stats = [
            'active_loans' => Booking::whereIn('status', $approvedStatuses)
                ->whereHas('items', fn ($q) => $q->whereColumn('returned_quantity', '<', 'quantity'))
                ->count(),
            'overdue_loans' => Booking::whereIn('status', $approvedStatuses)
                ->where('end_time', '<', $now)
                ->whereHas('items', fn ($q) => $q->whereColumn('returned_quantity', '<', 'quantity'))
                ->count(),
            'returned_today' => BookingItem::whereDate('returned_at', Carbon::today())->count(),
            'issue_count' => BookingItem::whereIn('return_condition', ['slightly_damaged', 'damaged', 'lost'])->count(),
        ];

        return view('admin.returns.index', compact('bookings', 'stats', 'returnState'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'laboratory', 'items.labItem', 'items.receivedBy', 'auditLogs.user']);

        return view('admin.returns.show', compact('booking'));
    }

    public function store(Request $request, Booking $booking)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.return_qty' => 'required|integer|min:0',
            'items.*.return_condition' => 'nullable|in:good,slightly_damaged,damaged,lost',
            'items.*.return_notes' => 'nullable|string|max:500',
            'complete_booking' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            $booking = Booking::with(['items.labItem', 'user'])->where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (in_array($booking->status, ['pending', 'rejected', 'cancelled'], true)) {
                DB::rollBack();

                return back()->withErrors([
                    'error' => 'Pengembalian hanya dapat dicatat untuk peminjaman yang sudah disetujui.',
                ]);
            }

            $inputItems = $request->input('items', []);
            $totalReturnedNow = 0;
            $summaryParts = [];

            foreach ($booking->items as $bookingItem) {
                $itemInput = $inputItems[$bookingItem->id] ?? null;
                if (! $itemInput) {
                    continue;
                }

                $returnQty = (int) ($itemInput['return_qty'] ?? 0);
                $remaining = $bookingItem->remainingQuantity();

                if ($returnQty > $remaining) {
                    DB::rollBack();
                    $itemName = $bookingItem->labItem->name ?? 'Barang';

                    return back()->withInput()->withErrors([
                        'error' => "Jumlah pengembalian untuk '{$itemName}' ({$returnQty}) melebihi sisa yang belum dikembalikan ({$remaining} unit).",
                    ]);
                }

                if ($returnQty <= 0) {
                    continue;
                }

                $condition = $itemInput['return_condition'] ?? 'good';
                $notes = $itemInput['return_notes'] ?? null;

                $bookingItem->returned_quantity = (int) $bookingItem->returned_quantity + $returnQty;
                $bookingItem->return_status = $bookingItem->returned_quantity >= $bookingItem->quantity ? 'returned' : 'partial';
                $bookingItem->returned_at = Carbon::now();
                $bookingItem->return_condition = $condition;
                $bookingItem->return_notes = $notes;
                $bookingItem->received_by = Auth::id();
                $bookingItem->save();

                // Pulihkan stok barang tersedia (kecuali jika barang hilang)
                if ($condition !== 'lost') {
                    $labItem = LabItem::where('id', $bookingItem->lab_item_id)->lockForUpdate()->first();
                    if ($labItem) {
                        $labItem->available_quantity = min($labItem->total_quantity, $labItem->available_quantity + $returnQty);
                        $labItem->save();
                    }
                }

                $conditionLabel = BookingItem::RETURN_CONDITIONS[$condition] ?? $condition;
                $itemName = $bookingItem->labItem->name ?? 'Barang';
                $summaryParts[] = "{$itemName}: {$returnQty} unit ({$conditionLabel})";
                $totalReturnedNow += $returnQty;
            }

            if ($totalReturnedNow === 0) {
                DB::rollBack();

                return back()->withInput()->withErrors([
                    'error' => 'Masukkan minimal 1 unit barang untuk dicatat pengembaliannya.',
                ]);
            }

            $oldStatus = $booking->status;
            $booking->load('items');

            if ($request->boolean('complete_booking') && ! $booking->hasUnreturnedItems() && $booking->status !== 'completed') {
                $booking->status = 'completed';
                $booking->save();
            }

            $auditNote = 'Pencatatan pengembalian barang oleh '.Auth::user()->name.': '.implode(', ', $summaryParts);

            AuditLog::create([
                'booking_id' => $booking->id,
                'user_id' => Auth::id(),
                'action' => 'items_returned',
                'status_from' => $oldStatus,
                'status_to' => $booking->status,
                'notes' => $auditNote,
            ]);

            DB::commit();

            if ($booking->user && $oldStatus !== $booking->status) {
                $booking->user->notify(new BookingStatusUpdatedNotification($booking, Auth::user(), $auditNote));
            }

            return redirect()->route('admin.returns.show', $booking->id)
                ->with('success', "Pengembalian {$totalReturnedNow} unit barang berhasil dicatat.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => 'Gagal mencatat pengembalian: '.$e->getMessage()]);
        }
    }
}
