@php
    $user = Auth::user();
    $isOwner = $user ? $user->isOwner() : false;
    $userName = $user->name ?? 'Owner Adhi Jaya';
    $userRole = $isOwner ? 'Owner Warung' : 'Staf Gudang';
@endphp

<!-- =======================================================================
     DESKTOP / IPAD FIXED LEFT SIDEBAR (>= md)
     Tema: Hijau Teal Warung (#0D9488 - #0F766E)
     ======================================================================= -->
<aside class="hidden md:flex fixed left-0 top-0 h-full w-64 lg:w-72 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-400 border-r border-slate-200 dark:border-slate-800 z-50 flex-col justify-between shadow-sm select-none">
    <div class="flex flex-col overflow-y-auto">
        <!-- Brand Header -->
        <a href="{{ route('dashboard') }}" class="px-4 py-5 lg:px-5 flex items-center gap-2.5 hover:opacity-95 transition-opacity">
            <div class="w-9 h-9 rounded-xl bg-[#0D9488] flex items-center justify-center text-white shrink-0">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
            </div>
            <div class="flex flex-col min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-nowrap">
                    <span class="text-[15px] text-slate-900 dark:text-slate-100 font-bold tracking-tight whitespace-nowrap shrink-0">STOKKU ERP</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/70 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[10px] font-semibold whitespace-nowrap shrink-0">Adhi Jaya</span>
                </div>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">Manajemen Stok &amp; Belanja Warung</span>
            </div>
        </a>

        <!-- Active User & Shift Badge -->
        <div class="mx-4 lg:mx-5 mb-4 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                <div class="flex flex-col truncate">
                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $userName }}</span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $userRole }} &bull; Aktif</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-[18px] shrink-0">verified</span>
        </div>

        <!-- Sidebar Navigation Links (5 Menu Utama Bersih & Aktif) -->
        <nav class="px-3 lg:px-4 flex flex-col gap-1.5" aria-label="Menu Utama">
            <x-nav-item :href="route('dashboard')" icon="home" label="Beranda" :active="request()->routeIs('dashboard')" />
            <x-nav-item :href="route('inventory.materials')" icon="stock" label="Stok" :active="request()->routeIs('inventory.materials') || request()->routeIs('inventory.index')" />
            <x-nav-item :href="route('purchases.index')" icon="shopping" label="Belanja" :active="request()->routeIs('purchases.*') || request()->routeIs('inventory.shopping*')" />
            @if($isOwner)
                <x-nav-item :href="route('reports.index')" icon="report" label="Laporan" :active="request()->routeIs('reports.*') || request()->routeIs('analysis.*')" />
            @endif
            <x-nav-item :href="route('spk.index')" icon="priority" label="Prioritas Beli" :active="request()->routeIs('spk.*')" />
        </nav>
    </div>

    <!-- Bottom Status & Logout -->
    <div class="p-4 lg:p-5 flex flex-col gap-3 border-t border-slate-200 dark:border-slate-800">
        <div class="flex flex-col gap-1.5 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-teal-400">sync</span>
                    <span class="text-[11px]">Sinkronisasi Stok</span>
                </div>
                <span class="text-[11px] font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ now()->format('H:i') }} WIB</span>
            </div>
            <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-emerald-400">chat</span>
                    <span class="text-[11px]">Rekap WA</span>
                </div>
                <span class="text-[11px] text-emerald-400 font-bold">23:00 Siap Kirim</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 hover:bg-rose-600 hover:text-white border border-rose-200 dark:border-rose-500/30 transition-all text-xs font-extrabold active:scale-95 cursor-pointer">
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    <span>Keluar Sistem</span>
                </span>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            </button>
        </form>
    </div>
</aside>

<!-- =======================================================================
     DESKTOP / IPAD TOP BAR (>= md)
     ======================================================================= -->
<header x-data="{ isDark: document.documentElement.classList.contains('dark') }"
        @stokku-theme-changed.window="isDark = $event.detail.dark"
        class="hidden md:flex fixed top-0 md:left-64 lg:left-72 right-0 h-16 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border-b border-slate-200 dark:border-slate-700 shadow-sm z-40 items-center justify-between px-6 transition-colors duration-200">
    <div class="flex items-center gap-6 flex-1 max-w-2xl mr-4">
        <div class="flex flex-col min-w-0">
            <span class="text-[10px] text-[#0D9488] dark:text-teal-300 uppercase tracking-wider font-extrabold">
                Warung Sembako &amp; Sayur Adhi Jaya
            </span>
            <span class="text-sm text-slate-900 dark:text-slate-100 font-extrabold truncate">Selamat Datang, {{ $userName }}</span>
        </div>
        <form action="{{ route('inventory.materials') }}" method="GET" class="relative flex-1 hidden lg:block">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[#0D9488] dark:text-teal-300 text-[18px]">search</span>
            <input name="q" type="text"
                   class="w-full h-10 pl-9 pr-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0D9488] transition-all"
                   placeholder="Cari komoditas sayur, bumbu, atau sembako..." />
        </form>
    </div>

    <div class="flex items-center gap-3 ml-6 lg:ml-8">
        <!-- Tombol Toggle Mode Gelap/Terang (Desktop) -->
        <button type="button"
                @click="isDark = window.toggleStokkuTheme()"
                class="w-10 h-10 rounded-full bg-teal-50 dark:bg-slate-950 text-[#0D9488] dark:text-amber-300 border border-slate-200 dark:border-slate-700 hover:bg-teal-100 dark:hover:bg-teal-950/60 flex items-center justify-center transition cursor-pointer shadow-xs"
                title="Ubah Mode Terang / Gelap">
            <span class="material-symbols-outlined text-[20px]" x-text="isDark ? 'light_mode' : 'dark_mode'">dark_mode</span>
        </button>

        @if(request()->routeIs('dashboard'))
            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-dashboard-date-picker'))"
                    title="Pilih Tanggal / Rentang Omzet"
                    class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-teal-50 hover:bg-teal-100 dark:bg-slate-950 dark:hover:bg-teal-950/60 text-slate-800 dark:text-slate-100 text-xs font-extrabold border border-slate-200 dark:border-slate-700 shadow-xs transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-[#0D9488] dark:text-teal-300">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </button>
        @else
            <a href="{{ route('dashboard', ['open_date_picker' => 1]) }}"
               title="Pilih Tanggal / Rentang Omzet di Dashboard"
               class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-teal-50 hover:bg-teal-100 dark:bg-slate-950 dark:hover:bg-teal-950/60 text-slate-800 dark:text-slate-100 text-xs font-extrabold border border-slate-200 dark:border-slate-700 shadow-xs transition">
                <span class="material-symbols-outlined text-[16px] text-[#0D9488] dark:text-teal-300">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </a>
        @endif

        <a href="{{ route('profile.edit') }}" title="Profil Akun"
           class="w-10 h-10 rounded-full bg-gradient-to-tr from-[#0D9488] to-[#0F766E] text-white flex items-center justify-center shadow-md shadow-teal-600/30 hover:opacity-90 transition border border-white/25">
            <span class="material-symbols-outlined text-[18px]">person</span>
        </a>
    </div>
</header>

<!-- =======================================================================
     FLOATING PILL BOTTOM BAR (SLEEK ICON-ONLY PILL) + TOMBOL BULAT AI "FALAH"
     Posisi & ukuran proporsional agar tidak terpotong di tepi layar mobile
     ======================================================================= -->
<div class="md:hidden fixed bottom-5 left-4 right-4 z-40 flex items-center justify-between gap-3 max-w-md mx-auto pb-safe pointer-events-none">
    @php
        $navIsDashboard = request()->routeIs('dashboard');
        $navIsInventory = request()->routeIs('inventory.materials') || request()->routeIs('inventory.index');
        $navIsPurchases = request()->routeIs('purchases.*') || request()->routeIs('inventory.shopping*');
        $navIsReports   = request()->routeIs('reports.*') || request()->routeIs('spk.*') || request()->routeIs('analysis.*');
    @endphp

    <!-- A. Kapsul Putih/Gelap Mengambang (Icon-Only Pill: Beranda, Stok, Belanja, Laporan / Prioritas) -->
    <nav aria-label="Navigasi Utama"
         class="pointer-events-auto min-w-0 flex-1 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-full px-2.5 sm:px-3 py-1.5 sm:py-2 shadow-[0_8px_30px_rgb(0,0,0,0.10)] border border-slate-200 dark:border-slate-700 flex items-center justify-between transition-colors duration-200">
        <x-nav-item variant="bottom" :href="route('dashboard')" icon="home" label="Beranda" :active="$navIsDashboard" />
        <x-nav-item variant="bottom" :href="route('inventory.materials')" icon="stock" label="Stok Warung" :active="$navIsInventory" />
        <x-nav-item variant="bottom" :href="route('purchases.index')" icon="shopping" label="Belanja Pasar" :active="$navIsPurchases" />
        @if($isOwner)
            <x-nav-item variant="bottom" :href="route('reports.index')" icon="report" label="Laporan" :active="$navIsReports" />
        @else
            <x-nav-item variant="bottom" :href="route('spk.index')" icon="priority" label="Prioritas Beli" :active="request()->routeIs('spk.*')" />
        @endif
    </nav>

    <!-- B. Tombol Launcher Melayang AI Falah di Kanan Bawah (Mobile) -->
    <button type="button"
            onclick="window.dispatchEvent(new CustomEvent('toggle-falah-ai'))"
            title="Buka AI Falah"
            aria-label="Buka AI Falah"
            class="falah-launcher-float pointer-events-auto w-14 h-14 rounded-full bg-gradient-to-tr from-[#0F766E] via-[#0D9488] to-emerald-500 hover:from-[#115E59] hover:to-[#0D9488] shadow-xl shadow-teal-700/35 ring-2 ring-white dark:ring-slate-800 flex items-center justify-center shrink-0 active:scale-95 transition-all cursor-pointer p-2">
        <img src="{{ asset('images/falah-mascot.png') }}"
             alt="Maskot AI Falah"
             class="w-full h-full object-contain select-none drop-shadow-xs" />
    </button>
</div>

<!-- Tombol Launcher Melayang AI Falah untuk Layar Desktop (>= md) -->
<button type="button"
        onclick="window.dispatchEvent(new CustomEvent('toggle-falah-ai'))"
        title="Buka AI Falah — Asisten Cerdas Warung Adhi Jaya"
        aria-label="Buka AI Falah"
        class="falah-launcher-float hidden md:flex fixed bottom-7 right-7 lg:bottom-8 lg:right-8 z-40 w-16 h-16 rounded-full bg-gradient-to-tr from-[#0F766E] via-[#0D9488] to-emerald-500 hover:from-[#115E59] hover:to-[#0D9488] shadow-xl shadow-teal-700/35 ring-2 ring-white dark:ring-slate-800 items-center justify-center hover:scale-105 active:scale-95 transition-all cursor-pointer p-2.5">
    <img src="{{ asset('images/falah-mascot.png') }}"
         alt="Maskot AI Falah"
         class="w-full h-full object-contain select-none drop-shadow-xs" />
</button>
