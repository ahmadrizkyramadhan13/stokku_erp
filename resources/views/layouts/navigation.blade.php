@php
    $user = Auth::user();
    $isOwner = $user ? $user->isOwner() : false;
    $userName = $user->name ?? 'Owner Adhi Jaya';
    $userRole = $isOwner ? 'Owner Warung' : 'Karyawan';
    try {
        $navNotifCount = \App\Models\Ingredient::whereIn('stock_status', ['habis', 'menipis'])->count();
    } catch (\Throwable $e) {
        $navNotifCount = 0;
    }
@endphp

@if(request()->routeIs('dashboard'))
<!-- =======================================================================
     MOBILE TOP BAR (< md) — HANYA HALAMAN DASHBOARD
     Menyatu 100% dengan status bar (#theme-color-meta: #0f6e57 light / #0c4034 dark)
     ======================================================================= -->
<header x-data="{ isDark: document.documentElement.classList.contains('dark') }"
        @stokku-theme-changed.window="isDark = $event.detail.dark"
        class="md:hidden sticky top-0 z-40 w-full bg-gradient-to-b from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] border-b border-[#0a4c3d]/40 dark:border-[#23272a] px-4 pt-[max(0.75rem,calc(env(safe-area-inset-top,0px)+0.5rem))] pb-3 transition-colors duration-200">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <x-stokku-logo class="w-9 h-9 shrink-0" />
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                <span class="text-base font-bold text-white tracking-tight whitespace-nowrap">
                    STOKKU ERP
                </span>
                <span class="px-2 py-0.5 rounded-full bg-white/18 border border-white/25 text-white text-[10px] font-semibold uppercase tracking-wider">
                    {{ $isOwner ? 'OWNER' : 'STAF' }}
                </span>
            </div>
        </a>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    @click="isDark = window.toggleStokkuTheme()"
                    aria-label="Ubah Mode Gelap atau Terang"
                    title="Ubah Mode Gelap / Terang"
                    class="w-9 h-9 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]" x-text="isDark ? 'light_mode' : 'dark_mode'">dark_mode</span>
            </button>

            <a href="{{ route('dashboard') }}#daftar-belanja"
               aria-label="Notifikasi Belanja"
               title="Lihat Pengingat Belanja"
               class="relative w-9 h-9 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95">
                <span class="material-symbols-outlined text-[19px]">notifications</span>
                @if($navNotifCount > 0)
                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-[#0f6e57] dark:ring-[#0c4034]"></span>
                @endif
            </a>

            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit"
                        aria-label="Keluar"
                        title="Keluar Aplikasi"
                        class="w-9 h-9 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">logout</span>
                </button>
            </form>
        </div>
    </div>
</header>
@endif

<!-- =======================================================================
     DESKTOP / IPAD FIXED LEFT SIDEBAR (>= md)
     Tema: Neutral Charcoal Dark (#141719) & Clean Light
     ======================================================================= -->
<aside class="hidden md:flex fixed left-0 top-0 h-full w-64 lg:w-72 bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] border-r border-[#d7e0df] dark:border-[#23272a] z-50 flex-col justify-between select-none transition-colors duration-200">
    <div class="flex flex-col overflow-y-auto">
        <!-- Brand Header -->
        <a href="{{ route('dashboard') }}" class="px-4 py-5 lg:px-5 flex items-center gap-2.5 hover:opacity-95 transition-opacity">
            <x-stokku-logo class="w-10 h-10" />
            <div class="flex flex-col min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-nowrap">
                    <span class="text-[15px] text-slate-900 dark:text-[#f1f5f4] font-bold tracking-tight whitespace-nowrap shrink-0">STOKKU ERP</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 border border-emerald-200/80 dark:border-[#22c593]/25 text-emerald-700 dark:text-[#22c593] text-[10px] font-semibold whitespace-nowrap shrink-0">Adhi Jaya</span>
                </div>
                <span class="text-[11px] text-slate-500 dark:text-[#8e9996] truncate mt-0.5">Manajemen Stok &amp; Belanja Warung</span>
            </div>
        </a>

        <!-- Active User & Shift Badge -->
        <div class="mx-4 lg:mx-5 mb-4 p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                <div class="flex flex-col truncate">
                    <span class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] truncate">{{ $userName }}</span>
                    <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">{{ $userRole }} &bull; Aktif</span>
                </div>
            </div>
            <span class="material-symbols-outlined text-[#0b7a5c] dark:text-[#22c593] text-[18px] shrink-0">verified</span>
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
    <div class="p-4 lg:p-5 flex flex-col gap-3 border-t border-[#d7e0df] dark:border-[#23272a]">
        <div class="flex flex-col gap-1.5 p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a]">
            <div class="flex items-center justify-between text-slate-600 dark:text-[#8e9996]">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-[#0b7a5c] dark:text-[#22c593]">sync</span>
                    <span class="text-[11px]">Sinkronisasi Stok</span>
                </div>
                <span class="text-[11px] font-semibold text-slate-800 dark:text-[#f1f5f4] tabular-nums">{{ now()->format('H:i') }} WIB</span>
            </div>
            <div class="flex items-center justify-between text-slate-600 dark:text-[#8e9996]">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-emerald-600 dark:text-[#22c593]">chat</span>
                    <span class="text-[11px]">Rekap WA</span>
                </div>
                <span class="text-[11px] text-emerald-700 dark:text-[#22c593] font-semibold tabular-nums">23:00 Siap Kirim</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-rose-50/80 dark:bg-[#1c2023] text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 dark:hover:text-white border border-rose-200/80 dark:border-[#23272a] hover:border-rose-600 transition-colors text-xs font-semibold active:scale-[0.98] cursor-pointer">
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
        class="hidden md:flex fixed top-0 md:left-64 lg:left-72 right-0 h-16 bg-white/95 dark:bg-[#141719]/95 backdrop-blur-md border-b border-[#d7e0df] dark:border-[#23272a] z-40 items-center justify-between px-6 transition-colors duration-200">
    <div class="flex items-center gap-6 flex-1 max-w-2xl mr-4">
        <div class="flex flex-col min-w-0">
            <span class="text-[11px] text-[#0b7a5c] dark:text-[#22c593] font-semibold">
                Warung Sembako &amp; Sayur Adhi Jaya
            </span>
            <span class="text-sm text-slate-900 dark:text-[#f1f5f4] font-semibold truncate">Selamat Datang, {{ $userName }}</span>
        </div>
        <form action="{{ route('inventory.materials') }}" method="GET" class="relative flex-1 hidden lg:block">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8e9996] text-[18px]">search</span>
            <input name="q" type="text"
                   class="w-full h-10 pl-9 pr-4 rounded-xl bg-slate-50 dark:bg-[#101315] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#22c593]/25 focus:border-[#22c593] transition-colors"
                   placeholder="Cari komoditas sayur, bumbu, atau sembako..." />
        </form>
    </div>

    <div class="flex items-center gap-2.5 ml-6 lg:ml-8">
        <!-- Segmented pill Tema (Matahari | Bulan) - sama seperti halaman login, sinkron dengan localStorage 'stokku_theme' -->
        <div class="inline-flex bg-[#e6eded] dark:bg-[#1c2023] rounded-full p-[3px]" role="group" aria-label="Tema">
            <button type="button"
                    @click="if (isDark) isDark = window.toggleStokkuTheme()"
                    :aria-pressed="(!isDark).toString()"
                    :class="!isDark ? 'bg-white text-slate-900 shadow-[0_1px_4px_rgba(0,0,0,0.2)]' : 'bg-transparent text-[#8e9996]'"
                    class="w-8 h-8 rounded-full grid place-items-center cursor-pointer transition-colors"
                    aria-label="Tema terang" title="Tema terang">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            <button type="button"
                    @click="if (!isDark) isDark = window.toggleStokkuTheme()"
                    :aria-pressed="isDark.toString()"
                    :class="isDark ? 'bg-[#141719] text-[#f1f5f4] shadow-[0_1px_4px_rgba(0,0,0,0.35)]' : 'bg-transparent text-[#4b5a6a]'"
                    class="w-8 h-8 rounded-full grid place-items-center cursor-pointer transition-colors"
                    aria-label="Tema gelap" title="Tema gelap">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/></svg>
            </button>
        </div>

        <!-- Lonceng notifikasi (titik merah bila ada stok habis / menipis) -->
        <a href="{{ route('dashboard') }}#daftar-belanja"
           title="Lihat Pengingat Belanja" aria-label="Notifikasi Belanja"
           class="relative w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-slate-700 dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-[19px]">notifications</span>
            @if($navNotifCount > 0)
                <span class="absolute top-2 right-2.5 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-[#141719]"></span>
            @endif
        </a>

        @if(request()->routeIs('dashboard'))
            <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-dashboard-date-picker'))"
                    title="Pilih Tanggal / Rentang Omzet"
                    class="flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-slate-800 dark:text-[#f1f5f4] text-xs font-semibold border border-[#d7e0df] dark:border-[#23272a] transition-colors cursor-pointer tabular-nums">
                <span class="material-symbols-outlined text-[16px] text-[#0b7a5c] dark:text-[#22c593]">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </button>
        @else
            <a href="{{ route('dashboard', ['open_date_picker' => 1]) }}"
               title="Pilih Tanggal / Rentang Omzet di Dashboard"
               class="flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-slate-800 dark:text-[#f1f5f4] text-xs font-semibold border border-[#d7e0df] dark:border-[#23272a] transition-colors tabular-nums">
                <span class="material-symbols-outlined text-[16px] text-[#0b7a5c] dark:text-[#22c593]">calendar_today</span>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </a>
        @endif

        <a href="{{ route('profile.edit') }}" title="Profil Akun"
           class="w-10 h-10 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] text-white flex items-center justify-center transition-colors border border-[#0f8a6c] dark:border-[#0f8a6c]">
            <span class="material-symbols-outlined text-[18px]">person</span>
        </a>
    </div>
</header>

<!-- =======================================================================
     SOFT BOTTOM GRADIENT FADE / BLUR SCRIM (MOBILE < md)
     Memudarkan konten yang di-scroll di belakang floating bottom navbar
     ======================================================================= -->
<div aria-hidden="true"
     class="md:hidden pointer-events-none fixed inset-x-0 bottom-0 z-30 h-24 bg-gradient-to-t from-[#f4f8f8] via-[#f4f8f8]/85 to-transparent dark:from-[#0b0d0e] dark:via-[#0b0d0e]/85 dark:to-transparent">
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
         class="pointer-events-auto min-w-0 flex-1 h-[58px] bg-white/82 dark:bg-[#141719]/90 backdrop-blur-xl saturate-150 rounded-full p-1.5 shadow-[0_8px_28px_rgba(15,23,42,0.12)] dark:shadow-[0_12px_34px_rgba(0,0,0,0.65)] border border-white/90 dark:border-[#23272a] ring-1 ring-slate-900/[0.07] dark:ring-0 grid grid-cols-4 gap-1 items-center transition-colors duration-200">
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
            class="pointer-events-auto w-[58px] h-[58px] rounded-full bg-gradient-to-tr from-[#0f8a6c] to-[#10b981] dark:bg-none dark:bg-[#141719] dark:border dark:border-emerald-500/40 hover:opacity-95 shadow-[0_8px_22px_rgba(15,23,42,0.16)] dark:shadow-black/50 ring-2 ring-white/95 dark:ring-0 flex items-center justify-center shrink-0 active:scale-95 transition-transform cursor-pointer p-2">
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
        class="hidden md:flex fixed bottom-6 right-6 lg:bottom-6 lg:right-6 z-40 w-14 h-14 rounded-full bg-gradient-to-tr from-[#0f8a6c] to-[#10b981] dark:bg-none dark:bg-[#141719] dark:border dark:border-emerald-500/40 hover:opacity-95 shadow-[0_10px_24px_rgba(15,23,42,0.16)] dark:shadow-black/50 ring-2 ring-white dark:ring-0 items-center justify-center active:scale-95 transition-transform cursor-pointer p-2">
    <img src="{{ asset('images/falah-mascot.png') }}"
         alt="Maskot AI Falah"
         class="w-full h-full object-contain select-none drop-shadow-xs" />
</button>
