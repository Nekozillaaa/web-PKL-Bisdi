<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Peminjaman — Lab Bisnis Digital</title>
    <meta name="description" content="Jadwal peminjaman laboratorium Bisnis Digital aktif dan mendatang.">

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
                    <a href="{{ route('logbook.index') }}" class="text-sm font-medium text-gray-400 hover:text-white transition-colors">
                        <i class="fa-solid fa-clipboard-list mr-1.5 text-xs"></i>Absensi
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
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6 mb-12">
            <div>
                <span class="inline-block py-1 px-3 rounded-full border border-green-500/40 text-green-400 text-xs font-bold tracking-widest uppercase mb-3 bg-green-500/5">
                    Realtime Schedule
                </span>
                <h1 class="text-3xl md:text-5xl font-black text-white">
                    Jadwal <span class="text-gradient">Peminjaman Lab</span>
                </h1>
                <p class="text-gray-400 text-sm mt-2 max-w-xl">
                    Informasi jadwal peminjaman Lab Bisnis Digital yang sedang dan akan berlangsung.
                </p>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('bookings.create') }}" class="px-6 py-3 bg-gradient-brand text-white font-bold rounded-xl text-sm hover:shadow-lg hover:shadow-orange-500/30 transition-all inline-flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> Ajukan Peminjaman
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-6 py-3 bg-gradient-brand text-white font-bold rounded-xl text-sm hover:shadow-lg hover:shadow-orange-500/30 transition-all inline-flex items-center gap-2">
                        <i class="fa-solid fa-right-to-bracket"></i> Login untuk Meminjam
                    </a>
                @endauth
            </div>
        </div>

        <!-- Detail Lab Card -->
        @if($laboratory)
        <div class="card-dark rounded-2xl p-6 md:p-8 mb-12 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                <div class="w-16 h-16 bg-brand-orange/10 border border-brand-orange/20 rounded-2xl flex items-center justify-center text-brand-orange text-3xl shrink-0">
                    <i class="fa-solid fa-microscope"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-white mb-1">{{ $laboratory->name }}</h2>
                    <p class="text-gray-400 text-sm max-w-2xl">{{ $laboratory->description }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span class="px-4 py-2 bg-white/5 border border-white/10 rounded-xl text-gray-300 text-xs font-medium">
                    <i class="fa-solid fa-users mr-1.5 text-brand-orange"></i>Kapasitas: {{ $laboratory->capacity }} Orang
                </span>
                <span class="px-4 py-2 bg-green-500/10 border border-green-500/20 rounded-xl text-green-400 text-xs font-medium">
                    <i class="fa-solid fa-circle text-xs mr-1.5"></i>Status: Aktif
                </span>
            </div>
        </div>
        @endif

        <!-- List Jadwal -->
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-calendar-check text-green-400"></i>
                    Daftar Jadwal Booking Aktif
                </h2>
                <span class="text-xs text-gray-500">{{ $schedules->count() }} Jadwal Terjadwal</span>
            </div>

            @if($schedules->isEmpty())
                <div class="card-dark rounded-2xl p-16 text-center">
                    <div class="w-20 h-20 bg-premium-gray rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-calendar-check text-gray-500 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-1">Tidak Ada Jadwal Berlangsung</h3>
                    <p class="text-gray-500 text-sm max-w-md mx-auto">Laboratorium saat ini sedang kosong dan tersedia untuk dipinjam.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach($schedules as $schedule)
                    <div class="card-dark rounded-2xl p-6 flex flex-col justify-between hover:border-white/15 transition-all">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div>
                                    <h3 class="font-bold text-white text-base">{{ $schedule->purpose }}</h3>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-500/10 border border-blue-500/20 text-blue-300 text-[10px] font-bold">
                                            {{ $schedule->booking_type_label }}
                                        </span>
                                        @if($schedule->activity_category_label)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-brand-orange/10 border border-brand-orange/20 text-brand-orange text-[10px] font-bold">
                                                <i class="fa-solid fa-tag text-[9px]"></i> {{ $schedule->activity_category_label }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-gray-400 text-xs mt-1">Pemohon: {{ $schedule->user->name }}</p>
                                </div>
                                <span class="px-2.5 py-1 bg-green-500/10 border border-green-500/20 text-green-400 text-xs font-bold uppercase rounded-full shrink-0">
                                    Disetujui
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-white/5 flex items-center justify-between text-xs text-gray-400">
                            <div>
                                <i class="fa-regular fa-calendar mr-1.5 text-brand-orange"></i>
                                {{ \Carbon\Carbon::parse($schedule->start_time)->format('d M Y') }}
                            </div>
                            <div>
                                <i class="fa-regular fa-clock mr-1.5 text-brand-orange"></i>
                                {{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }} WIB
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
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

