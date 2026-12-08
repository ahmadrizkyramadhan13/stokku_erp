<x-app-layout>
    @php
        $user = Auth::user();
        $isOwner = $user ? $user->isOwner() : false;
        $userName = $user?->name ?? 'Pengguna Adhi Jaya';
        $sawItems = collect($sawItems ?? []);
        $criticalItems = collect($criticalItems ?? []);
        $fifoItems = collect($fifoItems ?? []);
        $estimatedModal = (float) ($estimatedModal ?? 0);
        $kpi = $kpi ?? [
            'period_label' => 'Hari Ini',
            'current_period' => 'today',
            'revenue' => 0,
            'pengeluaran' => 0,
            'profit' => 0,
            'margin_percent' => 0,
        ];
        $topSaw = $sawItems->first();
        $habisCount = $sawItems->where('stock_status', 'habis')->count();
        $menipisCount = $sawItems->where('stock_status', 'menipis')->count();

        $categoryGroupsMeta = [
            'Sayur & Buah Segar' => [
                'code'  => 'A',
                'tab'   => 'Sayur & Buah',
                'title' => 'Sayur & Buah Segar',
                'desc'  => 'Komoditas segar harian warung',
                'icon'  => 'eco',
            ],
            'Bumbu Dapur & Rempah' => [
                'code'  => 'B',
                'tab'   => 'Bumbu Dapur',
                'title' => 'Bumbu Dapur & Rempah',
                'desc'  => 'Bawang, cabai, rimpang, daun rempah & bumbu kemasan',
                'icon'  => 'nutrition',
            ],
            'Minyak, Saus & Kecap' => [
                'code'  => 'C',
                'tab'   => 'Minyak & Kecap',
                'title' => 'Minyak Goreng, Saus & Kecap',
                'desc'  => 'Minyak goreng pouch/botol, saus, kecap & cuka',
                'icon'  => 'water_drop',
            ],
            'Sembako & Bahan Pokok' => [
                'code'  => 'D',
                'tab'   => 'Sembako & Mie',
                'title' => 'Sembako, Tepung & Bahan Pokok',
                'desc'  => 'Beras, telur, mie, tepung, gula & penyedap',
                'icon'  => 'grain',
            ],
            'Lauk, Minuman & Rumah Tangga' => [
                'code'  => 'E',
                'tab'   => 'Lainnya',
                'title' => 'Lauk, Minuman, Es & Rumah Tangga',
                'desc'  => 'Ikan asin, frozen, air galon/dus, es batu, sabun & LPG',
                'icon'  => 'inventory_2',
            ],
        ];

        $waLines = [
            "*LAPORAN TUTUP WARUNG - ADHI JAYA*",
            "Warung Sembako & Sayur Adhi Jaya • " . now()->translatedFormat('d F Y (H:i)') . " WIB",
            "",
        ];
        if ($isOwner) {
            $waLines[] = "*Ringkasan Keuangan (" . ($kpi['period_label'] ?? 'Hari Ini') . "):*";
            $waLines[] = "• Total Omzet Warung: Rp " . number_format((float) ($kpi['revenue'] ?? 0), 0, ',', '.');
            $waLines[] = "• Kulakan Pasar: Rp " . number_format((float) ($kpi['pengeluaran'] ?? 0), 0, ',', '.');
            $waLines[] = "• Untung Bersih Warung: Rp " . number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.');
            $waLines[] = "";
        }
        $waLines[] = "*Daftar Prioritas Belanja Besok:*";
        foreach ($sawItems->take(5) as $idx => $wItem) {
            $wName = $wItem->name ?? $wItem->nama_barang ?? '-';
            $wStatus = strtoupper((string) ($wItem->stock_status ?? $wItem->status ?? 'AMAN'));
            $wQty = $wItem->recommended_restock_qty ?? 0;
            $wUnit = $wItem->unit ?? 'Kg';
            $waLines[] = ($idx + 1) . ". {$wName} ({$wStatus}) -> Beli {$wQty} {$wUnit}";
        }
        $waUrl = 'https://wa.me/6281234567890?text=' . rawurlencode(implode("\n", $waLines));
    @endphp

    <div x-data="{
            hideBalance: false,
            isDark: document.documentElement.classList.contains('dark'),
            searchQuery: '',
            selectedCategory: 'ALL',
            showDatePickerModal: {{ (request()->boolean('open_date_picker') || $errors->hasAny(['date', 'start_date', 'end_date'])) ? 'true' : 'false' }},
            dateMode: @js($kpi['date_mode'] ?? 'single'),
            filterSingleDate: @js($kpi['start_date'] ?? now()->toDateString()),
            filterStartDate: @js($kpi['start_date'] ?? now()->toDateString()),
            filterEndDate: @js($kpi['end_date'] ?? now()->toDateString()),
            openSections: {
                'Sayur & Buah Segar': true,
                'Bumbu Dapur & Rempah': false,
                'Minyak, Saus & Kecap': false,
                'Sembako & Bahan Pokok': false,
                'Lauk, Minuman & Rumah Tangga': false
            },
            toggleSection(cat) {
                this.openSections[cat] = !this.openSections[cat];
            },
            isSectionOpen(cat) {
                if (this.searchQuery.trim() !== '') return true;
                if (this.selectedCategory !== 'ALL' && this.selectedCategory !== 'KRITIS') {
                    return this.selectedCategory === cat;
                }
                if (this.selectedCategory === 'KRITIS') return true;
                return !!this.openSections[cat];
            },
            expandAll(state) {
                Object.keys(this.openSections).forEach(k => this.openSections[k] = state);
            },
            matchesItem(name, kategori, status, isFifo, unit) {
                if (this.selectedCategory === 'KRITIS') {
                    if (status !== 'habis' && status !== 'menipis' && !isFifo) return false;
                } else if (this.selectedCategory !== 'ALL') {
                    if (kategori !== this.selectedCategory) return false;
                }
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return true;
                return String(name).toLowerCase().includes(q)
                    || String(kategori).toLowerCase().includes(q)
                    || String(unit).toLowerCase().includes(q);
            }
        }"
        @stokku-theme-changed.window="isDark = $event.detail.dark"
        @open-dashboard-date-picker.window="showDatePickerModal = true"
        class="flex flex-col w-full gap-5 pb-4">

        {{-- ===================================================================
             1. HERO BANNER HIJAU EMERALD/TEAL STOKKU ERP + KARTU UTAMA OMZET
             Konsisten tampil melengkung rapi di Mobile maupun Desktop
             =================================================================== --}}
        <section class="relative -mx-4 sm:-mx-5 md:mx-0 -mt-3 md:mt-0 px-4 sm:px-5 md:p-6 pt-safe md:pt-6 pb-6 rounded-b-[2.25rem] md:rounded-3xl bg-gradient-to-b from-[#0D9488] to-[#0F766E] dark:from-[#0D463F] dark:to-[#0B3B35] border-b md:border border-[#0F766E]/25 dark:border-[#165E54] shadow-[0_2px_8px_rgba(15,23,42,0.05)] dark:shadow-none">
            <!-- Baris Atas Header Banner Hijau: Ikon Toko Bulat + STOKKU ERP + Badge Role (Kiri) & 3 Tombol Ikon Bulat (Kanan) -->
            <div class="flex items-center justify-between gap-3 pt-1 md:pt-0 mb-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                        <span class="material-symbols-outlined text-[20px]">storefront</span>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                        <span class="text-base sm:text-lg font-bold text-white tracking-tight whitespace-nowrap">
                            STOKKU ERP
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white/18 border border-white/25 text-white text-[10px] font-semibold uppercase tracking-wider">
                            {{ $isOwner ? 'OWNER' : 'STAF' }}
                        </span>
                    </div>
                </div>

                <!-- 3 Tombol Ikon Bulat Transparan (Dark Mode, Notifikasi, Logout) -->
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="isDark = window.toggleStokkuTheme()"
                            aria-label="Ubah Mode Gelap atau Terang"
                            title="Ubah Mode Gelap / Terang"
                            class="w-10 h-10 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]" x-text="isDark ? 'light_mode' : 'dark_mode'">dark_mode</span>
                    </button>

                    <a href="#daftar-belanja"
                       @click.prevent="document.getElementById('daftar-belanja')?.scrollIntoView({ behavior: 'smooth' })"
                       aria-label="Notifikasi Belanja"
                       title="Lihat Prioritas Belanja"
                       class="relative w-10 h-10 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">notifications</span>
                        @if(($habisCount + $menipisCount) > 0)
                            <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-[#0D9488] dark:ring-[#0D463F]"></span>
                        @endif
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit"
                                aria-label="Keluar"
                                title="Keluar Aplikasi"
                                class="w-10 h-10 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]">logout</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- KARTU PUTIH / MATTE DARK UTAMA DI DALAM BANNER HIJAU -->
            @if($isOwner)
                {{-- KARTU UTAMA OWNER: TOTAL OMZET & LABA BERSIH --}}
                <div class="bg-white dark:bg-[#121617] rounded-2xl md:rounded-3xl p-4 sm:p-5 md:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.06)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-[#1A1F21] border border-teal-200/70 dark:border-[#262D30] text-[#0F766E] dark:text-teal-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                            </span>
                            <span class="text-slate-600 dark:text-[#8E989E] font-semibold text-xs whitespace-nowrap">
                                TOTAL OMZET WARUNG
                            </span>
                            <button type="button"
                                    @click="hideBalance = !hideBalance"
                                    class="text-slate-400 dark:text-[#8E989E] hover:text-[#0F766E] dark:hover:text-[#ECEEEF] flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                    title="Sembunyikan atau Tampilkan Nominal">
                                <span class="material-symbols-outlined text-[17px]" x-text="hideBalance ? 'visibility_off' : 'visibility'">visibility</span>
                            </button>
                        </div>

                        <!-- Dropdown Kapsul Periode + Filter Tanggal Historis -->
                        <div x-data="{ openPeriod: false }" class="relative shrink-0">
                            <button @click="openPeriod = !openPeriod"
                                    type="button"
                                    class="bg-slate-50 dark:bg-[#1A1F21] hover:bg-slate-100 dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] rounded-full px-3 py-1.5 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-outlined text-[14px] text-[#0F766E] dark:text-teal-400">calendar_today</span>
                                <span>{{ $kpi['period_label'] ?? 'Hari Ini' }}</span>
                                <span class="material-symbols-outlined text-[15px] text-slate-500 dark:text-[#8E989E]">expand_more</span>
                            </button>
                            <div x-show="openPeriod"
                                 @click.away="openPeriod = false"
                                 style="display: none;"
                                 class="absolute right-0 mt-1.5 w-52 bg-white dark:bg-[#121617] text-slate-900 dark:text-[#ECEEEF] rounded-2xl shadow-xl dark:shadow-[0_16px_40px_rgba(0,0,0,0.7)] border border-[#E2E8F0] dark:border-[#262D30] z-50 overflow-hidden py-1">
                                <a href="?period=today" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'today' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1A1F21]' }}">Hari Ini</a>
                                <a href="?period=yesterday" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'yesterday' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1A1F21]' }}">Kemarin</a>
                                <a href="?period=this_week" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_week' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1A1F21]' }}">Minggu Ini</a>
                                <a href="?period=this_month" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_month' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1A1F21]' }}">Bulan Ini</a>
                                <div class="my-1 border-t border-[#E2E8F0] dark:border-[#262D30]"></div>
                                <button type="button"
                                        @click="openPeriod = false; showDatePickerModal = true"
                                        class="w-full text-left px-3.5 py-2 text-xs font-semibold flex items-center gap-1.5 cursor-pointer {{ ($kpi['current_period'] ?? 'today') === 'custom' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white' : 'text-[#0F766E] dark:text-teal-400 hover:bg-slate-50 dark:hover:bg-[#1A1F21]' }}">
                                    <span class="material-symbols-outlined text-[15px]">date_range</span>
                                    <span>Pilih Tanggal / Rentang</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Angka Omzet Utama + Badge Margin -->
                    <div class="mt-3 flex items-center gap-3 flex-wrap">
                        <span x-show="!hideBalance" class="text-slate-900 dark:text-[#ECEEEF] text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight tabular-nums">
                            Rp {{ number_format((float) ($kpi['revenue'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span x-show="hideBalance" style="display: none;" class="text-slate-900 dark:text-[#ECEEEF] text-2xl sm:text-3xl md:text-4xl font-bold tracking-widest tabular-nums">
                            Rp &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;
                        </span>

                        <span class="bg-emerald-50 dark:bg-[#0B3B35] text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-[#165E54] text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                                <polyline points="16 7 22 7 22 13"/>
                            </svg>
                            <span>Margin {{ $kpi['margin_percent'] ?? 0 }}%</span>
                        </span>
                    </div>

                    <!-- Baris Sub-info -->
                    <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-[#8E989E] font-medium">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>Untung Bersih:</span>
                            <strong class="text-emerald-700 dark:text-emerald-400 font-semibold tabular-nums" x-text="hideBalance ? 'Rp ••••••' : 'Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}'">
                                Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}
                            </strong>
                        </span>

                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-[#8E989E] font-medium">
                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                            <span>Kulakan Pasar:</span>
                            <strong class="text-rose-700 dark:text-rose-400 font-semibold tabular-nums" x-text="hideBalance ? 'Rp ••••••' : 'Rp {{ number_format((float) ($kpi['pengeluaran'] ?? 0), 0, ',', '.') }}'">
                                Rp {{ number_format((float) ($kpi['pengeluaran'] ?? 0), 0, ',', '.') }}
                            </strong>
                        </span>
                    </div>

                    <!-- 2 Tombol Aksi Utama Sejajar (Identitas Hijau Emerald/Teal STOKKU ERP) -->
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('purchases.index') }}"
                           class="bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] text-white border border-[#0F766E] dark:border-[#165E54] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">add_card</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-white/80 leading-tight block truncate">Top Up Stok</span>
                                <span class="text-xs font-semibold text-white leading-tight block truncate">Catat Kulakan</span>
                            </div>
                        </a>

                        <a href="{{ route('reports.index') }}"
                           class="bg-slate-50 hover:bg-teal-50/60 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-[#0F766E] dark:bg-[#0D463F] border border-[#0F766E] dark:border-[#165E54] text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">monitoring</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-[#0F766E] dark:text-teal-400 leading-tight block truncate">Rekap &amp; PDF</span>
                                <span class="text-xs font-semibold text-slate-900 dark:text-[#ECEEEF] leading-tight block truncate">Tarik Laporan</span>
                            </div>
                        </a>
                    </div>
                </div>
            @else
                <!-- KARTU UTAMA STAF GUDANG: RINGKASAN TUGAS & STOK HARIAN -->
                <div class="bg-white dark:bg-[#121617] rounded-2xl md:rounded-3xl p-4 sm:p-5 md:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.06)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0] dark:border-[#262D30]">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-[#1A1F21] border border-teal-200/70 dark:border-[#262D30] text-[#0F766E] dark:text-teal-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">inventory_2</span>
                            </span>
                            <span class="text-slate-800 dark:text-[#ECEEEF] font-semibold text-xs sm:text-sm whitespace-nowrap">
                                RINGKASAN TUGAS &amp; STOK HARIAN
                            </span>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-[#8E989E] tabular-nums">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('inventory.materials') }}"
                           class="bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] text-white border border-[#0F766E] dark:border-[#165E54] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-white/80 leading-tight block truncate">Cek Rak Warung</span>
                                <span class="text-xs font-semibold text-white leading-tight block truncate">Cek Stok Rak</span>
                            </div>
                        </a>

                        <a href="{{ route('purchases.index') }}"
                           class="bg-slate-50 hover:bg-teal-50/60 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-900 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-[#0F766E] dark:bg-[#0D463F] border border-[#0F766E] dark:border-[#165E54] text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-medium text-[#0F766E] dark:text-teal-400 truncate">Kulakan Pasar</div>
                                <div class="text-xs font-semibold text-slate-900 dark:text-[#ECEEEF] truncate">Catat Barang Masuk</div>
                            </div>
                        </a>
                    </div>
                </div>
            @endif
        </section>

        {{-- ===================================================================
             2. RINGKASAN STOK & FIFO DI FIRST FOLD (3 KARTU METRIK SEJAJAR)
             =================================================================== --}}
        <section aria-label="Ringkasan Kondisi Stok" class="grid grid-cols-3 gap-3 sm:gap-4">
            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#121617] hover:bg-slate-50 dark:hover:bg-[#1A1F21] hover:border-rose-300 dark:hover:border-rose-500/45 border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl p-3.5 sm:p-4 text-left transition-colors cursor-pointer shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-medium text-slate-600 dark:text-[#8E989E] truncate">Stok Habis</span>
                    <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-bold text-rose-600 dark:text-rose-400 tabular-nums">{{ $habisCount }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E]">Barang</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-rose-600/90 dark:text-rose-400/90 font-medium block mt-0.5 truncate">Wajib kulakan</span>
            </button>

            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#121617] hover:bg-slate-50 dark:hover:bg-[#1A1F21] hover:border-amber-300 dark:hover:border-amber-500/45 border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl p-3.5 sm:p-4 text-left transition-colors cursor-pointer shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-medium text-slate-600 dark:text-[#8E989E] truncate">Stok Menipis</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ $menipisCount }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E]">Barang</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-amber-700/90 dark:text-amber-400/90 font-medium block mt-0.5 truncate">Di bawah aman</span>
            </button>

            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#121617] hover:bg-slate-50 dark:hover:bg-[#1A1F21] hover:border-teal-300 dark:hover:border-[#165E54] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl p-3.5 sm:p-4 text-left transition-colors cursor-pointer shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-medium text-slate-600 dark:text-[#8E989E] truncate">Sisa Kemarin</span>
                    <span class="w-2 h-2 rounded-full bg-[#0D9488] shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-bold text-[#0F766E] dark:text-teal-300 tabular-nums">{{ $fifoItems->count() }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E]">Item</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-[#0F766E] dark:text-teal-400 font-medium block mt-0.5 truncate">Jual duluan (Sisa Kemarin)</span>
            </button>
        </section>

        <!-- ===================================================================
             3. DAFTAR PRIORITAS BELANJA BESOK & STOK SISA KEMARIN (JUAL DULUAN)
             =================================================================== -->
        <section id="daftar-belanja" class="flex flex-col gap-3">
            <div class="flex items-center justify-between px-0.5">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#ECEEEF]">
                        Daftar Prioritas Belanja Besok
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-[#8E989E]">
                        Saran kulakan pasar esok pagi &amp; pengingat Stok Sisa Kemarin (Jual Duluan)
                    </p>
                </div>
                <a href="{{ route('spk.index') }}" class="text-xs font-semibold text-[#0F766E] dark:text-teal-400 hover:underline flex items-center gap-1 shrink-0">
                    <span>Lihat Semua</span>
                    <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- KARTU 1: PRIORITAS BELANJA #1 (DIPADATKAN) -->
                <div class="bg-white dark:bg-[#121617] rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] flex flex-col justify-between gap-4">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 text-xs font-semibold tabular-nums">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                #1 Wajib Beli
                            </span>
                            @if($isOwner && $topSaw)
                                <span class="text-xs font-medium text-slate-500 dark:text-[#8E989E] tabular-nums">
                                    Est. &plusmn; Rp {{ number_format((float) ($topSaw->estimated_restock_cost ?? $topSaw->estimated_cost ?? 0), 0, ',', '.') }}
                                </span>
                            @endif
                        </div>

                        @if($topSaw)
                            @php
                                $topName = $topSaw->name ?? $topSaw->nama_barang ?? '-';
                                $topKat = $topSaw->kategori ?? $topSaw->category ?? '-';
                                $topStatus = strtolower((string) ($topSaw->stock_status ?? $topSaw->status ?? 'aman'));
                                $topStock = (float) ($topSaw->current_stock ?? 0);
                                $topUnit = $topSaw->unit ?? 'Kg';
                                $topRestock = (float) ($topSaw->recommended_restock_qty ?? 0);
                                $topImg = $topSaw->image_url ?? asset('images/commodities/default-commodity.svg');
                            @endphp
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $topImg }}"
                                         alt="{{ $topName }}"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                         class="w-14 h-14 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-[#E2E8F0] dark:border-[#262D30] bg-slate-100 dark:bg-[#1A1F21] block" />
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block truncate">{{ $topKat }}</span>
                                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#ECEEEF] leading-snug break-words">{{ $topName }}</h3>
                                        <p class="text-xs text-slate-600 dark:text-[#8E989E] mt-0.5 tabular-nums">
                                            Rak:
                                            <strong class="{{ $topStatus === 'habis' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }} font-semibold tabular-nums">
                                                {{ strtoupper($topStatus) }} ({{ number_format($topStock, $topStock == (int) $topStock ? 0 : 1, ',', '.') }} {{ $topUnit }})
                                            </strong>
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-emerald-50 dark:bg-[#0B3B35] border border-emerald-200/80 dark:border-[#165E54] rounded-xl px-3 py-2 text-right shrink-0">
                                    <span class="text-[10px] font-medium text-emerald-700 dark:text-emerald-300 block">Saran Kulakan</span>
                                    <span class="text-sm sm:text-base font-bold text-emerald-800 dark:text-emerald-200 tabular-nums">
                                        +{{ number_format($topRestock, 0, ',', '.') }} {{ $topUnit }}
                                    </span>
                                </div>
                            </div>

                            <p class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] text-xs text-slate-700 dark:text-[#ECEEEF] leading-relaxed tabular-nums">
                                <strong class="font-semibold text-[#0F766E] dark:text-teal-400">Saran Warung:</strong>
                                Beli {{ number_format($topRestock, 0, ',', '.') }} {{ $topUnit }} {{ $topName }} esok pagi agar stok rak aman.
                            </p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#E2E8F0] dark:border-[#262D30] flex items-center justify-between gap-2">
                        <div class="text-xs text-slate-600 dark:text-[#8E989E] tabular-nums">
                            @if($isOwner)
                                Est. Modal ({{ $criticalItems->count() }} Item):
                                <strong class="font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums">Rp {{ number_format($estimatedModal, 0, ',', '.') }}</strong>
                            @else
                                Total Wajib Beli:
                                <strong class="font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums">{{ $criticalItems->count() }} Barang</strong>
                            @endif
                        </div>
                        <a href="{{ route('spk.index') }}"
                           class="px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] border border-[#0F766E] dark:border-[#165E54] text-white text-xs font-semibold inline-flex items-center gap-1 transition-colors shrink-0">
                            <span>Lihat Prioritas</span>
                            <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                        </a>
                    </div>
                </div>

                <!-- KARTU 2: STOK SISA KEMARIN (JUAL DULUAN) & REKAP WA -->
                <div class="bg-white dark:bg-[#121617] rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] flex flex-col justify-between gap-4">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/45 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30 text-xs font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Sisa Kemarin (Jual Duluan)
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-[#0B3B35] border border-emerald-200/70 dark:border-[#165E54] text-emerald-700 dark:text-emerald-300 text-[11px] font-medium tabular-nums">
                                WA 23:00 Siap
                            </span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-[#1A1F21] border border-amber-200/80 dark:border-[#262D30] text-xs text-amber-950 dark:text-[#ECEEEF]">
                            <div class="font-semibold flex items-center gap-1.5 mb-1">
                                <span class="material-symbols-outlined text-[16px] text-amber-600 dark:text-amber-400">priority_high</span>
                                <span>Prioritas Pajang Rak Depan (Sisa Kemarin):</span>
                            </div>
                            <p class="text-xs text-amber-900/90 dark:text-[#8E989E] leading-relaxed">
                                {{ $fifoItems->pluck('name')->implode(', ') ?: 'Semua stok segar baru' }} — letakkan di bagian paling depan agar terjual lebih dulu sebelum membuka stok baru.
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#E2E8F0] dark:border-[#262D30] flex items-center gap-2.5">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                           class="flex-1 py-2.5 px-3.5 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white text-xs font-semibold flex items-center justify-center gap-2 transition-colors active:scale-[0.98]">
                            <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.76.459 3.477 1.332 4.992L2 22l5.188-1.361a9.932 9.932 0 0 0 4.843 1.258h.004c5.515 0 9.965-4.452 9.965-9.968A9.908 9.908 0 0 0 19.08 4.92 9.905 9.905 0 0 0 12.031 2Zm5.82 14.127c-.246.693-1.432 1.326-1.988 1.41-.508.076-1.152.108-1.858-.116-.428-.136-.978-.317-1.682-.621-2.96-1.278-4.893-4.259-5.041-4.456-.147-.197-1.203-1.601-1.203-3.054 0-1.453.762-2.167 1.032-2.463.271-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.425-.069.665.508.246.591.836 2.044.91 2.192.074.148.123.32.025.517-.099.197-.148.32-.296.493-.147.172-.31.385-.443.517-.148.148-.302.308-.13.604.173.295.765 1.262 1.643 2.045 1.129 1.007 2.081 1.319 2.376 1.467.296.148.468.123.641-.074.172-.197.739-.862.936-1.158.197-.295.394-.246.665-.148.271.099 1.724.813 2.02.961.295.148.492.222.566.345.074.123.074.714-.171 1.407Z"/>
                            </svg>
                            <span>Kirim Laporan WA</span>
                        </a>
                        <a href="{{ route('inventory.materials') }}"
                           class="py-2.5 px-3.5 rounded-xl bg-slate-50 dark:bg-[#1A1F21] hover:bg-slate-100 dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[17px] text-[#0F766E] dark:text-teal-400">inventory_2</span>
                            <span>Cek Stok</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================================
             4. DAFTAR STOK KOMODITAS WARUNG PER KATEGORI
             =================================================================== -->
        <section id="daftar-stok-warung" class="flex flex-col gap-3">
            <div class="bg-white dark:bg-[#121617] p-4 sm:p-5 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] flex flex-col gap-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-[#0F766E] dark:bg-[#0D463F] border border-[#0F766E] dark:border-[#165E54] text-white flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[19px]">inventory_2</span>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#ECEEEF]">
                                Daftar Stok Barang Warung Adhi Jaya
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-[#8E989E]">
                                Pilih kategori atau ketik nama barang untuk mencari stok dengan cepat
                            </p>
                        </div>
                    </div>

                    <div x-show="selectedCategory === 'ALL' && searchQuery.trim() === ''"
                         role="group"
                         aria-label="Mode Tampilan Kategori"
                         class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] self-start sm:self-center shrink-0">
                        <button type="button"
                                @click="expandAll(true)"
                                :aria-pressed="Object.values(openSections).every(Boolean)"
                                :class="Object.values(openSections).every(Boolean)
                                    ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white dark:text-[#ECEEEF] border border-[#0F766E] dark:border-[#165E54] shadow-2xs font-semibold'
                                    : 'bg-transparent text-slate-600 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] border border-transparent font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1 cursor-pointer transition-colors">
                            <span class="material-symbols-outlined text-[15px]">unfold_more</span>
                            <span>Buka Semua</span>
                        </button>
                        <button type="button"
                                @click="expandAll(false)"
                                :aria-pressed="!Object.values(openSections).every(Boolean)"
                                :class="!Object.values(openSections).every(Boolean)
                                    ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white dark:text-[#ECEEEF] border border-[#0F766E] dark:border-[#165E54] shadow-2xs font-semibold'
                                    : 'bg-transparent text-slate-600 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] border border-transparent font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1 cursor-pointer transition-colors">
                            <span class="material-symbols-outlined text-[15px]">unfold_less</span>
                            <span>Ringkas</span>
                        </button>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="relative">
                    <span class="material-symbols-outlined text-slate-400 dark:text-[#8E989E] absolute left-3.5 top-1/2 -translate-y-1/2 text-[19px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari cepat barang (Cabai, Jagung, Bawang, Minyak, Beras, Telur)..."
                           class="w-full bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-xl pl-10 pr-9 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-[#ECEEEF] placeholder:text-slate-400 dark:placeholder:text-[#8E989E] focus:outline-none focus:ring-2 focus:ring-[#0D9488]/35 focus:border-[#0D9488] transition-colors" />
                    <button type="button"
                           x-show="searchQuery.length > 0"
                           @click="searchQuery = ''"
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8E989E] hover:text-slate-600 dark:hover:text-[#ECEEEF] cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- Filter Tab Kategori Kapsul -->
                <div class="flex items-center gap-1.5 overflow-x-auto md:overflow-visible md:flex-wrap no-scrollbar pr-3 md:pr-0 pb-0.5">
                    <button type="button"
                            @click="selectedCategory = 'ALL'"
                            :class="selectedCategory === 'ALL' ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white dark:text-[#ECEEEF] border border-[#0F766E] dark:border-[#165E54] font-semibold' : 'bg-slate-50 dark:bg-[#1A1F21] text-slate-700 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] font-medium hover:bg-slate-100 dark:hover:bg-[#22282B]'"
                            class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                        Semua ({{ $sawItems->count() }})
                    </button>
                    <button type="button"
                            @click="selectedCategory = 'KRITIS'"
                            :class="selectedCategory === 'KRITIS' ? 'bg-rose-600 dark:bg-rose-700 text-white border border-rose-600 dark:border-rose-500/60 font-semibold' : 'bg-rose-50/80 dark:bg-[#1A1F21] text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 font-medium hover:bg-rose-100/80 dark:hover:bg-[#22282B]'"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                        <span class="material-symbols-outlined text-[14px]">warning</span>
                        <span>Perlu Dibeli &amp; Sisa Kemarin ({{ $criticalOrFifoCount ?? $criticalItems->count() }})</span>
                    </button>
                    @foreach($categoryGroupsMeta as $catKey => $meta)
                        @php
                            $catCount = $sawItems->where('kategori', $catKey)->count();
                        @endphp
                        <button type="button"
                                @click="selectedCategory = @js($catKey)"
                                :class="selectedCategory === @js($catKey) ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white dark:text-[#ECEEEF] border border-[#0F766E] dark:border-[#165E54] font-semibold' : 'bg-slate-50 dark:bg-[#1A1F21] text-slate-700 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] font-medium hover:bg-slate-100 dark:hover:bg-[#22282B]'"
                                class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                            {{ $meta['tab'] }} ({{ $catCount }})
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Accordion Kelompok Kategori -->
            <div class="flex flex-col gap-3">
                @foreach($categoryGroupsMeta as $catKey => $meta)
                    @php
                        $groupItems = $sawItems->where('kategori', $catKey)->values();
                        $groupCriticalCount = $groupItems->whereIn('stock_status', ['habis', 'menipis'])->count();
                    @endphp

                    @if($groupItems->isNotEmpty())
                        <div x-show="selectedCategory === 'ALL' || selectedCategory === 'KRITIS' || selectedCategory === @js($catKey)"
                             class="rounded-2xl bg-white dark:bg-[#121617] shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#E2E8F0] dark:border-[#262D30] overflow-hidden">

                            <!-- Accordion Category Header -->
                            <button type="button"
                                    @click="toggleSection(@js($catKey))"
                                    class="w-full p-4 sm:px-5 bg-slate-50/70 dark:bg-[#1A1F21]/70 hover:bg-slate-100/80 dark:hover:bg-[#1A1F21] flex items-center justify-between gap-3 text-left transition-colors cursor-pointer border-b border-[#E2E8F0] dark:border-[#262D30]">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-[#0F766E] dark:bg-[#0D463F] border border-[#0F766E] dark:border-[#165E54] text-white flex items-center justify-center shrink-0 font-bold text-xs">
                                        {{ $meta['code'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#ECEEEF] truncate">{{ $meta['title'] }}</h3>
                                            <span class="px-2 py-0.5 rounded-md bg-teal-50 dark:bg-[#0B3B35] border border-teal-200/70 dark:border-[#165E54] text-[#0F766E] dark:text-teal-300 text-[10px] font-semibold tabular-nums">
                                                {{ $groupItems->count() }} Barang
                                            </span>
                                            @if($groupCriticalCount > 0)
                                                <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 border border-rose-200/70 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-[10px] font-semibold tabular-nums">
                                                    {{ $groupCriticalCount }} Perlu Beli
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-[#8E989E] truncate mt-0.5">{{ $meta['desc'] }}</p>
                                    </div>
                                </div>

                                <span class="material-symbols-outlined text-[22px] text-slate-400 dark:text-[#8E989E] transition-transform duration-200 shrink-0"
                                      :class="isSectionOpen(@js($catKey)) ? 'rotate-180 text-[#0F766E] dark:text-teal-300' : ''">
                                    expand_more
                                </span>
                            </button>

                            <!-- Accordion Body: Grid 2 Kolom -->
                            <div x-show="isSectionOpen(@js($catKey))" x-transition class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 bg-white dark:bg-[#121617]">
                                @foreach($groupItems as $item)
                                    @php
                                        $itemName = $item->name ?? $item->nama_barang ?? '-';
                                        $itemKategori = $item->kategori ?? $item->category ?? '-';
                                        $itemStatus = strtolower((string) ($item->stock_status ?? $item->status ?? 'aman'));
                                        $itemUnit = $item->unit ?? 'Kg';
                                        $itemStock = (float) ($item->current_stock ?? 0);
                                        $itemCost = (float) ($item->cost_per_unit ?? 0);
                                        $itemIsFifo = (bool) ($item->is_fifo ?? false);
                                        $itemImgUrl = $item->image_url ?? asset('images/commodities/default-commodity.svg');
                                        $itemRank = $item->saw_rank ?? $item->rank ?? $item->peringkat ?? $loop->iteration;
                                        $isHabis   = $itemStatus === 'habis';
                                        $isMenipis = $itemStatus === 'menipis';

                                        if ($isHabis) {
                                            $badgeClass = 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/35';
                                            $badgeLabel = 'HABIS';
                                            $subTextClass = 'text-rose-600 dark:text-rose-400 font-semibold';
                                        } elseif ($isMenipis) {
                                            $badgeClass = 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/35';
                                            $badgeLabel = 'MENIPIS';
                                            $subTextClass = 'text-amber-700 dark:text-amber-400 font-semibold';
                                        } else {
                                            $badgeClass = 'bg-emerald-50 dark:bg-[#0B3B35] text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-[#165E54]';
                                            $badgeLabel = 'AMAN';
                                            $subTextClass = 'text-emerald-700 dark:text-emerald-400 font-semibold';
                                        }
                                    @endphp

                                    <div x-show="matchesItem(@js($itemName), @js($itemKategori), @js($itemStatus), {{ $itemIsFifo ? 'true' : 'false' }}, @js($itemUnit))"
                                         class="p-3.5 sm:p-4 rounded-xl bg-slate-50/70 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] flex flex-col justify-between gap-3 hover:border-[#0D9488] dark:hover:border-[#165E54] transition-colors">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <img src="{{ $itemImgUrl }}"
                                                     alt="{{ $itemName }}"
                                                     loading="lazy"
                                                     onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                                     class="w-14 h-14 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-[#E2E8F0] dark:border-[#262D30] bg-white dark:bg-[#121617] block" />
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <h4 class="text-sm font-semibold text-slate-900 dark:text-[#ECEEEF] truncate">{{ $itemName }}</h4>
                                                        @if($itemIsFifo)
                                                            <span class="px-2 py-0.5 rounded-md bg-amber-500/15 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-500/30 text-[10px] font-semibold">
                                                                Sisa Kemarin - Jual Duluan
                                                            </span>
                                                        @endif
                                                        @if($isOwner && !empty($item->price_unset))
                                                            <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/40 text-[10px] font-semibold">
                                                                Harga Belum Diatur
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 dark:text-[#8E989E] mt-0.5 truncate tabular-nums">
                                                        @if($isOwner)
                                                            Beli: Rp {{ number_format($itemCost, 0, ',', '.') }}/{{ $itemUnit }}
                                                            @if($item->linked_menu ?? null)
                                                                &bull; Jual: Rp {{ number_format((float) ($item->linked_menu->price_eceran ?? 0), 0, ',', '.') }}/{{ $item->linked_menu->sale_unit ?? $itemUnit }}
                                                            @endif
                                                        @else
                                                            Satuan: {{ $itemUnit }}
                                                        @endif
                                                    </p>
                                                    <span class="text-[11px] {{ $subTextClass }} mt-0.5 flex items-center gap-1 tabular-nums">
                                                        Stok: {{ number_format($itemStock, $itemStock == (int) $itemStock ? 0 : 1, ',', '.') }} {{ $itemUnit }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="text-right shrink-0 flex flex-col items-end gap-1">
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase {{ $badgeClass }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                                <span class="text-[11px] font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums">
                                                    Prioritas #{{ $itemRank }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>

        {{-- ===================================================================
             MODAL PEMILIH TANGGAL HISTORIS OMZET (1 TANGGAL ATAU RENTANG)
             =================================================================== --}}
        <div x-cloak
             x-show="showDatePickerModal"
             @click.self="showDatePickerModal = false"
             @keydown.escape.window="showDatePickerModal = false"
             style="display: none;"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-[#121617] rounded-2xl max-w-md w-full p-5 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#E2E8F0] dark:border-[#262D30]">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#262D30]">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-[#0B3B35] border border-teal-200/70 dark:border-[#165E54] text-[#0F766E] dark:text-teal-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">date_range</span>
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-[#ECEEEF]">Filter Tanggal Historis Omzet</h3>
                            <p class="text-[11px] text-slate-500 dark:text-[#8E989E] tabular-nums">Maksimal hingga hari ini ({{ now()->translatedFormat('d M Y') }})</p>
                        </div>
                    </div>
                    <button type="button"
                            @click="showDatePickerModal = false"
                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1A1F21] border border-transparent dark:border-[#262D30] text-slate-500 dark:text-[#8E989E] hover:text-slate-800 dark:hover:text-[#ECEEEF] flex items-center justify-center cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                @if($errors->hasAny(['date', 'start_date', 'end_date']))
                    <div class="mt-3 p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-500/40 text-xs text-rose-700 dark:text-rose-300 font-medium">
                        {{ $errors->first('date') ?: ($errors->first('start_date') ?: $errors->first('end_date')) }}
                    </div>
                @endif

                <!-- Switch Mode: 1 Tanggal vs Rentang Tanggal -->
                <div class="mt-4 grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30]">
                    <button type="button"
                            @click="dateMode = 'single'"
                            :class="dateMode === 'single' ? 'bg-white dark:bg-[#121617] text-[#0F766E] dark:text-teal-300 border border-[#E2E8F0] dark:border-[#262D30] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8E989E] border border-transparent font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition-colors cursor-pointer">
                        1 Tanggal Spesifik
                    </button>
                    <button type="button"
                            @click="dateMode = 'range'"
                            :class="dateMode === 'range' ? 'bg-white dark:bg-[#121617] text-[#0F766E] dark:text-teal-300 border border-[#E2E8F0] dark:border-[#262D30] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8E989E] border border-transparent font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition-colors cursor-pointer">
                        Rentang Tanggal
                    </button>
                </div>

                <!-- Form 1 Tanggal Spesifik -->
                <form x-show="dateMode === 'single'" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#ECEEEF] mb-1">Pilih Tanggal</label>
                        <input type="date"
                               name="date"
                               x-model="filterSingleDate"
                               max="{{ now()->toDateString() }}"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0D9488]/40 focus:border-[#0D9488]" />
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] text-xs font-medium text-slate-600 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] transition-colors">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] border border-[#0F766E] dark:border-[#165E54] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Terapkan Tanggal
                        </button>
                    </div>
                </form>

                <!-- Form Rentang Tanggal -->
                <form x-show="dateMode === 'range'" style="display: none;" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#ECEEEF] mb-1">Dari Tanggal</label>
                            <input type="date"
                                   name="start_date"
                                   x-model="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0D9488]/40 focus:border-[#0D9488]" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#ECEEEF] mb-1">Sampai Tanggal</label>
                            <input type="date"
                                   name="end_date"
                                   x-model="filterEndDate"
                                   :min="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0D9488]/40 focus:border-[#0D9488]" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] text-xs font-medium text-slate-600 dark:text-[#8E989E] hover:text-slate-900 dark:hover:text-[#ECEEEF] transition-colors">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] border border-[#0F766E] dark:border-[#165E54] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Terapkan Rentang
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
