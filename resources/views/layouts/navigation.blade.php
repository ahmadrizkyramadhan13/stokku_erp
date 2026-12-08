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
<aside class="hidden md:flex fixed left-0 top-0 h-full w-64 lg:w-72 bg-white dark:bg-[#121617] text-slate-700 dark:text-[#8E989E] border-r border-[#E2E8F0] dark:border-[#262D30] z-50 flex-col justify-between select-none transition-colors duration-200">
    <div class="flex flex-col overflow-y-auto">
        <!-- Brand Header -->
        <a href="{{ route('dashboard') }}" class="px-4 py-5 lg:px-5 flex items-center gap-2.5 hover:opacity-95 transition-opacity">
            <div class="w-9 h-9 rounded-xl bg-[#0F766E] dark:bg-[#0D463F] border border-[#0F766E] dark:border-[#165E54] flex items-center justify-center text-white shrink-0">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
            </div>
            <div class="flex flex-col min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-nowrap">
                    <span class="text-[15px] text-slate-900 dark:text-[#ECEEEF] font-bold tracking-tight whitespace-nowrap shrink-0">STOKKU ERP</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#0B3B35] border border-emerald-200/80 dark:border-[#165E54] text-emerald-700 dark:text-emerald-300 text-[10px] font-semibold whitespace-nowrap shrink-0">Adhi Jaya</span>
                </div>
                <span class="text-[11px] text-slate-500 dark:text-[#8E989E] truncate mt-0.5">Manajemen Stok &amp; Belanja Warung</span>
            </div>
        </a>

        <!-- Active User & Shift Badge -->
        <div class="mx-4 lg:mx-5 mb-4 p-3 rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                <div class="flex flex-col truncate">
                    <span class="text-xs font-semibold text-slate-800 dark:text-[#ECEEEF] truncate">{{ $userName }}</span>
                    <span class="text-[11px] text-slate-500 dark:text-[#8E989E]">{{ $userRole }} &bull; Aktif</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[#0F766E] dark:text-teal-400 text-[18px] shrink-0">verified</span>
        </div>

        <!-- Sidebar Navigation Links (5 Menu Utama Bersih & Aktif) -->
        <nav class="px-3 lg:px-4 flex flex-col gap-1" aria-label="Menu Utama">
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
    <div class="p-4 lg:p-5 flex flex-col gap-3 border-t border-[#E2E8F0] dark:border-[#262D30]">
        <div class="flex flex-col gap-1.5 p-3 rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30]">
            <div class="flex items-center justify-between text-slate-600 dark:text-[#8E989E]">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-[#0D9488] dark:text-teal-400">sync</span>
                    <span class="text-[11px]">Sinkronisasi Stok</span>
                </div>
                <span class="text-[11px] font-semibold text-slate-800 dark:text-[#ECEEEF] tabular-nums">{{ now()->format('H:i') }} WIB</span>
            </div>
            <div class="flex items-center justify-between text-slate-600 dark:text-[#8E989E]">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-emerald-600 dark:text-emerald-400">chat</span>
                    <span class="text-[11px]">Rekap WA</span>
                </div>
                <span class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold tabular-nums">23:00 Siap Kirim</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-rose-50/80 dark:bg-[#1A1F21] text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 dark:hover:text-white border border-rose-200/80 dark:border-[#262D30] hover:border-rose-600 transition-colors text-xs font-semibold active:scale-[0.98] cursor-pointer">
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
        class="hidden md:flex fixed top-0 md:left-64 lg:left-72 right-0 h-16 bg-white/95 dark:bg-[#121617]/95 backdrop-blur-md border-b border-[#E2E8F0] dark:border-[#262D30] z-40 items-center justify-between px-6 transition-colors duration-200">
    <div class="flex items-center gap-6 flex-1 max-w-2xl mr-4">
        <div class="flex flex-col min-w-0">
            <span class="text-[11px] text-[#0F766E] dark:text-teal-400 font-semibold">
                Warung Sembako &amp; Sayur Adhi Jaya
            </span>
            <span class="text-sm text-slate-900 dark:text-[#ECEEEF] font-semibold truncate">Selamat Datang, {{ $userName }}</span>
        </div>
        <form action="{{ route('inventory.materials') }}" method="GET" class="relative flex-1 hidden lg:block">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8E989E] text-[18px]">search</span>
            <input name="q" type="text"
                   class="w-full h-10 pl-9 pr-4 rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] text-xs font-medium text-slate-900 dark:text-[#ECEEEF] placeholder:text-slate-400 dark:placeholder:text-[#8E989E] focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30 focus:border-[#0D9488] transition-colors"
                   placeholder="Cari komoditas sayur, bumbu, atau sembako..." />
        </form>
    </div>

    <div class="flex items-center gap-2.5 ml-6 lg:ml-8">
        <!-- Tombol Toggle Mode Gelap/Terang (Desktop) -->
        <button type="button"
                @click="isDark = window.toggleStokkuTheme()"
                class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-[#1A1F21] text-slate-700 dark:text-amber-300 border border-[#E2E8F0] dark:border-[#262D30] hover:bg-slate-100 dark:hover:bg-[#22282B] flex items-center justify-center transition-colors cursor-pointer"
                title="Ubah Mode Terang / Gelap">
            <span class="material-symbols-outlined text-[19px]" x-text="isDark ? 'light_mode' : 'dark_mode'">dark_mode</span>
        </button>

        @if(request()->routeIs('dashboard'))
            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-dashboard-date-picker'))"
                    title="Pilih Tanggal / Rentang Omzet"
                    class="flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] text-xs font-semibold border border-[#E2E8F0] dark:border-[#262D30] transition-colors cursor-pointer tabular-nums">
                <span class="material-symbols-outlined text-[16px] text-[#0F766E] dark:text-teal-400">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </button>
        @else
            <a href="{{ route('dashboard', ['open_date_picker' => 1]) }}"
               title="Pilih Tanggal / Rentang Omzet di Dashboard"
               class="flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] text-xs font-semibold border border-[#E2E8F0] dark:border-[#262D30] transition-colors tabular-nums">
                <span class="material-symbols-outlined text-[16px] text-[#0F766E] dark:text-teal-400">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </a>
        @endif

        <a href="{{ route('profile.edit') }}" title="Profil Akun"
           class="w-10 h-10 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] text-white flex items-center justify-center transition-colors border border-[#0F766E] dark:border-[#165E54]">
            <span class="material-symbols-outlined text-[18px]">person</span>
        </a>
    </div>
</header>

<!-- =======================================================================
     SOFT BOTTOM GRADIENT FADE / BLUR SCRIM (MOBILE < md)
     Memudarkan konten yang di-scroll di belakang floating bottom navbar
     ======================================================================= -->
<div aria-hidden="true"
     class="md:hidden pointer-events-none fixed inset-x-0 bottom-0 z-30 h-24 bg-gradient-to-t from-[#EEF2F6] via-[#EEF2F6]/85 to-transparent dark:from-[#0B0E0F] dark:via-[#0B0E0F]/85 dark:to-transparent">
    <div class="absolute inset-x-0 bottom-0 h-12 backdrop-blur-[2px] [mask-image:linear-gradient(to_top,black,transparent)]"></div>
</div>

<!-- =======================================================================
     FLOATING PILL BOTTOM BAR ALA TELEGRAM + TOMBOL BULAT AI "FALAH" (DIAM)
     Terkunci proporsional dekat tepi bawah di semua ukuran layar HP
     ======================================================================= -->
<div class="md:hidden fixed floating-bottom-offset left-3.5 right-3.5 sm:left-4 sm:right-4 z-40 flex items-center justify-between gap-2.5 max-w-lg mx-auto pointer-events-none">
    @php
        $navIsDashboard = request()->routeIs('dashboard');
        $navIsInventory = request()->routeIs('inventory.materials') || request()->routeIs('inventory.index');
        $navIsPurchases = request()->routeIs('purchases.*') || request()->routeIs('inventory.shopping*');
        $navIsReports   = request()->routeIs('reports.*') || request()->routeIs('spk.*') || request()->routeIs('analysis.*');
    @endphp

    <!-- A. Kapsul Frosted Glass Mengambang (Ikon + Teks: Beranda, Stok, Belanja, Laporan / Prioritas) -->
    <nav aria-label="Navigasi Utama"
         class="pointer-events-auto min-w-0 flex-1 h-[58px] bg-white/82 dark:bg-[#14191B]/85 backdrop-blur-xl saturate-150 rounded-full p-1.5 shadow-[0_8px_28px_rgba(15,23,42,0.12)] dark:shadow-[0_12px_34px_rgba(0,0,0,0.65)] border border-white/90 dark:border-white/10 ring-1 ring-slate-900/[0.07] dark:ring-0 grid grid-cols-4 gap-1 items-center transition-colors duration-200">
        <x-nav-item variant="bottom" :href="route('dashboard')" icon="home" label="Beranda" :active="$navIsDashboard" />
        <x-nav-item variant="bottom" :href="route('inventory.materials')" icon="stock" label="Stok" :active="$navIsInventory" />
        <x-nav-item variant="bottom" :href="route('purchases.index')" icon="shopping" label="Belanja" :active="$navIsPurchases" />
        @if($isOwner)
            <x-nav-item variant="bottom" :href="route('reports.index')" icon="report" label="Laporan" :active="$navIsReports" />
        @else
            <x-nav-item variant="bottom" :href="route('spk.index')" icon="priority" label="Prioritas" :active="request()->routeIs('spk.*')" />
        @endif
    </nav>

    <!-- B. Tombol Launcher Bulat AI Falah di Kanan Bawah (Mobile — Diam Total & Sejajar Tinggi 58px) -->
    <button type="button"
            onclick="window.dispatchEvent(new CustomEvent('toggle-falah-ai'))"
            title="Buka AI Falah"
            aria-label="Buka AI Falah"
            class="pointer-events-auto w-[58px] h-[58px] rounded-full bg-gradient-to-tr from-[#0F766E] to-[#0D9488] dark:from-[#0B3B35] dark:to-[#0D463F] hover:opacity-95 shadow-[0_8px_22px_rgba(15,23,42,0.16)] dark:shadow-[0_12px_30px_rgba(0,0,0,0.65)] ring-2 ring-white/95 dark:ring-[#165E54] flex items-center justify-center shrink-0 active:scale-95 transition-transform cursor-pointer p-2">
        <img src="{{ asset('images/falah-mascot.png') }}"
             alt="Maskot AI Falah"
             class="w-full h-full object-contain select-none drop-shadow-xs" />
    </button>
</div>

<!-- Tombol Launcher Bulat AI Falah untuk Layar Desktop (>= md — Diam Total) -->
<button type="button"
        onclick="window.dispatchEvent(new CustomEvent('toggle-falah-ai'))"
        title="Buka AI Falah — Asisten Cerdas Warung Adhi Jaya"
        aria-label="Buka AI Falah"
        class="hidden md:flex fixed bottom-7 right-7 lg:bottom-8 lg:right-8 z-40 w-16 h-16 rounded-full bg-gradient-to-tr from-[#0F766E] to-[#0D9488] dark:from-[#0B3B35] dark:to-[#0D463F] hover:opacity-95 shadow-[0_10px_24px_rgba(15,23,42,0.16)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.65)] ring-2 ring-white dark:ring-[#165E54] items-center justify-center active:scale-95 transition-transform cursor-pointer p-2.5">
    <img src="{{ asset('images/falah-mascot.png') }}"
         alt="Maskot AI Falah"
         class="w-full h-full object-contain select-none drop-shadow-xs" />
</button>
