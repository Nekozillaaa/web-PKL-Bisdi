<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="section-heading">Monitoring Absensi</p>
                <h2 class="text-2xl font-black text-white leading-tight">
                    Logbook <span class="text-gradient">Kunjungan Lab</span>
                </h2>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 font-bold text-xs rounded-xl hover:bg-white/10 transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-xs"></i> Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        {{-- Stats Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="card-dark rounded-2xl p-6 border border-white/7 flex items-center gap-4">
                <div class="w-12 h-12 bg-brand-orange/10 border border-brand-orange/20 rounded-xl flex items-center justify-center text-brand-orange text-xl shrink-0">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Total Pengunjung</p>
                    <p class="text-2xl font-black text-white mt-0.5">{{ number_format($stats['total']) }}</p>
                </div>
            </div>

            <div class="card-dark rounded-2xl p-6 border border-white/7 flex items-center gap-4">
                <div class="w-12 h-12 bg-green-500/10 border border-green-500/20 rounded-xl flex items-center justify-center text-green-400 text-xl shrink-0">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Hadir Hari Ini</p>
                    <p class="text-2xl font-black text-white mt-0.5">{{ number_format($stats['today']) }}</p>
                </div>
            </div>

            <div class="card-dark rounded-2xl p-6 border border-white/7 flex items-center gap-4">
                <div class="w-12 h-12 bg-blue-500/10 border border-blue-500/20 rounded-xl flex items-center justify-center text-blue-400 text-xl shrink-0">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">Hadir Bulan Ini</p>
                    <p class="text-2xl font-black text-white mt-0.5">{{ number_format($stats['this_month']) }}</p>
                </div>
            </div>
        </div>

        {{-- Export Spreadsheet Panel (Pilih Per Bulan / Per Tahun) --}}
        <div class="card-dark rounded-2xl border border-green-500/20 p-6"
             x-data="{ exportPeriod: 'monthly' }">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                <div>
                    <h3 class="font-bold text-white text-sm flex items-center gap-2">
                        <i class="fa-solid fa-file-excel text-green-400"></i>
                        Download Rekap Spreadsheet Logbook (Excel / CSV)
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih periode laporan per bulan atau per tahun sebelum mengunduh file spreadsheet.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.logbook.export') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="label-dark">Periode Unduhan</label>
                    <select name="period" x-model="exportPeriod" class="input-dark">
                        <option value="monthly">Per Bulan</option>
                        <option value="yearly">Per Tahun</option>
                        <option value="all">Semua Data (Sesuai Filter Tabel)</option>
                    </select>
                </div>

                <div x-show="exportPeriod === 'monthly'">
                    <label class="label-dark">Pilih Bulan</label>
                    <select name="month" class="input-dark" :disabled="exportPeriod !== 'monthly'">
                        @foreach([
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ] as $mNum => $mLabel)
                            <option value="{{ $mNum }}" {{ (int) ($month ?: \Carbon\Carbon::now()->month) === $mNum ? 'selected' : '' }}>
                                {{ $mLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="exportPeriod === 'monthly' || exportPeriod === 'yearly'">
                    <label class="label-dark">Pilih Tahun</label>
                    <select name="year" class="input-dark" :disabled="exportPeriod === 'all'">
                        @foreach($availableYears as $y)
                            <option value="{{ $y }}" {{ (int) ($year ?: \Carbon\Carbon::now()->year) === $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Preserve table filters when period === 'all' --}}
                <template x-if="exportPeriod === 'all'">
                    <div class="hidden">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="start_date" value="{{ $startDate }}">
                        <input type="hidden" name="end_date" value="{{ $endDate }}">
                    </div>
                </template>

                <div>
                    <button type="submit"
                            class="w-full px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-bold text-xs rounded-xl transition-all shadow-lg shadow-green-600/25 inline-flex items-center justify-center gap-2">
                        <i class="fa-solid fa-file-excel text-sm"></i> Download Spreadsheet (Excel/CSV)
                    </button>
                </div>
            </form>
        </div>

        {{-- Filter & Search Form --}}
        <div class="card-dark rounded-2xl border border-white/7 p-6">
            <form method="GET" action="{{ route('admin.logbook.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                {{-- Search --}}
                <div class="lg:col-span-2">
                    <label class="label-dark">Pencarian Nama / NPM / Keperluan</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-500 text-xs"></i>
                        <input type="text" name="search" value="{{ $search }}"
                               placeholder="Cari nama, NPM, atau keperluan..."
                               class="input-dark pl-9">
                    </div>
                </div>

                {{-- Tanggal Mulai --}}
                <div>
                    <label class="label-dark">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="input-dark">
                </div>

                {{-- Tanggal Selesai --}}
                <div>
                    <label class="label-dark">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="input-dark">
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 py-2.5 bg-brand-orange hover:bg-orange-600 text-white font-bold text-xs rounded-xl transition-all flex items-center justify-center gap-1.5 shadow">
                        <i class="fa-solid fa-filter text-xs"></i> Filter
                    </button>
                    @if($search || $startDate || $endDate || $month || $year)
                    <a href="{{ route('admin.logbook.index') }}"
                       class="px-3 py-2.5 bg-white/5 border border-white/10 text-gray-300 hover:text-white rounded-xl text-xs font-semibold hover:bg-white/10 transition-colors"
                       title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel Logbook --}}
        <div class="card-dark rounded-2xl border border-white/7 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/5 bg-premium-gray/30 flex items-center justify-between">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-table-list text-brand-orange"></i>
                    Daftar Kunjungan Mahasiswa & Pengunjung Lab
                </h3>
                <span class="text-xs text-gray-500">
                    Menampilkan {{ $logbooks->count() }} dari {{ $logbooks->total() }} data
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-300">
                    <thead class="bg-white/2 border-b border-white/5 text-xs uppercase tracking-wider text-gray-400">
                        <tr>
                            <th class="px-6 py-3.5 font-bold">No</th>
                            <th class="px-6 py-3.5 font-bold">Nama Pengunjung</th>
                            <th class="px-6 py-3.5 font-bold">NPM / NIP</th>
                            <th class="px-6 py-3.5 font-bold">Keperluan / Aktivitas</th>
                            <th class="px-6 py-3.5 font-bold">Waktu Masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @forelse($logbooks as $index => $log)
                        <tr class="hover:bg-white/2 transition-colors">
                            <td class="px-6 py-4 text-xs font-mono text-gray-500">
                                {{ $logbooks->firstItem() + $index }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-white">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-gradient-brand flex items-center justify-center text-white text-xs font-bold shrink-0">
                                        {{ strtoupper(substr($log->name, 0, 1)) }}
                                    </div>
                                    <span>{{ $log->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-400">
                                {{ $log->nim ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-gray-300">
                                {{ $log->purpose }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-400">
                                <span class="font-semibold text-white">{{ \Carbon\Carbon::parse($log->entry_at)->format('d M Y') }}</span>
                                <span class="text-gray-500 ml-1">({{ \Carbon\Carbon::parse($log->entry_at)->format('H:i') }} WIB)</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <i class="fa-solid fa-users-slash text-2xl text-gray-600 mb-2 block"></i>
                                Tidak ada catatan logbook yang sesuai dengan filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logbooks->hasPages())
            <div class="px-6 py-4 border-t border-white/5">
                {{ $logbooks->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
