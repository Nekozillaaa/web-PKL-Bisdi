<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\LabItem;
use App\Models\Laboratory;
use App\Models\User;
use App\Notifications\BookingStatusUpdatedNotification;
use App\Notifications\NewBookingRequestNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Booking::with(['laboratory', 'user', 'items']);

        if ($user->role === 'mahasiswa') {
            $query->where('user_id', $user->id);
        } else {
            // Admin: apply filters
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('booking_type')) {
                $query->where('booking_type', $request->booking_type);
            }

            if ($request->filled('activity_category')) {
                $query->where('activity_category', $request->activity_category);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereHas('user', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nim_nip', 'like', "%{$search}%");
                    })->orWhere('purpose', 'like', "%{$search}%");
                });
            }

            if ($request->filled('date_from')) {
                $query->whereDate('start_time', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('start_time', '<=', $request->date_to);
            }
        }

        $bookings = $query->latest()->get();
        $categories = Booking::ACTIVITY_CATEGORIES;
        $bookingTypes = Booking::BOOKING_TYPES;

        return view('dashboard', compact('bookings', 'categories', 'bookingTypes'));
    }

    public function create()
    {
        $lab = Laboratory::where('is_active', true)->first();
        $items = LabItem::where('is_active', true)->get();
        $categories = Booking::ACTIVITY_CATEGORIES;
        $bookingTypes = Booking::BOOKING_TYPES;

        return view('bookings.create', compact('lab', 'items', 'categories', 'bookingTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'booking_type' => 'sometimes|required|in:'.implode(',', array_keys(Booking::BOOKING_TYPES)),
            'start_time' => 'required|date|after_or_equal:today',
            'end_time' => 'required|date|after:start_time',
            'activity_category' => 'sometimes|required|in:'.implode(',', array_keys(Booking::ACTIVITY_CATEGORIES)),
            'purpose' => 'required|string',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,jpg,jpeg,png|max:10240',
            'items' => 'nullable|array',
            'items.*' => 'nullable|integer|min:0',
        ]);

        $bookingType = $request->input('booking_type', 'both');
        $needsLabRoom = in_array($bookingType, ['lab_only', 'both'], true);
        $rawItems = $bookingType === 'lab_only' ? [] : $request->input('items', []);
        $selectedItems = array_filter($rawItems, fn ($qty) => (int) $qty > 0);

        if ($bookingType === 'item_only' && empty($selectedItems)) {
            return back()->withInput()->withErrors([
                'error' => 'Input Tidak Valid: Untuk peminjaman barang saja, silakan pilih minimal 1 perangkat/barang lab.',
            ]);
        }

        if ($request->has('booking_type') && $bookingType === 'both' && empty($selectedItems)) {
            return back()->withInput()->withErrors([
                'error' => 'Input Tidak Valid: Untuk peminjaman lab & barang, silakan pilih minimal 1 perangkat/barang lab atau pilih opsi "Hanya Pinjam Lab".',
            ]);
        }

        $lab = Laboratory::where('is_active', true)->firstOrFail();

        try {
            DB::beginTransaction();

            $labLocked = Laboratory::where('id', $lab->id)->lockForUpdate()->firstOrFail();

            // 1. Validasi jadwal ruangan lab hanya jika peminjaman membutuhkan ruangan lab (lab_only / both)
            if ($needsLabRoom) {
                $overlap = Booking::where('laboratory_id', $labLocked->id)
                    ->whereIn('status', ['pending', 'approved_admin', 'approved', 'approved_dosen', 'approved_laboran'])
                    ->whereIn('booking_type', ['lab_only', 'both'])
                    ->where(function ($query) use ($request) {
                        $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                            ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                            ->orWhere(function ($q) use ($request) {
                                $q->where('start_time', '<=', $request->start_time)
                                    ->where('end_time', '>=', $request->end_time);
                            });
                    })
                    ->first();

                if ($overlap) {
                    DB::rollBack();

                    $existingStart = Carbon::parse($overlap->start_time)->format('d M Y, H:i');
                    $existingEnd = Carbon::parse($overlap->end_time)->format('H:i');

                    return back()->withInput()->withErrors([
                        'error' => "Input Tidak Valid: Jadwal peminjaman bentrok! Laboratorium sedang digunakan atau sudah dipesan pada {$existingStart} - {$existingEnd} oleh {$overlap->user->name}. Silakan pilih waktu lain.",
                    ]);
                }
            }

            // 2. Validasi ketersediaan dan bentrok peminjaman perangkat laboratorium
            $now = Carbon::now();

            foreach ($selectedItems as $itemId => $requestedQty) {
                $labItem = LabItem::where('id', $itemId)->where('is_active', true)->lockForUpdate()->first();

                if (! $labItem) {
                    DB::rollBack();

                    return back()->withInput()->withErrors([
                        'error' => "Input Tidak Valid: Perangkat dengan ID #{$itemId} tidak ditemukan atau sedang tidak aktif.",
                    ]);
                }

                if ($requestedQty > $labItem->total_quantity) {
                    DB::rollBack();

                    return back()->withInput()->withErrors([
                        'error' => "Input Tidak Valid: Jumlah pinjam untuk perangkat '{$labItem->name}' melebihi kapasitas total ({$labItem->total_quantity} unit).",
                    ]);
                }

                // Cek kuota perangkat yang sedang dipinjam (bentrok jadwal ATAU masih belum dikembalikan melewati jadwal selesai)
                $usedUnits = (int) BookingItem::where('lab_item_id', $itemId)
                    ->whereRaw('quantity > returned_quantity')
                    ->whereHas('booking', function ($q) use ($request, $now) {
                        $q->whereIn('status', ['pending', 'approved_admin', 'approved', 'approved_dosen', 'approved_laboran'])
                            ->where(function ($timeScope) use ($request, $now) {
                                $timeScope->where(function ($query) use ($request) {
                                    $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                                        ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                                        ->orWhere(function ($sub) use ($request) {
                                            $sub->where('start_time', '<=', $request->start_time)
                                                ->where('end_time', '>=', $request->end_time);
                                        });
                                })->orWhere(function ($overdue) use ($now) {
                                    $overdue->whereIn('status', ['approved_admin', 'approved', 'approved_dosen', 'approved_laboran'])
                                        ->where('end_time', '<', $now);
                                });
                            });
                    })
                    ->selectRaw('COALESCE(SUM(quantity - returned_quantity), 0) as unreturned')
                    ->value('unreturned');

                $remainingAvailable = $labItem->total_quantity - $usedUnits;

                if ($requestedQty > $remainingAvailable) {
                    DB::rollBack();

                    $info = $remainingAvailable <= 0
                        ? 'sedang digunakan atau kuota penuh'
                        : "hanya tersisa {$remainingAvailable} unit";

                    return back()->withInput()->withErrors([
                        'error' => "Input Tidak Valid: Perangkat '{$labItem->name}' {$info} untuk jadwal yang Anda pilih (diminta {$requestedQty} unit).",
                    ]);
                }
            }

            $attachmentPath = null;
            $attachmentName = null;

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $attachmentName = $file->getClientOriginalName();
                $attachmentPath = $file->store('booking-attachments', 'public');
            }

            $booking = Booking::create([
                'user_id' => Auth::id(),
                'laboratory_id' => $labLocked->id,
                'booking_type' => $bookingType,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'purpose' => $request->purpose,
                'activity_category' => $request->input('activity_category'),
                'status' => 'pending',
                'equipment_checklist' => ['komputer' => 'baik', 'ac' => 'baik', 'kebersihan' => 'baik'],
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
            ]);

            // Simpan detail item perangkat yang dipinjam
            foreach ($selectedItems as $itemId => $requestedQty) {
                BookingItem::create([
                    'booking_id' => $booking->id,
                    'lab_item_id' => $itemId,
                    'quantity' => (int) $requestedQty,
                    'returned_quantity' => 0,
                    'return_status' => 'borrowed',
                ]);
            }

            AuditLog::create([
                'booking_id' => $booking->id,
                'user_id' => Auth::id(),
                'action' => 'created',
                'status_from' => null,
                'status_to' => 'pending',
                'notes' => 'Pengajuan peminjaman baru oleh '.Auth::user()->name,
            ]);

            DB::commit();

            // Notifikasi ke admin
            $admins = User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new NewBookingRequestNotification($booking));
            }

            return redirect()->route('dashboard')->with('success', 'Peminjaman berhasil diajukan dan menunggu validasi admin.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => 'Terjadi kesalahan sistem: '.$e->getMessage()]);
        }
    }

    public function show(Booking $booking)
    {
        $user = Auth::user();

        // Mahasiswa hanya bisa lihat miliknya sendiri
        if ($user->role === 'mahasiswa' && $booking->user_id !== $user->id) {
            abort(403);
        }

        $booking->load(['laboratory', 'user', 'items.labItem', 'items.receivedBy', 'auditLogs.user']);

        return view('bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,completed',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            abort(403);
        }

        try {
            DB::beginTransaction();

            $booking = Booking::with('items')->where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $booking->status;
            $newStatus = $request->status;

            $approvedStatuses = ['approved', 'approved_admin', 'approved_dosen', 'approved_laboran'];
            $wasApproved = in_array($oldStatus, $approvedStatuses, true);
            $willBeApproved = in_array($newStatus, $approvedStatuses, true);

            // Saat disetujui pertama kali, kurangi stok tersedia pada LabItem
            if (! $wasApproved && $willBeApproved) {
                foreach ($booking->items as $bookingItem) {
                    $labItem = LabItem::where('id', $bookingItem->lab_item_id)->lockForUpdate()->first();
                    if ($labItem) {
                        $unreturned = $bookingItem->remainingQuantity();
                        $labItem->available_quantity = max(0, $labItem->available_quantity - $unreturned);
                        $labItem->save();
                    }
                }
            }

            // Jika sebelumnya disetujui lalu ditolak, kembalikan stok yang belum dikembalikan
            if ($wasApproved && $newStatus === 'rejected') {
                foreach ($booking->items as $bookingItem) {
                    $labItem = LabItem::where('id', $bookingItem->lab_item_id)->lockForUpdate()->first();
                    if ($labItem) {
                        $unreturned = $bookingItem->remainingQuantity();
                        $labItem->available_quantity = min($labItem->total_quantity, $labItem->available_quantity + $unreturned);
                        $labItem->save();
                    }
                }
            }

            $booking->status = $newStatus;
            $booking->save();

            AuditLog::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'action' => 'status_updated',
                'status_from' => $oldStatus,
                'status_to' => $newStatus,
                'notes' => $request->notes ?? 'Status diupdate oleh '.$user->name,
            ]);

            DB::commit();

            if ($booking->user) {
                $booking->user->notify(new BookingStatusUpdatedNotification($booking, $user, $request->notes));
            }

            return back()->with('success', 'Status peminjaman berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal memperbarui status.']);
        }
    }

    public function downloadAttachment(Booking $booking)
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa' && $booking->user_id !== $user->id) {
            abort(403);
        }

        if (! $booking->attachment_path || ! Storage::disk('public')->exists($booking->attachment_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('public')->download($booking->attachment_path, $booking->attachment_name);
    }

    public function viewAttachment(Booking $booking)
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa' && $booking->user_id !== $user->id) {
            abort(403);
        }

        if (! $booking->attachment_path || ! Storage::disk('public')->exists($booking->attachment_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($booking->attachment_path);
        $ext = strtolower(pathinfo($booking->attachment_name ?? '', PATHINFO_EXTENSION));

        $mimeTypes = [
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'txt' => 'text/plain',
        ];
        $mime = $mimeTypes[$ext] ?? 'application/pdf';

        if (file_exists($fullPath)) {
            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.($booking->attachment_name ?? 'lampiran').'"',
            ]);
        }

        return Storage::disk('public')->response($booking->attachment_path, $booking->attachment_name, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.($booking->attachment_name ?? 'lampiran').'"',
        ], 'inline');
    }
}
