<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="section-heading">Sirkulasi Inventaris Laboratorium</p>
                <h2 class="text-2xl font-black text-white leading-tight">
                    Pencatatan <span class="text-gradient">Pengembalian Barang</span>
                </h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.items.index') }}"
                   class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-boxes-stacked text-brand-orange text-xs"></i> Stok Inventaris
                </a>
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-xs"></i> Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        @if(session('success'))
            <div class="flex items-center gap-3 bg-green-500/10 border border-green-500/20 text-green-400 px-5 py-4 rounded-2xl">
                <i class="fa-solid fa-circle-check text-lg shrink-0"></i>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        {{-- Stats Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="card-dark rounded-2xl p-5 border border-white/7">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-brand-orange/10 border border-brand-orange/20 rounded-xl flex items-center justify-center text-brand-orange">
                        <i class="fa-solid fa-hand-holding-box text-sm"></i>
                    </div>
                    <span class="text-2xl font-black text-white">{{ $stats['active_loans'] }}</span>
                </div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Sedang Dipinjam</p>
            </div>

            <div class="card-dark rounded-2xl p-5 border border-white/7">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-red-500/10 border border-red-500/20 rounded-xl flex items-center justify-center text-red-400">
                        <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    </div>
                    <span class="text-2xl font-black text-white">{{ $stats['overdue_loans'] }}</span>
                </div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Lewat Jatuh Tempo</p>
            </div>

            <div class="card-dark rounded-2xl p-5 border border-white/7">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-green-500/10 border border-green-500/20 rounded-xl flex items-center justify-center text-green-400">
                        <i class="fa-solid fa-clipboard-check text-sm"></i>
                    </div>
                    <span class="text-2xl font-black text-white">{{ $stats['returned_today'] }}</span>
                </div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Kembali Hari Ini</p>
            </div>

            <div class="card-dark rounded-2xl p-5 border border-white/7">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-yellow-500/10 border border-yellow-500/20 rounded-xl flex items-center justify-center text-yellow-400">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <span class="text-2xl font-black text-white">{{ $stats['issue_count'] }}</span>
                </div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Catatan Rusak / Hilang</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="card-dark rounded-2xl border border-white/7 p-5">
            <form method="GET" action="{{ route('admin.returns.index') }}" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[220px]">
                    <label class="label-dark">Cari Peminjam / Barang</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Nama peminjam, NPM, atau nama/kode barang..."
                               class="input-dark pl-9">
                    </div>
                </div>
                <div class="min-w-[200px]">
                    <label class="label-dark">Status Pengembalian</label>
                    <select name="return_state" class="input-dark">
                        <option value="">— Semua Sirkulasi —</option>
                        <option value="active"   {{ $returnState === 'active'   ? 'selected' : '' }}>Sedang Dipinjam (Belum Kembali)</option>
                        <option value="overdue"  {{ $returnState === 'overdue'  ? 'selected' : '' }}>Terlambat / Lewat Jatuh Tempo</option>
                        <option value="returned" {{ $returnState === 'returned' ? 'selected' : '' }}>Sudah Dikembalikan Lengkap</option>
                        <option value="pending"  {{ $returnState === 'pending'  ? 'selected' : '' }}>Menunggu Persetujuan</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-5 py-2.5 bg-brand-orange hover:bg-orange-600 text-white font-bold text-xs rounded-xl transition-colors inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-filter text-xs"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'return_state']))
                        <a href="{{ route('admin.returns.index') }}" class="px-4 py-2.5 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Circulation Table --}}
        <div class="card-dark rounded-2xl border border-white/7 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/5 bg-premium-gray/30 flex items-center justify-between">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-right-left text-brand-orange"></i>
                    Daftar Peminjaman & Pengembalian Barang Lab
                </h3>
                <span class="text-xs text-gray-500">{{ $bookings->total() }} transaksi</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-white/5 bg-premium-gray/50">
                            <th class="py-3.5 px-5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Peminjam</th>
                            <th class="py-3.5 px-5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Daftar Barang</th>
                            <th class="py-3.5 px-5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider whitespace-nowrap">Jatuh Tempo</th>
                            <th class="py-3.5 px-5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider whitespace-nowrap">Status Sirkulasi</th>
                            <th class="py-3.5 px-5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @forelse($bookings as $booking)
                        @php
                            $isOverdue = $booking->isItemsOverdue();
                            $summary = $booking->items_return_summary;
                        @endphp
                        <tr class="hover:bg-white/3 transition-colors">
                            <td class="py-4 px-5 align-top">
                                <p class="font-bold text-white">{{ $booking->user->name }}</p>
                                <p class="text-xs text-gray-500 font-mono">{{ $booking->user->nim_nip ?? '-' }}</p>
                                <p class="text-xs text-gray-400 mt-1">Booking #{{ $booking->id }}</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    <span class="inline-block px-2 py-0.5 bg-blue-500/10 border border-blue-500/20 text-blue-300 text-[10px] font-bold rounded">
                                        {{ $booking->booking_type_label }}
                                    </span>
                                    @if($booking->activity_category_label)
                                        <span class="inline-block px-2 py-0.5 bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-[10px] font-bold rounded">
                                            {{ $booking->activity_category_label }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-5 align-top">
                                <div class="space-y-1.5">
                                    @foreach($booking->items as $bItem)
                                    <div class="flex items-center justify-between gap-3 text-xs bg-white/3 px-3 py-1.5 rounded-lg border border-white/5">
                                        <div>
                                            <span class="font-semibold text-white">{{ $bItem->labItem->name ?? 'Barang' }}</span>
                                            <span class="text-gray-500 font-mono ml-1">({{ $bItem->labItem->code ?? '-' }})</span>
                                        </div>
                                        <span class="font-bold {{ $bItem->remainingQuantity() === 0 ? 'text-green-400' : 'text-brand-orange' }} whitespace-nowrap">
                                            {{ $bItem->returned_quantity }}/{{ $bItem->quantity }} kembali
                                        </span>
                                    </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-4 px-5 align-top whitespace-nowrap">
                                <div class="text-xs font-semibold {{ $isOverdue ? 'text-red-400' : 'text-white' }}">
                                    {{ \Carbon\Carbon::parse($booking->end_time)->format('d M Y, H:i') }}
                                </div>
                                @if($isOverdue)
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 bg-red-500/15 border border-red-500/30 text-red-400 text-[10px] font-bold rounded-full">
                                        <i class="fa-solid fa-triangle-exclamation text-[9px]"></i>
                                        Terlambat {{ \Carbon\Carbon::parse($booking->end_time)->diffForHumans(['parts' => 2]) }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-gray-500 block mt-0.5">
                                        Mulai: {{ \Carbon\Carbon::parse($booking->start_time)->format('d M, H:i') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 align-top whitespace-nowrap">
                                @if($booking->status === 'pending')
                                    <span class="px-2.5 py-1 bg-yellow-400/10 border border-yellow-400/20 text-yellow-300 text-xs font-bold rounded-full">
                                        Menunggu Persetujuan
                                    </span>
                                @elseif($summary === 'Sudah Dikembalikan')
                                    <span class="px-2.5 py-1 bg-green-400/10 border border-green-400/20 text-green-300 text-xs font-bold rounded-full">
                                        <i class="fa-solid fa-check mr-1"></i>Sudah Dikembalikan
                                    </span>
                                @elseif($isOverdue)
                                    <span class="px-2.5 py-1 bg-red-400/10 border border-red-400/20 text-red-300 text-xs font-bold rounded-full">
                                        Terlambat Kembali
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 bg-orange-400/10 border border-orange-400/20 text-brand-orange text-xs font-bold rounded-full">
                                        {{ $summary }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 align-top text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    @if(! in_array($booking->status, ['pending', 'rejected', 'cancelled']))
                                        <a href="{{ route('admin.returns.show', $booking->id) }}"
                                           class="px-3 py-1.5 {{ $booking->hasUnreturnedItems() ? 'bg-gradient-brand text-white shadow' : 'bg-white/5 border border-white/10 text-gray-300 hover:bg-white/10' }} text-xs font-bold rounded-lg transition-all inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-right-left text-xs"></i>
                                            {{ $booking->hasUnreturnedItems() ? 'Catat Pengembalian' : 'Riwayat' }}
                                        </a>
                                    @endif
                                    <a href="{{ route('bookings.show', $booking->id) }}"
                                       class="px-3 py-1.5 bg-white/5 border border-white/10 text-gray-300 text-xs font-bold rounded-lg hover:bg-white/10 transition-colors"
                                       title="Detail Peminjaman">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-16 text-center text-gray-500">
                                <i class="fa-solid fa-box-open text-2xl text-gray-600 mb-2 block"></i>
                                Belum ada peminjaman yang menyertakan barang inventaris lab.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($bookings->hasPages())
            <div class="px-6 py-4 border-t border-white/5">
                {{ $bookings->links() }}
            </div>
            @endif
        </div>
    </div>
</x-app-layout>

