<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi & Logbook — Lab Bisnis Digital</title>
    <meta name="description" content="Logbook absensi dan riwayat kunjungan Lab Bisnis Digital.">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: {
                        premium: { black: '#0a0a0a', dark: '#171717', gray: '#262626' },
                        brand: { orange: '#ff6b00', red: '#dc2626' }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0a0a0a; }
        ::selection { background-color: #ff6b00; color: white; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #171717; }
        ::-webkit-scrollbar-thumb { background: #ff6b00; border-radius: 4px; }
        .glass-dark { background: rgba(10,10,10,0.88); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(255,255,255,0.05); }
        .text-gradient { background: linear-gradient(135deg, #ff6b00, #dc2626); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .bg-gradient-brand { background: linear-gradient(135deg, #ff6b00, #dc2626); }
        .card-dark { background: #171717; border: 1px solid rgba(255,255,255,0.07); }
        .input-field { background: #262626; border: 1px solid rgba(255,255,255,0.1); color: #e5e7eb; border-radius: 0.75rem; padding: 0.625rem 1rem; font-size: 0.875rem; width: 100%; outline: none; transition: border-color 0.2s; }
        .input-field:focus { border-color: #ff6b00; }
        .input-field::placeholder { color: #4b5563; }
        [x-cloak] { display: none !important; }
    </style>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="text-gray-100 antialiased"
      x-data="{ docOpen: false, previewOpen: false, previewUrl: '', previewTitle: '', downloadUrl: '', previewExt: '' }">

    <!-- NAVBAR -->
    <nav class="glass-dark py-4 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center">
                <a href="/" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo.png') }}"
                         alt="Logo Lab Bisnis Digital"
                         class="w-10 h-10 object-contain rounded-xl bg-white/10 p-1 group-hover:scale-105 transition-transform">
                    <div>
                        <div class="flex items-center">
                            <span class="font-black text-white text-base">Lab</span><span class="font-black text-gradient text-base">Booking</span>
                        </div>
                        <p class="text-[9px] text-gray-400 uppercase tracking-widest font-semibold">Bisnis Digital UPNVJT</p>
                    </div>
                </a>

                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" class="text-sm font-medium text-gray-400 hover:text-white transition-colors">
                        <i class="fa-solid fa-house mr-1.5 text-xs"></i>Home
                    </a>
                    <a href="{{ route('jadwal') }}" class="text-sm font-medium text-gray-400 hover:text-white transition-colors">
                        <i class="fa-solid fa-calendar-days mr-1.5 text-xs"></i>Jadwal Lab
                    </a>
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-4 py-2 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-full transition-all">
                            <i class="fa-solid fa-gauge-high mr-1"></i> Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 bg-gradient-brand text-white text-xs font-bold rounded-full transition-all">
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- CONTENT -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Header -->
        <div class="text-center mb-12">
            <span class="inline-block py-1 px-3 rounded-full border border-brand-orange/40 text-brand-orange text-xs font-bold tracking-widest uppercase mb-3 bg-brand-orange/5">
                Presensi & Log Kunjungan
            </span>
            <h1 class="text-3xl md:text-5xl font-black text-white">
                Logbook <span class="text-gradient">Lab Bisnis Digital</span>
            </h1>
            <p class="text-gray-400 text-sm mt-3 max-w-xl mx-auto">
                Daftarkan kehadiran sebelum memasuki lab, atau telusuri riwayat kunjungan berdasarkan tanggal, bulan, dan tahun sebelumnya.
            </p>
            <div class="w-16 h-1 bg-gradient-brand mx-auto mt-5 rounded-full"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
            <!-- Form Absensi Cepat (1 Kolom) -->
            <div class="lg:col-span-1">
                <div class="card-dark rounded-2xl overflow-hidden sticky top-24">
                    <div class="px-6 py-5 border-b border-white/5 bg-premium-gray/40">
                        <h2 class="font-bold text-white text-base flex items-center gap-2">
                            <i class="fa-solid fa-clipboard-check text-brand-orange"></i>
                            Isi Absensi Masuk
                        </h2>
                        <p class="text-gray-500 text-xs mt-0.5">Daftarkan diri sebelum memasuki ruangan lab</p>
                    </div>

                    @if(session('logbook_success'))
                        <div class="mx-6 mt-5 flex items-center gap-3 bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-xl text-sm font-medium">
                            <i class="fa-solid fa-circle-check shrink-0"></i>
                            {{ session('logbook_success') }}
                        </div>
                    @endif

                    <form action="{{ route('logbook.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Nama Lengkap <span class="text-brand-orange">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                   placeholder="Contoh: Budi Santoso"
                                   class="input-field @error('name') border-red-500 @enderror">
                            @error('name')
                                <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                NPM / NIP <span class="text-gray-500 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" name="nim" value="{{ old('nim') }}"
                                   placeholder="Contoh: 23082010001"
                                   class="input-field">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Keperluan / Aktivitas <span class="text-brand-orange">*</span>
                            </label>
                            <input type="text" name="purpose" value="{{ old('purpose') }}" required
                                   placeholder="Contoh: Praktikum Digital Marketing, Skripsi"
                                   class="input-field @error('purpose') border-red-500 @enderror">
                            @error('purpose')
                                <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="w-full py-3.5 bg-gradient-brand text-white font-bold rounded-xl hover:shadow-lg hover:shadow-orange-500/30 hover:-translate-y-0.5 transition-all text-sm flex items-center justify-center gap-2">
                            <i class="fa-solid fa-check"></i>
                            Kirim Absensi Sekarang
                        </button>
                    </form>
                </div>
            </div>

            <!-- Riwayat & Filter Logbook (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Filter Card -->
                <div class="card-dark rounded-2xl p-6">
                    <form method="GET" action="{{ route('logbook.index') }}" class="flex flex-wrap items-end gap-4">
                        <!-- Mode Filter: Harian -->
                        <div class="flex-1 min-w-[180px]">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                <i class="fa-regular fa-calendar mr-1 text-brand-orange"></i> Filter Tanggal
                            </label>
                            <input type="date" name="date" value="{{ $month ? '' : $date }}"
                                   class="input-field text-sm">
                        </div>

                        <!-- Atau Filter Bulan -->
                        <div class="w-36">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                <i class="fa-regular fa-calendar-days mr-1 text-brand-orange"></i> Bulan
                            </label>
                            <select name="month" class="input-field text-sm bg-neutral-800">
                                <option value="">Semua</option>
                                @foreach([
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                ] as $num => $monthName)
                                    <option value="{{ $num }}" {{ (string)$month === (string)$num ? 'selected' : '' }}>
                                        {{ $monthName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filter Tahun -->
                        <div class="w-28">
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Tahun
                            </label>
                            <select name="year" class="input-field text-sm bg-neutral-800">
                                @for($y = \Carbon\Carbon::now()->year; $y >= 2023; $y--)
                                    <option value="{{ $y }}" {{ (int)$year === $y ? 'selected' : '' }}>
                                        {{ $y }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center gap-2">
                            <button type="submit"
                                    class="px-5 py-2.5 bg-gradient-brand text-white font-bold rounded-xl text-xs hover:shadow-lg hover:shadow-orange-500/30 transition-all flex items-center gap-1.5">
                                <i class="fa-solid fa-filter text-xs"></i> Terapkan
                            </button>
                            <a href="{{ route('logbook.index') }}"
                               class="px-4 py-2.5 bg-white/5 border border-white/10 text-gray-300 font-bold rounded-xl text-xs hover:bg-white/10 transition-colors">
                                Hari Ini
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Hasil Riwayat List -->
                <div class="card-dark rounded-2xl overflow-hidden">
                    <div class="px-6 py-5 border-b border-white/5 bg-premium-gray/40 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-white text-base flex items-center gap-2">
                                <i class="fa-solid fa-list-check text-brand-orange"></i>
                                Riwayat Kunjungan
                            </h3>
                            <p class="text-gray-500 text-xs mt-0.5">
                                @if($month)
                                    Periode: Bulan {{ \Carbon\Carbon::create()->month((int)$month)->translatedFormat('F') }} {{ $year }}
                                @else
                                    Tanggal: {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}
                                @endif
                            </p>
                        </div>
                        <span class="px-3.5 py-1 bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-xs font-bold rounded-full">
                            {{ $logbooks->count() }} Pengunjung
                        </span>
                    </div>

                    <div class="divide-y divide-white/5 max-h-[550px] overflow-y-auto">
                        @forelse($logbooks as $log)
                        <div class="px-6 py-4 flex items-center gap-4 hover:bg-white/2 transition-colors">
                            <div class="w-10 h-10 bg-gradient-brand rounded-full flex items-center justify-center text-white text-sm font-bold shrink-0">
                                {{ strtoupper(substr($log->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-white text-sm font-semibold truncate">{{ $log->name }}</p>
                                    <span class="text-gray-500 text-xs whitespace-nowrap">
                                        <i class="fa-regular fa-clock mr-1 text-brand-orange"></i>
                                        {{ \Carbon\Carbon::parse($log->entry_at)->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                <p class="text-gray-400 text-xs mt-0.5 truncate">{{ $log->purpose }}</p>
                                @if($log->nim)
                                    <p class="text-gray-500 text-xs font-mono mt-0.5">NPM/NIP: {{ $log->nim }}</p>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="py-16 text-center">
                            <div class="w-16 h-16 bg-premium-gray rounded-2xl flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-users-slash text-gray-600 text-2xl"></i>
                            </div>
                            <h4 class="text-sm font-bold text-white">Tidak Ada Catatan Kunjungan</h4>
                            <p class="text-gray-500 text-xs mt-1">Tidak ditemukan logbook untuk filter periode yang dipilih.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="bg-premium-dark border-t border-white/5 py-10 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-8 h-8 object-contain rounded-lg bg-white/10 p-1">
                <div>
                    <span class="font-black text-white text-sm">Lab<span class="text-gradient">Booking</span></span>
                    <span class="text-gray-500 text-xs ml-1">· Bisnis Digital UPNVJT</span>
                </div>
            </div>
            <p class="text-gray-500 text-xs">© {{ date('Y') }} Laboratorium Bisnis Digital UPN Veteran Jawa Timur. All rights reserved.</p>
        </div>
    </footer>

    <!-- Floating Document Button with Embed & Download -->
    @include('components.floating-documents')

</body>
</html>

