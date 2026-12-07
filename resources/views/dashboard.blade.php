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
        class="flex flex-col w-full gap-6 pb-8">

        {{-- ===================================================================
             1. HERO BANNER HIJAU EMERALD/TEAL STOKKU ERP + KARTU UTAMA OMZET
             Konsisten tampil melengkung rapi di Mobile maupun Desktop
             =================================================================== --}}
        <section class="relative -mx-4 sm:-mx-5 md:mx-0 -mt-3 md:mt-0 px-4 sm:px-5 md:p-6 pt-safe md:pt-6 pb-6 rounded-b-[2.25rem] md:rounded-3xl bg-gradient-to-b from-[#0D9488] to-[#0F766E] dark:from-[#0D9488] dark:to-[#115E59] shadow-lg shadow-teal-900/15 dark:shadow-teal-950/50">
            <!-- Baris Atas Header Banner Hijau: Ikon Toko Bulat + STOKKU ERP + Badge Role (Kiri) & 3 Tombol Ikon Bulat (Kanan) -->
            <div class="flex items-center justify-between gap-3 pt-1 md:pt-0 mb-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-white/15 border border-white/25 backdrop-blur-xs flex items-center justify-center text-white shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[21px]">storefront</span>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                        <span class="text-base sm:text-lg font-extrabold text-white tracking-tight whitespace-nowrap">
                            STOKKU ERP
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white/20 border border-white/30 text-white text-[10px] font-extrabold uppercase tracking-wider">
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
                            class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]" x-text="isDark ? 'light_mode' : 'dark_mode'">dark_mode</span>
                    </button>

                    <a href="#daftar-belanja"
                       @click.prevent="document.getElementById('daftar-belanja')?.scrollIntoView({ behavior: 'smooth' })"
                       aria-label="Notifikasi Belanja"
                       title="Lihat Prioritas Belanja"
                       class="relative w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">notifications</span>
                        @if(($habisCount + $menipisCount) > 0)
                            <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-[#0D9488]"></span>
                        @endif
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit"
                                aria-label="Keluar"
                                title="Keluar Aplikasi"
                                class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]">logout</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- KARTU PUTIH UTAMA DI DALAM BANNER HIJAU -->
            @if($isOwner)
                {{-- KARTU UTAMA OWNER: TOTAL OMZET & LABA BERSIH --}}
                <div class="bg-white dark:bg-slate-900 rounded-3xl p-4 sm:p-5 md:p-6 shadow-lg border border-white/80 dark:border-slate-700/90 transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-teal-950/70 text-[#0D9488] dark:text-teal-300 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                            </span>
                            <span class="text-slate-600 dark:text-slate-400 font-bold text-[11px] sm:text-xs tracking-tight uppercase whitespace-nowrap">
                                TOTAL OMZET WARUNG
                            </span>
                            <button type="button"
                                    @click="hideBalance = !hideBalance"
                                    class="text-slate-400 hover:text-[#0D9488] dark:hover:text-teal-300 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                    title="Sembunyikan atau Tampilkan Nominal">
                                <span class="material-symbols-outlined text-[17px]" x-text="hideBalance ? 'visibility_off' : 'visibility'">visibility</span>
                            </button>
                        </div>

                        <!-- Dropdown Kapsul Periode + Filter Tanggal Historis -->
                        <div x-data="{ openPeriod: false }" class="relative shrink-0">
                            <button @click="openPeriod = !openPeriod"
                                    type="button"
                                    class="bg-teal-50/90 dark:bg-teal-950/70 hover:bg-teal-100 dark:hover:bg-teal-900/70 text-[#0F766E] dark:text-teal-200 border border-teal-200/80 dark:border-teal-500/30 rounded-full px-3 py-1.5 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-outlined text-[14px] text-[#0D9488] dark:text-teal-300">calendar_today</span>
                                <span>{{ $kpi['period_label'] ?? 'Hari Ini' }}</span>
                                <span class="material-symbols-outlined text-[15px]">expand_more</span>
                            </button>
                            <div x-show="openPeriod"
                                 @click.away="openPeriod = false"
                                 style="display: none;"
                                 class="absolute right-0 mt-1.5 w-52 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 z-50 overflow-hidden py-1">
                                <a href="?period=today" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'today' ? 'bg-[#0D9488] text-white' : 'hover:bg-teal-50 dark:hover:bg-slate-800' }}">Hari Ini</a>
                                <a href="?period=yesterday" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'yesterday' ? 'bg-[#0D9488] text-white' : 'hover:bg-teal-50 dark:hover:bg-slate-800' }}">Kemarin</a>
                                <a href="?period=this_week" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_week' ? 'bg-[#0D9488] text-white' : 'hover:bg-teal-50 dark:hover:bg-slate-800' }}">Minggu Ini</a>
                                <a href="?period=this_month" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_month' ? 'bg-[#0D9488] text-white' : 'hover:bg-teal-50 dark:hover:bg-slate-800' }}">Bulan Ini</a>
                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                <button type="button"
                                        @click="openPeriod = false; showDatePickerModal = true"
                                        class="w-full text-left px-3.5 py-2 text-xs font-bold flex items-center gap-1.5 cursor-pointer {{ ($kpi['current_period'] ?? 'today') === 'custom' ? 'bg-[#0D9488] text-white' : 'text-[#0F766E] dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-slate-800' }}">
                                    <span class="material-symbols-outlined text-[15px]">date_range</span>
                                    <span>Pilih Tanggal / Rentang</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Angka Omzet Utama + Badge Margin -->
                    <div class="mt-3 flex items-center gap-3 flex-wrap">
                        <span x-show="!hideBalance" class="text-slate-900 dark:text-slate-100 text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight tabular-nums">
                            Rp {{ number_format((float) ($kpi['revenue'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span x-show="hideBalance" style="display: none;" class="text-slate-900 dark:text-slate-100 text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-widest">
                            Rp &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;
                        </span>

                        <span class="bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/30 text-xs font-bold px-2.5 py-1 rounded-full inline-flex items-center gap-1 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                                <polyline points="16 7 22 7 22 13"/>
                            </svg>
                            <span>Margin {{ $kpi['margin_percent'] ?? 0 }}%</span>
                        </span>
                    </div>

                    <!-- Baris Sub-info -->
                    <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-400 font-medium">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>Untung Bersih:</span>
                            <strong class="text-emerald-700 dark:text-emerald-400 font-bold tabular-nums" x-text="hideBalance ? 'Rp ••••••' : 'Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}'">
                                Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}
                            </strong>
                        </span>

                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-400 font-medium">
                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                            <span>Kulakan Pasar:</span>
                            <strong class="text-rose-700 dark:text-rose-400 font-bold tabular-nums" x-text="hideBalance ? 'Rp ••••••' : 'Rp {{ number_format((float) ($kpi['pengeluaran'] ?? 0), 0, ',', '.') }}'">
                                Rp {{ number_format((float) ($kpi['pengeluaran'] ?? 0), 0, ',', '.') }}
                            </strong>
                        </span>
                    </div>

                    <!-- 2 Tombol Aksi Utama Sejajar (Identitas Hijau Emerald/Teal STOKKU ERP) -->
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('purchases.index') }}"
                           class="bg-gradient-to-r from-[#0D9488] to-[#0F766E] hover:from-[#0F766E] hover:to-[#115E59] text-white rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 shadow-md shadow-teal-900/15 transition-all active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">add_card</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-teal-100 leading-tight block truncate">Top Up Stok</span>
                                <span class="text-xs font-bold text-white leading-tight block truncate">Catat Kulakan</span>
                            </div>
                        </a>

                        <a href="{{ route('reports.index') }}"
                           class="bg-teal-50/85 hover:bg-teal-100/90 dark:bg-teal-950/45 dark:hover:bg-teal-900/60 text-slate-800 dark:text-slate-100 border border-teal-200/80 dark:border-teal-500/30 rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-all active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#0D9488] to-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <span class="material-symbols-outlined text-[18px]">monitoring</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-semibold text-[#0F766E] dark:text-teal-300 leading-tight block truncate">Rekap &amp; PDF</span>
                                <span class="text-xs font-bold text-slate-900 dark:text-slate-100 leading-tight block truncate">Tarik Laporan</span>
                            </div>
                        </a>
                    </div>
                </div>
            @else
                <!-- KARTU UTAMA STAF GUDANG: RINGKASAN TUGAS & STOK HARIAN -->
                <div class="bg-white dark:bg-slate-900 rounded-3xl p-4 sm:p-5 md:p-6 shadow-lg border border-white/80 dark:border-slate-700/90 transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-teal-950/70 text-[#0D9488] dark:text-teal-300 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">inventory_2</span>
                            </span>
                            <span class="text-slate-700 dark:text-slate-300 font-bold text-xs sm:text-sm whitespace-nowrap">
                                RINGKASAN TUGAS &amp; STOK HARIAN
                            </span>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('inventory.materials') }}"
                           class="bg-gradient-to-r from-[#0D9488] to-[#0F766E] hover:from-[#0F766E] hover:to-[#115E59] text-white rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 shadow-md shadow-teal-900/15 transition-all active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-teal-100 leading-tight block truncate">Cek Rak Warung</span>
                                <span class="text-xs font-bold text-white leading-tight block truncate">Cek Stok Rak</span>
                            </div>
                        </a>

                        <a href="{{ route('purchases.index') }}"
                           class="bg-teal-50/85 hover:bg-teal-100/90 dark:bg-teal-950/45 dark:hover:bg-teal-900/60 text-slate-900 dark:text-slate-100 border border-teal-200/80 dark:border-teal-500/30 rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-all active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#0D9488] to-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-semibold text-[#0F766E] dark:text-teal-300 truncate">Kulakan Pasar</div>
                                <div class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">Catat Barang Masuk</div>
                            </div>
                        </a>
                    </div>
                </div>
            @endif
        </section>

        {{-- ===================================================================
             2. RINGKASAN STOK & FIFO DI FIRST FOLD (3 KARTU METRIK SEJAJAR)
             =================================================================== --}}
        <section aria-label="Ringkasan Status Stok dan FIFO" class="grid grid-cols-3 gap-3 sm:gap-4">
            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-slate-900 hover:bg-rose-50/40 dark:hover:bg-slate-800/90 hover:border-rose-300 dark:hover:border-rose-500/50 border border-slate-200 dark:border-slate-700 rounded-2xl p-3.5 sm:p-4 text-left transition-all cursor-pointer shadow-xs hover:shadow-sm">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-600 dark:text-slate-300 truncate">Stok Habis</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 ring-4 ring-rose-500/15 shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">{{ $habisCount }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Barang</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-rose-600/90 dark:text-rose-400/90 font-semibold block mt-0.5 truncate">Wajib kulakan</span>
            </button>

            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-slate-900 hover:bg-amber-50/40 dark:hover:bg-slate-800/90 hover:border-amber-300 dark:hover:border-amber-500/50 border border-slate-200 dark:border-slate-700 rounded-2xl p-3.5 sm:p-4 text-left transition-all cursor-pointer shadow-xs hover:shadow-sm">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-600 dark:text-slate-300 truncate">Stok Menipis</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 ring-4 ring-amber-500/15 shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ $menipisCount }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Barang</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-amber-700/90 dark:text-amber-400/90 font-semibold block mt-0.5 truncate">Di bawah aman</span>
            </button>

            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-slate-900 hover:bg-teal-50/40 dark:hover:bg-slate-800/90 hover:border-teal-300 dark:hover:border-teal-500/50 border border-slate-200 dark:border-slate-700 rounded-2xl p-3.5 sm:p-4 text-left transition-all cursor-pointer shadow-xs hover:shadow-sm">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-600 dark:text-slate-300 truncate">Sisa Kemarin</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0D9488] ring-4 ring-teal-500/15 shrink-0"></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1">
                    <span class="text-xl sm:text-2xl font-extrabold text-[#0F766E] dark:text-teal-300 tabular-nums">{{ $fifoItems->count() }}</span>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Item</span>
                </div>
                <span class="text-[10px] sm:text-[11px] text-[#0F766E] dark:text-teal-400 font-semibold block mt-0.5 truncate">Jual duluan (FIFO)</span>
            </button>
        </section>

        <!-- ===================================================================
             3. DAFTAR PRIORITAS BELANJA BESOK & STOK SISA KEMARIN (JUAL DULUAN)
             =================================================================== -->
        <section id="daftar-belanja" class="flex flex-col gap-3">
            <div class="flex items-center justify-between px-0.5">
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                        Daftar Prioritas Belanja Besok
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Saran kulakan pasar esok pagi &amp; pengingat Stok Sisa Kemarin (Jual Duluan)
                    </p>
                </div>
                <a href="{{ route('spk.index') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline flex items-center gap-1 shrink-0">
                    <span>Lihat Semua</span>
                    <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- KARTU 1: PRIORITAS BELANJA #1 (DIPADATKAN) -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 shadow-xs border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-4">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 text-xs font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                #1 Wajib Beli
                            </span>
                            @if($isOwner && $topSaw)
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">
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
                                         class="w-14 h-14 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 block" />
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 block truncate">{{ $topKat }}</span>
                                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 leading-snug break-words">{{ $topName }}</h3>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                                            Rak:
                                            <strong class="{{ $topStatus === 'habis' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }} font-semibold">
                                                {{ strtoupper($topStatus) }} ({{ number_format($topStock, $topStock == (int) $topStock ? 0 : 1, ',', '.') }} {{ $topUnit }})
                                            </strong>
                                        </p>
                                    </div>
                                </div>

                                <div class="bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/80 dark:border-emerald-500/30 rounded-xl px-3 py-2 text-right shrink-0">
                                    <span class="text-[10px] font-medium text-emerald-700 dark:text-emerald-300 block">Saran Kulakan</span>
                                    <span class="text-sm sm:text-base font-bold text-emerald-800 dark:text-emerald-200 tabular-nums">
                                        +{{ number_format($topRestock, 0, ',', '.') }} {{ $topUnit }}
                                    </span>
                                </div>
                            </div>

                            <p class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                                <strong class="font-semibold text-emerald-700 dark:text-emerald-400">Saran Warung:</strong>
                                Beli {{ number_format($topRestock, 0, ',', '.') }} {{ $topUnit }} {{ $topName }} esok pagi agar stok rak aman.
                            </p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="text-xs text-slate-600 dark:text-slate-400">
                            Est. Modal ({{ $criticalItems->count() }} Item):
                            @if($isOwner)
                                <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">Rp {{ number_format($estimatedModal, 0, ',', '.') }}</strong>
                            @else
                                <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">{{ $criticalItems->count() }} Barang</strong>
                            @endif
                        </div>
                        <a href="{{ route('spk.index') }}"
                           class="px-3.5 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold inline-flex items-center gap-1 transition-colors shrink-0">
                            <span>Lihat Prioritas</span>
                            <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                        </a>
                    </div>
                </div>

                <!-- KARTU 2: STOK SISA KEMARIN (JUAL DULUAN) & REKAP WA -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 shadow-xs border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-4">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30 text-xs font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Sisa Kemarin (Jual Duluan)
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-[11px] font-medium">
                                WA 23:00 Siap
                            </span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-500/30 text-xs text-amber-950 dark:text-amber-200">
                            <div class="font-semibold flex items-center gap-1.5 mb-1">
                                <span class="material-symbols-outlined text-[16px] text-amber-600 dark:text-amber-400">priority_high</span>
                                <span>Prioritas Pajang Rak Depan (FIFO):</span>
                            </div>
                            <p class="text-xs text-amber-900/90 dark:text-amber-300/90 leading-relaxed">
                                {{ $fifoItems->pluck('name')->implode(', ') ?: 'Semua stok segar baru' }} — letakkan di bagian paling depan agar terjual lebih dulu sebelum membuka stok baru.
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2.5">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                           class="flex-1 py-2.5 px-3.5 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white text-xs font-bold shadow-sm shadow-[#25D366]/25 flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                            <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.76.459 3.477 1.332 4.992L2 22l5.188-1.361a9.932 9.932 0 0 0 4.843 1.258h.004c5.515 0 9.965-4.452 9.965-9.968A9.908 9.908 0 0 0 19.08 4.92 9.905 9.905 0 0 0 12.031 2Zm5.82 14.127c-.246.693-1.432 1.326-1.988 1.41-.508.076-1.152.108-1.858-.116-.428-.136-.978-.317-1.682-.621-2.96-1.278-4.893-4.259-5.041-4.456-.147-.197-1.203-1.601-1.203-3.054 0-1.453.762-2.167 1.032-2.463.271-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.425-.069.665.508.246.591.836 2.044.91 2.192.074.148.123.32.025.517-.099.197-.148.32-.296.493-.147.172-.31.385-.443.517-.148.148-.302.308-.13.604.173.295.765 1.262 1.643 2.045 1.129 1.007 2.081 1.319 2.376 1.467.296.148.468.123.641-.074.172-.197.739-.862.936-1.158.197-.295.394-.246.665-.148.271.099 1.724.813 2.02.961.295.148.492.222.566.345.074.123.074.714-.171 1.407Z"/>
                            </svg>
                            <span>Kirim Laporan WA</span>
                        </a>
                        <a href="{{ route('inventory.materials') }}"
                           class="py-2.5 px-3.5 rounded-xl bg-teal-50/80 dark:bg-slate-800 hover:bg-teal-100 dark:hover:bg-slate-700 text-[#0F766E] dark:text-teal-300 border border-teal-200/80 dark:border-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[17px]">inventory_2</span>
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
            <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-3xl shadow-md dark:shadow-lg dark:shadow-teal-950/50 border border-slate-200 dark:border-slate-700 flex flex-col gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#0D9488] to-emerald-500 text-white shadow-md shadow-teal-600/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-slate-100">
                                Daftar Stok Barang Warung Adhi Jaya
                            </h2>
                            <p class="text-xs text-slate-600 dark:text-slate-400">
                                Pilih kategori atau ketik nama barang untuk mencari stok dengan cepat
                            </p>
                        </div>
                    </div>

                    <div x-show="selectedCategory === 'ALL' && searchQuery.trim() === ''" class="flex items-center gap-1.5 self-start sm:self-center shrink-0">
                        <button type="button"
                                @click="expandAll(true)"
                                class="px-3 py-1.5 rounded-xl bg-teal-50 dark:bg-slate-950 hover:bg-teal-100 dark:hover:bg-teal-950/60 text-[#0F766E] dark:text-teal-300 border border-slate-200 dark:border-slate-700 text-[11px] font-extrabold cursor-pointer transition-colors">
                            Buka Semua
                        </button>
                        <button type="button"
                                @click="expandAll(false)"
                                class="px-3 py-1.5 rounded-xl bg-teal-50 dark:bg-slate-950 hover:bg-teal-100 dark:hover:bg-teal-950/60 text-[#0F766E] dark:text-teal-300 border border-slate-200 dark:border-slate-700 text-[11px] font-extrabold cursor-pointer transition-colors">
                            Ringkas
                        </button>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="relative">
                    <span class="material-symbols-outlined text-[#0D9488] dark:text-teal-300 absolute left-3.5 top-1/2 -translate-y-1/2 text-[20px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari cepat barang (Cabai, Jagung, Bawang, Minyak, Beras, Telur)..."
                           class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-2xl pl-10 pr-9 py-2.5 text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0D9488] transition" />
                    <button type="button"
                           x-show="searchQuery.length > 0"
                           @click="searchQuery = ''"
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- Filter Tab Kategori Kapsul -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                    <button type="button"
                            @click="selectedCategory = 'ALL'"
                            :class="selectedCategory === 'ALL' ? 'bg-gradient-to-r from-[#0D9488] to-[#0F766E] text-white font-extrabold shadow-md shadow-teal-600/25' : 'bg-teal-50 dark:bg-slate-950 text-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-bold hover:bg-teal-100 dark:hover:bg-teal-950/60'"
                            class="px-4 py-2 rounded-full text-xs whitespace-nowrap transition cursor-pointer">
                        Semua ({{ $sawItems->count() }})
                    </button>
                    <button type="button"
                            @click="selectedCategory = 'KRITIS'"
                            :class="selectedCategory === 'KRITIS' ? 'bg-gradient-to-r from-rose-600 to-pink-600 text-white font-extrabold shadow-md shadow-rose-500/30' : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 font-bold hover:bg-rose-100 dark:hover:bg-rose-950/80'"
                            class="inline-flex items-center gap-1 px-4 py-2 rounded-full text-xs whitespace-nowrap transition cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">warning</span>
                        <span>Perlu Dibeli &amp; Sisa Kemarin ({{ $criticalOrFifoCount ?? $criticalItems->count() }})</span>
                    </button>
                    @foreach($categoryGroupsMeta as $catKey => $meta)
                        @php
                            $catCount = $sawItems->where('kategori', $catKey)->count();
                        @endphp
                        <button type="button"
                                @click="selectedCategory = @js($catKey)"
                                :class="selectedCategory === @js($catKey) ? 'bg-gradient-to-r from-[#0D9488] to-[#0F766E] text-white font-extrabold shadow-md shadow-teal-600/25' : 'bg-teal-50 dark:bg-slate-950 text-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-bold hover:bg-teal-100 dark:hover:bg-teal-950/60'"
                                class="px-4 py-2 rounded-full text-xs whitespace-nowrap transition cursor-pointer">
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
                             class="rounded-3xl bg-white dark:bg-slate-900 shadow-md dark:shadow-lg dark:shadow-teal-950/50 border border-slate-200 dark:border-slate-700 overflow-hidden">

                            <!-- Accordion Category Header -->
                            <button type="button"
                                    @click="toggleSection(@js($catKey))"
                                    class="w-full p-4 sm:px-5 bg-slate-50 dark:bg-slate-800 hover:bg-teal-50 dark:hover:bg-teal-950/50 flex items-center justify-between gap-3 text-left transition cursor-pointer border-b border-slate-200 dark:border-slate-800">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#0D9488] to-emerald-500 text-white shadow-md shadow-teal-600/20 flex items-center justify-center shrink-0 font-extrabold text-xs">
                                        {{ $meta['code'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $meta['title'] }}</h3>
                                            <span class="px-2.5 py-0.5 rounded-full bg-teal-100 dark:bg-teal-500/25 text-teal-800 dark:text-teal-200 text-[10px] font-extrabold">
                                                {{ $groupItems->count() }} Barang
                                            </span>
                                            @if($groupCriticalCount > 0)
                                                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 text-[10px] font-extrabold">
                                                    {{ $groupCriticalCount }} Perlu Beli
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-400 truncate mt-0.5">{{ $meta['desc'] }}</p>
                                    </div>
                                </div>

                                <span class="material-symbols-outlined text-[22px] text-slate-400 transition-transform duration-200 shrink-0"
                                      :class="isSectionOpen(@js($catKey)) ? 'rotate-180 text-[#0D9488] dark:text-teal-300' : ''">
                                    expand_more
                                </span>
                            </button>

                            <!-- Accordion Body: Grid 2 Kolom -->
                            <div x-show="isSectionOpen(@js($catKey))" x-transition class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 bg-white dark:bg-slate-900">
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
                                            $badgeClass = 'bg-rose-100 dark:bg-rose-950/70 text-rose-800 dark:text-rose-200 border border-rose-200 dark:border-rose-500/30';
                                            $badgeLabel = 'HABIS';
                                            $subTextClass = 'text-rose-600 dark:text-rose-400 font-bold';
                                        } elseif ($isMenipis) {
                                            $badgeClass = 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-500/30';
                                            $badgeLabel = 'MENIPIS';
                                            $subTextClass = 'text-amber-700 dark:text-amber-400 font-bold';
                                        } else {
                                            $badgeClass = 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30';
                                            $badgeLabel = 'AMAN';
                                            $subTextClass = 'text-emerald-600 dark:text-emerald-400 font-bold';
                                        }
                                    @endphp

                                    <div x-show="matchesItem(@js($itemName), @js($itemKategori), @js($itemStatus), {{ $itemIsFifo ? 'true' : 'false' }}, @js($itemUnit))"
                                         class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 flex flex-col justify-between gap-3 hover:border-[#0D9488] transition">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <img src="{{ $itemImgUrl }}"
                                                     alt="{{ $itemName }}"
                                                     loading="lazy"
                                                     onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                                     class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 block" />
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <h4 class="text-sm font-extrabold text-slate-900 dark:text-slate-100 truncate">{{ $itemName }}</h4>
                                                        @if($itemIsFifo)
                                                            <span class="px-2 py-0.5 rounded-full bg-amber-500 text-white text-[9px] font-extrabold">
                                                                Sisa Kemarin - Jual Duluan
                                                            </span>
                                                        @endif
                                                        @if($isOwner && !empty($item->price_unset))
                                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/40 text-[9px] font-extrabold">
                                                                Harga Belum Diatur
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5 truncate">
                                                        @if($isOwner)
                                                            Beli: Rp {{ number_format($itemCost, 0, ',', '.') }}/{{ $itemUnit }}
                                                            @if($item->linked_menu ?? null)
                                                                • Jual: Rp {{ number_format((float) ($item->linked_menu->price_eceran ?? 0), 0, ',', '.') }}/{{ $item->linked_menu->sale_unit ?? $itemUnit }}
                                                            @endif
                                                        @else
                                                            Satuan: {{ $itemUnit }}
                                                        @endif
                                                    </p>
                                                    <span class="text-[11px] {{ $subTextClass }} mt-0.5 flex items-center gap-1">
                                                        Stok: {{ number_format($itemStock, $itemStock == (int) $itemStock ? 0 : 1, ',', '.') }} {{ $itemUnit }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="text-right shrink-0 flex flex-col items-end gap-1">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $badgeClass }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                                <span class="text-[11px] font-extrabold text-[#0D9488] dark:text-teal-300 tabular-nums">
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
             class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-700">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">date_range</span>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Filter Tanggal Historis Omzet</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Maksimal hingga hari ini ({{ now()->translatedFormat('d M Y') }})</p>
                        </div>
                    </div>
                    <button type="button"
                            @click="showDatePickerModal = false"
                            class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                @if($errors->hasAny(['date', 'start_date', 'end_date']))
                    <div class="mt-3 p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-500/40 text-xs text-rose-700 dark:text-rose-300 font-medium">
                        {{ $errors->first('date') ?: ($errors->first('start_date') ?: $errors->first('end_date')) }}
                    </div>
                @endif

                <!-- Switch Mode: 1 Tanggal vs Rentang Tanggal -->
                <div class="mt-4 grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 dark:bg-slate-800">
                    <button type="button"
                            @click="dateMode = 'single'"
                            :class="dateMode === 'single' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition cursor-pointer">
                        1 Tanggal Spesifik
                    </button>
                    <button type="button"
                            @click="dateMode = 'range'"
                            :class="dateMode === 'range' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-xs font-bold' : 'text-slate-600 dark:text-slate-400 font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition cursor-pointer">
                        Rentang Tanggal
                    </button>
                </div>

                <!-- Form 1 Tanggal Spesifik -->
                <form x-show="dateMode === 'single'" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pilih Tanggal</label>
                        <input type="date"
                               name="date"
                               x-model="filterSingleDate"
                               max="{{ now()->toDateString() }}"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold cursor-pointer transition">
                            Terapkan Tanggal
                        </button>
                    </div>
                </form>

                <!-- Form Rentang Tanggal -->
                <form x-show="dateMode === 'range'" style="display: none;" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Dari Tanggal</label>
                            <input type="date"
                                   name="start_date"
                                   x-model="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Sampai Tanggal</label>
                            <input type="date"
                                   name="end_date"
                                   x-model="filterEndDate"
                                   :min="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold cursor-pointer transition">
                            Terapkan Rentang
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
