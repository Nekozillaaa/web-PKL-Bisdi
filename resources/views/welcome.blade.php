<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Peminjaman & Logbook Lab Bisnis Digital</title>
    <meta name="description" content="Platform peminjaman dan logbook presensi Lab Bisnis Digital UPN Veteran Jawa Timur.">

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
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.6s ease-out forwards',
                        'pulse-slow': 'pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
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
        .glass-dark { background: rgba(10,10,10,0.92); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(255,255,255,0.06); }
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
      x-data="{
          activeTab: '{{ $initialTab ?? 'peminjaman' }}',
          docOpen: false,
          previewOpen: false,
          previewUrl: '',
          previewTitle: '',
          downloadUrl: '',
          previewExt: ''
      }">

    <!-- NAVBAR -->
    <nav class="glass-dark py-3.5 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center">

                <!-- Logo with Image -->
                <a href="/" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo.png') }}"
                         alt="Logo Lab Bisnis Digital"
                         class="w-10 h-10 object-contain rounded-xl bg-white/10 p-1 group-hover:scale-105 transition-transform">
                    <div>
                        <div class="flex items-center">
                            <span class="font-black text-white text-base tracking-tight">Lab</span><span class="font-black text-gradient text-base tracking-tight">Booking</span>
                        </div>
                        <p class="text-[9px] text-gray-400 uppercase tracking-widest font-semibold">Bisnis Digital UPNVJT</p>
                    </div>
                </a>

                <!-- Desktop Links & Split Navigation -->
                <div class="hidden md:flex items-center gap-6">
                    <button type="button"
                            @click="activeTab = 'peminjaman'"
                            :class="activeTab === 'peminjaman' ? 'text-brand-orange font-bold' : 'text-gray-400 hover:text-white'"
                            class="text-sm font-medium transition-colors flex items-center gap-1.5">
                        <i class="fa-solid fa-calendar-days text-xs"></i> Jadwal & Peminjaman
                    </button>
                    <button type="button"
                            @click="activeTab = 'logbook'"
                            :class="activeTab === 'logbook' ? 'text-brand-orange font-bold' : 'text-gray-400 hover:text-white'"
                            class="text-sm font-medium transition-colors flex items-center gap-1.5">
                        <i class="fa-solid fa-clipboard-user text-xs"></i> Absensi / Logbook
                    </button>
                    @auth
                        <a href="{{ url('/dashboard') }}" class="text-sm font-medium text-gray-300 hover:text-white transition-colors flex items-center gap-1.5">
                            <i class="fa-solid fa-gauge-high text-xs"></i> Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-gray-400 hover:text-white transition-colors">Masuk</a>
                        <a href="{{ route('register') }}" class="px-5 py-2 bg-gradient-brand text-white text-sm font-bold rounded-full hover:shadow-lg hover:shadow-orange-500/30 transition-all">Daftar Sekarang</a>
                    @endauth
                </div>

                <!-- Mobile Hamburger -->
                <div class="flex md:hidden items-center gap-2">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-3 py-1.5 bg-white/10 text-xs font-bold rounded-lg text-white">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-1.5 bg-gradient-brand text-xs font-bold rounded-lg text-white">Masuk</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION WITH DIRECT SPLIT SELECTOR -->
    <section class="relative pt-12 pb-8 bg-premium-black overflow-hidden border-b border-white/5">
        <!-- Background Blobs -->
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute top-1/4 right-1/4 w-96 h-96 bg-brand-orange rounded-full blur-[160px] opacity-10 animate-pulse-slow"></div>
            <div class="absolute bottom-1/4 left-1/4 w-80 h-80 bg-brand-red rounded-full blur-[140px] opacity-10 animate-pulse-slow"></div>
            <div class="absolute inset-0" style="background-image: radial-gradient(circle, rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 40px 40px;"></div>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-10">
                <div class="inline-flex items-center gap-2 py-1 px-4 rounded-full border border-brand-orange/40 text-brand-orange text-xs font-bold tracking-widest uppercase mb-4 bg-brand-orange/5">
                    <img src="{{ asset('images/logo.png') }}" class="w-4 h-4 object-contain" alt="">
                    <span>Platform Resmi Lab Bisnis Digital UPNVJT</span>
                </div>
                <h1 class="text-4xl md:text-6xl font-black text-white leading-tight mb-4">
                    Peminjaman & <span class="text-gradient">Logbook Lab</span>
                </h1>
                <p class="text-base md:text-lg text-gray-400 font-light max-w-2xl mx-auto leading-relaxed">
                    Satu portal untuk semua kebutuhan Laboratorium Bisnis Digital: presensi absensi harian dan pengajuan peminjaman ruangan & perangkat.
                </p>
            </div>

            <!-- DIRECT SPLIT CONTROLS (PILIHAN LANGSUNG DI SITU) -->
            <div class="max-w-xl mx-auto mb-10">
                <div class="bg-premium-dark p-1.5 rounded-2xl border border-white/10 grid grid-cols-2 gap-2 shadow-2xl">
                    <!-- Tab Peminjaman -->
                    <button type="button"
                            @click="activeTab = 'peminjaman'"
                            :class="activeTab === 'peminjaman'
                                ? 'bg-gradient-brand text-white shadow-lg shadow-orange-500/25 font-bold'
                                : 'text-gray-400 hover:text-white hover:bg-white/5 font-medium'"
                            class="py-3 px-4 rounded-xl text-sm flex items-center justify-center gap-2 transition-all duration-300">
                        <i class="fa-solid fa-calendar-days text-base"></i>
                        <span>Peminjaman & Jadwal</span>
                    </button>

                    <!-- Tab Logbook -->
                    <button type="button"
                            @click="activeTab = 'logbook'"
                            :class="activeTab === 'logbook'
                                ? 'bg-gradient-brand text-white shadow-lg shadow-orange-500/25 font-bold'
                                : 'text-gray-400 hover:text-white hover:bg-white/5 font-medium'"
                            class="py-3 px-4 rounded-xl text-sm flex items-center justify-center gap-2 transition-all duration-300">
                        <i class="fa-solid fa-clipboard-user text-base"></i>
                        <span>Absensi / Logbook</span>
                    </button>
                </div>
            </div>

            <!-- Stats (NO EMOJI) -->
            <div class="grid grid-cols-3 gap-4 max-w-md mx-auto text-center pb-4">
                <div>
                    <div class="text-2xl font-black text-gradient">1</div>
                    <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mt-0.5">Laboratorium</div>
                </div>
                <div class="border-x border-white/10">
                    <div class="text-2xl font-black text-gradient">24/7</div>
                    <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mt-0.5">Online</div>
                </div>
                <div>
                    <div class="text-2xl font-black text-gradient">
                        <i class="fa-solid fa-bolt text-brand-orange text-xl"></i>
                    </div>
                    <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider mt-0.5">Realtime</div>
                </div>
            </div>
        </div>
    </section>

    <!-- MAIN INTERACTIVE CONTENT (SPLIT VIEW) -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

        <!-- ========================================== -->
        <!-- VIEW 1: PEMINJAMAN & JADWAL LAB -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'peminjaman'"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-12">

            <!-- Detail Lab & Quick CTA -->
            @if($laboratory)
            <div class="card-dark rounded-2xl p-6 md:p-8 flex flex-col md:flex-row items-center justify-between gap-6 border-brand-orange/20 shadow-xl">
                <div class="flex items-center gap-5">
                    <img src="{{ asset('images/logo.png') }}"
                         alt="Logo"
                         class="w-16 h-16 object-contain rounded-2xl bg-white/10 p-2 shrink-0 border border-white/10">
                    <div>
                        <div class="flex items-center gap-3">
                            <h2 class="text-2xl font-black text-white">{{ $laboratory->name }}</h2>
                            <span class="px-3 py-0.5 bg-green-500/10 border border-green-500/20 text-green-400 text-xs font-bold rounded-full">
                                <i class="fa-solid fa-circle text-[8px] mr-1"></i> Tersedia
                            </span>
                        </div>
                        <p class="text-gray-400 text-sm max-w-2xl mt-1 leading-relaxed">{{ $laboratory->description }}</p>
                        <p class="text-xs text-brand-orange font-semibold mt-2">
                            <i class="fa-solid fa-users mr-1"></i> Kapasitas Ruangan: {{ $laboratory->capacity }} Orang
                        </p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3 shrink-0 w-full md:w-auto">
                    @auth
                        <a href="{{ route('bookings.create') }}" class="w-full sm:w-auto px-6 py-3.5 bg-gradient-brand text-white font-bold rounded-xl text-sm hover:shadow-lg hover:shadow-orange-500/30 transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-plus"></i> Ajukan Peminjaman
                        </a>
                        <a href="{{ route('jadwal') }}" class="w-full sm:w-auto px-5 py-3.5 bg-white/5 border border-white/10 text-gray-300 font-bold rounded-xl text-sm hover:bg-white/10 transition-colors flex items-center justify-center gap-2">
                            <i class="fa-solid fa-calendar-days"></i> Halaman Jadwal
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="w-full sm:w-auto px-6 py-3.5 bg-gradient-brand text-white font-bold rounded-xl text-sm hover:shadow-lg hover:shadow-orange-500/30 transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-right-to-bracket"></i> Login untuk Booking
                        </a>
                        <a href="{{ route('jadwal') }}" class="w-full sm:w-auto px-5 py-3.5 bg-white/5 border border-white/10 text-gray-300 font-bold rounded-xl text-sm hover:bg-white/10 transition-colors flex items-center justify-center gap-2">
                            <i class="fa-solid fa-calendar-days"></i> Halaman Jadwal
                        </a>
                    @endauth
                </div>
            </div>
            @endif

            <!-- Jadwal Booking Terkini -->
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-black text-white flex items-center gap-2">
                            <i class="fa-solid fa-calendar-check text-brand-orange"></i>
                            Jadwal Peminjaman Berlangsung & Mendatang
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Memastikan tidak terjadi tabrakan jadwal pemakaian lab</p>
                    </div>
                    <span class="text-xs text-gray-400 font-semibold">{{ $schedules->count() }} Peminjaman Terjadwal</span>
                </div>

                @if($schedules->isEmpty())
                    <div class="card-dark rounded-2xl p-14 text-center">
                        <div class="w-16 h-16 bg-premium-gray rounded-2xl flex items-center justify-center mx-auto mb-3">
                            <i class="fa-solid fa-calendar-check text-gray-500 text-2xl"></i>
                        </div>
                        <h4 class="text-base font-bold text-white mb-1">Laboratorium Bebas Jadwal</h4>
                        <p class="text-gray-500 text-sm max-w-md mx-auto">Saat ini belum ada peminjaman aktif. Ruangan siap digunakan untuk kegiatan praktikum dan riset.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($schedules as $schedule)
                        <div class="card-dark rounded-2xl p-6 flex flex-col justify-between hover:border-white/15 transition-all">
                            <div>
                                <div class="flex items-start justify-between gap-3 mb-2">
                                    <h4 class="font-bold text-white text-base">{{ $schedule->purpose }}</h4>
                                    <span class="px-2.5 py-1 bg-green-500/10 border border-green-500/20 text-green-400 text-[11px] font-bold uppercase rounded-full shrink-0">
                                        Disetujui
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-500/10 border border-blue-500/20 text-blue-300 text-[10px] font-bold">
                                        {{ $schedule->booking_type_label }}
                                    </span>
                                    @if($schedule->activity_category_label)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-[10px] font-bold">
                                            <i class="fa-solid fa-tag text-[9px]"></i> {{ $schedule->activity_category_label }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-gray-400 text-xs mb-3">Pemohon: <span class="text-white font-medium">{{ $schedule->user->name }}</span></p>
                            </div>
                            <div class="pt-4 border-t border-white/5 flex items-center justify-between text-xs text-gray-400">
                                <div>
                                    <i class="fa-regular fa-calendar mr-1 text-brand-orange"></i>
                                    {{ \Carbon\Carbon::parse($schedule->start_time)->format('d M Y') }}
                                </div>
                                <div>
                                    <i class="fa-regular fa-clock mr-1 text-brand-orange"></i>
                                    {{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }} WIB
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- ========================================== -->
        <!-- VIEW 2: ABSENSI / LOGBOOK MASUK LAB -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'logbook'"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-8"
             x-cloak>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-2xl font-black text-white flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-user text-brand-orange"></i>
                        Presensi & Logbook Masuk Lab
                    </h3>
                    <p class="text-xs text-gray-400 mt-0.5">Catat kehadiran Anda sebelum memulai aktivitas di Lab Bisnis Digital</p>
                </div>
                <a href="{{ route('logbook.index') }}"
                   class="px-4 py-2 bg-white/5 border border-white/10 text-gray-300 hover:text-white rounded-xl text-xs font-bold hover:bg-white/10 transition-colors inline-flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-xs"></i> Buka Halaman Riwayat Lengkap
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Form Presensi Cepat -->
                <div class="card-dark rounded-2xl overflow-hidden border-brand-orange/20 shadow-xl">
                    <div class="px-6 py-5 border-b border-white/5 bg-premium-gray/40">
                        <h4 class="font-bold text-white text-base flex items-center gap-2">
                            <i class="fa-solid fa-pen-to-square text-brand-orange"></i>
                            Formulir Absensi Kunjungan
                        </h4>
                        <p class="text-gray-500 text-xs mt-0.5">Wajib diisi oleh seluruh mahasiswa, dosen, dan staf</p>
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
                                   placeholder="Nomor pokok mahasiswa / pegawai"
                                   class="input-field">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Keperluan / Aktivitas <span class="text-brand-orange">*</span>
                            </label>
                            <input type="text" name="purpose" value="{{ old('purpose') }}" required
                                   placeholder="Contoh: Praktikum E-Commerce, Riset Skripsi"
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

                <!-- Daftar Hadir Hari Ini -->
                <div class="card-dark rounded-2xl overflow-hidden">
                    <div class="px-6 py-5 border-b border-white/5 bg-premium-gray/40 flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-white text-base flex items-center gap-2">
                                <i class="fa-solid fa-users text-brand-orange"></i>
                                Hadir Hari Ini
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5">{{ \Carbon\Carbon::today()->translatedFormat('d F Y') }}</p>
                        </div>
                        <span class="px-3.5 py-1 bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-xs font-bold rounded-full">
                            {{ $todayLogbooks->count() }} Orang
                        </span>
                    </div>

                    <div class="max-h-[360px] overflow-y-auto divide-y divide-white/5">
                        @forelse($todayLogbooks as $log)
                        <div class="px-6 py-4 flex items-center gap-4 hover:bg-white/2 transition-colors">
                            <div class="w-9 h-9 bg-gradient-brand rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0">
                                {{ strtoupper(substr($log->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-white text-sm font-semibold truncate">{{ $log->name }}</p>
                                    <span class="text-gray-500 text-xs whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($log->entry_at)->format('H:i') }} WIB
                                    </span>
                                </div>
                                <p class="text-gray-400 text-xs truncate">{{ $log->purpose }}</p>
                                @if($log->nim)
                                    <p class="text-gray-600 text-xs font-mono">NPM: {{ $log->nim }}</p>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="py-16 text-center">
                            <div class="w-14 h-14 bg-premium-gray rounded-2xl flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-users-slash text-gray-600 text-2xl"></i>
                            </div>
                            <h5 class="text-sm font-bold text-white">Belum Ada Yang Absen Hari Ini</h5>
                            <p class="text-gray-500 text-xs mt-1">Jadilah yang pertama mengisi absensi kunjungan lab!</p>
                        </div>
                        @endforelse
                    </div>

                    <div class="p-4 bg-white/2 border-t border-white/5 text-center">
                        <a href="{{ route('logbook.index') }}"
                           class="text-xs font-bold text-brand-orange hover:underline inline-flex items-center gap-1.5">
                            Lihat Filter Riwayat Hari/Bulan/Tahun Sebelumnya <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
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
