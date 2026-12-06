<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="section-heading">Sirkulasi Pengembalian</p>
                <h2 class="text-2xl font-black text-white leading-tight">
                    Pengembalian <span class="text-gradient">Barang</span> #{{ $booking->id }}
                </h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('bookings.show', $booking->id) }}"
                   class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-eye text-xs"></i> Detail Booking
                </a>
                <a href="{{ route('admin.returns.index') }}"
                   class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-xs"></i> Kembali
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        @if(session('success'))
            <div class="flex items-center gap-3 bg-green-500/10 border border-green-500/20 text-green-400 px-5 py-4 rounded-2xl">
                <i class="fa-solid fa-circle-check text-lg shrink-0"></i>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="flex items-start gap-3 bg-brand-red/10 border border-brand-red/20 text-red-400 px-5 py-4 rounded-2xl">
                <i class="fa-solid fa-circle-exclamation text-lg shrink-0 mt-0.5"></i>
                <ul class="text-sm font-medium space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Info Kartu Peminjaman (Library Card Style) --}}
        <div class="card-dark rounded-2xl border border-white/7 p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Peminjam</p>
                <p class="text-white font-bold">{{ $booking->user->name }}</p>
                <p class="text-xs text-gray-400 font-mono">NPM/NIP: {{ $booking->user->nim_nip ?? '-' }}</p>
                <p class="text-xs text-gray-500">{{ $booking->user->email }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Jadwal & Jatuh Tempo</p>
                <p class="text-xs text-gray-400">Pinjam: <span class="text-white font-semibold">{{ \Carbon\Carbon::parse($booking->start_time)->format('d M Y, H:i') }}</span></p>
                <p class="text-xs text-gray-400 mt-1">Batas Kembali: <span class="font-semibold {{ $booking->isItemsOverdue() ? 'text-red-400' : 'text-white' }}">{{ \Carbon\Carbon::parse($booking->end_time)->format('d M Y, H:i') }}</span></p>
                @if($booking->isItemsOverdue())
                    <span class="inline-flex items-center gap-1 mt-1.5 px-2.5 py-0.5 bg-red-500/15 border border-red-500/30 text-red-400 text-[10px] font-bold rounded-full">
                        <i class="fa-solid fa-triangle-exclamation"></i> Terlambat {{ \Carbon\Carbon::parse($booking->end_time)->diffForHumans(['parts' => 2]) }}
                    </span>
                @endif
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Kategori & Tujuan</p>
                @if($booking->activity_category_label)
                    <span class="inline-block px-2.5 py-0.5 mb-1.5 bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-[11px] font-bold rounded-full">
                        {{ $booking->activity_category_label }}
                    </span>
                @endif
                <p class="text-xs text-gray-300 leading-relaxed">{{ $booking->purpose }}</p>
            </div>
        </div>

        {{-- Form Pencatatan Pengembalian --}}
        <div class="card-dark rounded-2xl border border-white/7 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/5 bg-premium-gray/30 flex items-center justify-between">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-clipboard-list text-brand-orange"></i>
                    Formulir Pencatatan Pengembalian Barang
                </h3>
                <span class="px-3 py-1 bg-white/5 border border-white/10 text-gray-300 text-xs font-bold rounded-full">
                    {{ $booking->items_return_summary }}
                </span>
            </div>

            @if($booking->items->isEmpty())
                <div class="p-10 text-center text-gray-500 text-sm">
                    Peminjaman ini tidak memiliki daftar barang perangkat lab.
                </div>
            @elseif(! $booking->hasUnreturnedItems())
                <div class="p-6 space-y-4">
                    <div class="flex items-center gap-3 bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-xl text-sm font-medium">
                        <i class="fa-solid fa-circle-check"></i>
                        Seluruh barang pada peminjaman ini telah tercatat dikembalikan.
                    </div>
                    <div class="divide-y divide-white/5">
                        @foreach($booking->items as $bItem)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <p class="text-white font-semibold text-sm">{{ $bItem->labItem->name ?? 'Barang' }} <span class="text-xs font-mono text-gray-500">({{ $bItem->labItem->code ?? '-' }})</span></p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    Kondisi: <strong class="text-white">{{ $bItem->return_condition_label ?? 'Baik' }}</strong>
                                    @if($bItem->return_notes) · {{ $bItem->return_notes }} @endif
                                </p>
                            </div>
                            <div class="text-xs text-right">
                                <span class="px-2.5 py-1 bg-green-500/10 border border-green-500/20 text-green-400 font-bold rounded-full">
                                    {{ $bItem->returned_quantity }}/{{ $bItem->quantity }} unit kembali
                                </span>
                                @if($bItem->returned_at)
                                <p class="text-gray-500 mt-1">
                                    {{ $bItem->returned_at->format('d M Y, H:i') }}
                                    @if($bItem->receivedBy) · {{ $bItem->receivedBy->name }} @endif
                                </p>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            @else
                <form action="{{ route('admin.returns.store', $booking->id) }}" method="POST" class="p-6 space-y-6">
                    @csrf

                    <div class="space-y-4">
                        @foreach($booking->items as $bItem)
                        @php
                            $remaining = $bItem->remainingQuantity();
                        @endphp
                        <div class="p-4 rounded-xl border border-white/10 bg-premium-gray/25 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-white/5">
                                <div>
                                    <h4 class="font-bold text-white text-sm">{{ $bItem->labItem->name ?? 'Barang' }}</h4>
                                    <p class="text-xs text-gray-500 font-mono">Kode: {{ $bItem->labItem->code ?? '-' }}</p>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="px-2.5 py-1 bg-white/5 border border-white/10 rounded-lg text-gray-300">
                                        Dipinjam: <strong class="text-white">{{ $bItem->quantity }}</strong>
                                    </span>
                                    <span class="px-2.5 py-1 bg-green-500/10 border border-green-500/20 rounded-lg text-green-400">
                                        Sudah Kembali: <strong>{{ $bItem->returned_quantity }}</strong>
                                    </span>
                                    <span class="px-2.5 py-1 bg-brand-orange/10 border border-brand-orange/20 rounded-lg text-brand-orange">
                                        Sisa: <strong>{{ $remaining }}</strong>
                                    </span>
                                </div>
                            </div>

                            @if($remaining > 0)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="label-dark text-xs">Jumlah Dikembalikan Sekarang</label>
                                    <input type="number"
                                           name="items[{{ $bItem->id }}][return_qty]"
                                           min="0"
                                           max="{{ $remaining }}"
                                           value="{{ old('items.'.$bItem->id.'.return_qty', $remaining) }}"
                                           class="input-dark text-sm" required>
                                    <p class="text-[11px] text-gray-500 mt-1">Maksimal {{ $remaining }} unit (isi 0 jika belum kembali)</p>
                                </div>
                                <div>
                                    <label class="label-dark text-xs">Kondisi Barang Saat Kembali</label>
                                    <select name="items[{{ $bItem->id }}][return_condition]" class="input-dark text-sm">
                                        @foreach(\App\Models\BookingItem::RETURN_CONDITIONS as $condKey => $condLabel)
                                            <option value="{{ $condKey }}" {{ old('items.'.$bItem->id.'.return_condition', 'good') === $condKey ? 'selected' : '' }}>
                                                {{ $condLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-[11px] text-gray-500 mt-1">Jika "Hilang", stok tersedia tidak ditambah kembali</p>
                                </div>
                                <div>
                                    <label class="label-dark text-xs">Catatan Petugas (Opsional)</label>
                                    <input type="text"
                                           name="items[{{ $bItem->id }}][return_notes]"
                                           value="{{ old('items.'.$bItem->id.'.return_notes', $bItem->return_notes) }}"
                                           placeholder="Contoh: Lengkap dengan kabel & tas"
                                           class="input-dark text-sm">
                                </div>
                            </div>
                            @else
                                <input type="hidden" name="items[{{ $bItem->id }}][return_qty]" value="0">
                                <p class="text-xs text-green-400 font-semibold">
                                    <i class="fa-solid fa-circle-check mr-1"></i> Seluruh unit barang ini sudah dikembalikan.
                                </p>
                            @endif
                        </div>
                        @endforeach
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 border-t border-white/5">
                        <label class="inline-flex items-center gap-2.5 text-sm text-gray-300 cursor-pointer">
                            <input type="checkbox" name="complete_booking" value="1" checked
                                   class="rounded border-white/20 bg-premium-dark text-brand-orange focus:ring-brand-orange">
                            <span>Otomatis ubah status peminjaman menjadi <strong>Selesai</strong> jika semua barang telah kembali</span>
                        </label>

                        <button type="submit" class="btn-brand shrink-0">
                            <i class="fa-solid fa-check-double text-xs"></i>
                            Simpan Pencatatan Pengembalian
                        </button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Riwayat Audit --}}
        @if($booking->auditLogs->isNotEmpty())
        <div class="card-dark rounded-2xl border border-white/7 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/5 bg-premium-gray/30">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-timeline text-brand-orange"></i>
                    Riwayat Sirkulasi & Aktivitas
                </h3>
            </div>
            <div class="divide-y divide-white/5">
                @foreach($booking->auditLogs->sortByDesc('created_at') as $log)
                <div class="p-4 flex items-start gap-3">
                    <div class="w-8 h-8 bg-brand-orange/10 border border-brand-orange/20 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-rotate text-brand-orange text-xs"></i>
                    </div>
                    <div>
                        <p class="text-sm text-white font-semibold">{{ $log->notes }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $log->created_at->format('d M Y, H:i') }}
                            @if($log->user) · {{ $log->user->name }} @endif
                        </p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</x-app-layout>

