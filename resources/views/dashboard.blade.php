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
                'tab'      => 'Sayur & Buah',
                'title'    => 'Sayur & Buah Segar',
                'boxClass' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                'svg'      => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
            ],
            'Bumbu Dapur & Rempah' => [
                'tab'      => 'Bumbu Dapur',
                'title'    => 'Bumbu Dapur & Rempah',
                'boxClass' => 'bg-orange-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
                'svg'      => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
            ],
            'Minyak, Saus & Kecap' => [
                'tab'      => 'Minyak & Kecap',
                'title'    => 'Minyak Goreng, Saus & Kecap',
                'boxClass' => 'bg-yellow-50 dark:bg-yellow-500/15 text-yellow-600 dark:text-yellow-400',
                'svg'      => '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/><path d="M9.5 15.5a2.5 2.5 0 0 0 2.5 2.5"/>',
            ],
            'Sembako & Bahan Pokok' => [
                'tab'      => 'Sembako & Mie',
                'title'    => 'Sembako, Tepung & Bahan Pokok',
                'boxClass' => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                'svg'      => '<path d="M2 22 16 8"/><path d="M3.47 12.53 5 11l1.53 1.53a3.5 3.5 0 0 1 0 4.94L5 19l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M7.47 8.53 9 7l1.53 1.53a3.5 3.5 0 0 1 0 4.94L9 15l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M11.47 4.53 13 3l1.53 1.53a3.5 3.5 0 0 1 0 4.94L13 11l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M20 2h2v2a4 4 0 0 1-4 4h-2V6a4 4 0 0 1 4-4Z"/>',
            ],
            'Lauk, Minuman & Rumah Tangga' => [
                'tab'      => 'Lainnya',
                'title'    => 'Lauk, Minuman, Es & Rumah Tangga',
                'boxClass' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                'svg'      => '<path d="m5 11 4-7"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8c.9 0 1.8-.7 2-1.6l1.7-7.4"/><path d="m9 11 1 9"/><path d="M4.5 15.5h15"/><path d="m15 11-1 9"/>',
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
        $waUrl = 'https://wa.me/' . \App\Models\Setting::ownerWhatsapp() . '?text=' . rawurlencode(implode("\n", $waLines));
        $dashboardItemsMeta = collect($allIngredients ?? [])->map(fn ($i) => [
            'n' => (string) ($i->name ?? ''),
            'k' => (string) ($i->kategori ?? ''),
            's' => strtolower((string) ($i->stock_status ?? 'aman')),
            'f' => (bool) ($i->is_fifo ?? false),
            'u' => (string) ($i->unit ?? ''),
        ])->values();
    @endphp

    <div x-data="{
            itemsMeta: @js($dashboardItemsMeta),
            hideBalance: false,
            reminderOpen: true,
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
            },
            get visibleItemsCount() {
                return this.itemsMeta.filter(it => this.matchesItem(it.n, it.k, it.s, it.f, it.u)).length;
            }
        }"
        @stokku-theme-changed.window="isDark = $event.detail.dark"
        @open-dashboard-date-picker.window="showDatePickerModal = true"
        class="flex flex-col w-full gap-5 pb-4">

        {{-- ===================================================================
             1. HERO BANNER HIJAU EMERALD/TEAL STOKKU ERP + KARTU UTAMA OMZET
             Konsisten tampil melengkung rapi di Mobile maupun Desktop
             =================================================================== --}}
        <section class="relative -mx-4 sm:-mx-5 md:mx-0 -mt-3 md:mt-0 px-4 pb-4 md:p-6 pt-safe md:pt-6 rounded-b-[40px] md:rounded-3xl bg-gradient-to-b from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] border-b md:border border-[#0f8a6c]/25 dark:border-[#23272a] shadow-[0_2px_8px_rgba(15,23,42,0.05)] dark:shadow-none">
            <!-- Baris Atas Header Banner Hijau: Ikon Toko Bulat + STOKKU ERP + Badge Role (Kiri) & 3 Tombol Ikon Bulat (Kanan) -->
            <div class="flex items-center justify-between gap-3 pt-1 mb-4 md:hidden">
                <div class="flex items-center gap-3 min-w-0">
                    <x-stokku-logo class="w-10 h-10" />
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
                       @click.prevent="(document.getElementById('daftar-belanja') || document.getElementById('daftar-stok-warung'))?.scrollIntoView({ behavior: 'smooth' })"
                       aria-label="Notifikasi Belanja"
                       title="Lihat Pengingat Belanja"
                       class="relative w-10 h-10 rounded-full bg-white/14 hover:bg-white/22 border border-white/25 text-white flex items-center justify-center transition-colors active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">notifications</span>
                        @if(($habisCount + $menipisCount) > 0)
                            <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-[#0f6e57] dark:ring-[#0c4034]"></span>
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
                <div class="bg-white dark:bg-[#141719] rounded-3xl p-4 sm:p-5 md:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.06)] dark:shadow-none border border-[#d7e0df] dark:border-[#23272a] transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-[#eaf7f3] dark:bg-[#1c2023] border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                            </span>
                            <span class="text-slate-600 dark:text-[#8e9996] font-semibold text-xs whitespace-nowrap">
                                TOTAL OMZET WARUNG
                            </span>
                            <button type="button"
                                    @click="hideBalance = !hideBalance"
                                    class="text-slate-400 dark:text-[#8e9996] hover:text-[#0b7a5c] dark:hover:text-[#f1f5f4] flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                    title="Sembunyikan atau Tampilkan Nominal">
                                <span class="material-symbols-outlined text-[17px]" x-text="hideBalance ? 'visibility_off' : 'visibility'">visibility</span>
                            </button>
                        </div>

                        <!-- Dropdown Kapsul Periode + Filter Tanggal Historis -->
                        <div x-data="{ openPeriod: false }" class="relative shrink-0">
                            <button @click="openPeriod = !openPeriod"
                                    type="button"
                                    class="bg-slate-50 dark:bg-[#1c2023] hover:bg-slate-100 dark:hover:bg-[#23272a] text-slate-800 dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] rounded-full px-3 py-1.5 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-outlined text-[14px] text-[#0b7a5c] dark:text-[#22c593]">calendar_today</span>
                                <span>{{ $kpi['period_label'] ?? 'Hari Ini' }}</span>
                                <span class="material-symbols-outlined text-[15px] text-slate-500 dark:text-[#8e9996]">expand_more</span>
                            </button>
                            <div x-show="openPeriod"
                                 @click.away="openPeriod = false"
                                 style="display: none;"
                                 class="absolute right-0 mt-1.5 w-52 bg-white dark:bg-[#141719] text-slate-900 dark:text-[#f1f5f4] rounded-2xl shadow-xl dark:shadow-[0_16px_40px_rgba(0,0,0,0.7)] border border-[#d7e0df] dark:border-[#23272a] z-50 overflow-hidden py-1">
                                <a href="?period=today" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'today' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1c2023]' }}">Hari Ini</a>
                                <a href="?period=yesterday" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'yesterday' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1c2023]' }}">Kemarin</a>
                                <a href="?period=this_week" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_week' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1c2023]' }}">Minggu Ini</a>
                                <a href="?period=this_month" class="block px-3.5 py-2 text-xs font-semibold {{ ($kpi['current_period'] ?? 'today') === 'this_month' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white' : 'hover:bg-slate-50 dark:hover:bg-[#1c2023]' }}">Bulan Ini</a>
                                <div class="my-1 border-t border-[#d7e0df] dark:border-[#23272a]"></div>
                                <button type="button"
                                        @click="openPeriod = false; showDatePickerModal = true"
                                        class="w-full text-left px-3.5 py-2 text-xs font-semibold flex items-center gap-1.5 cursor-pointer {{ ($kpi['current_period'] ?? 'today') === 'custom' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white' : 'text-[#0b7a5c] dark:text-[#22c593] hover:bg-slate-50 dark:hover:bg-[#1c2023]' }}">
                                    <span class="material-symbols-outlined text-[15px]">date_range</span>
                                    <span>Pilih Tanggal / Rentang</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Angka Omzet Utama + Badge Margin -->
                    <div class="mt-3 flex items-center gap-3 flex-wrap">
                        <span x-show="!hideBalance" class="text-slate-900 dark:text-[#f1f5f4] text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight tabular-nums">
                            Rp {{ number_format((float) ($kpi['revenue'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span x-show="hideBalance" style="display: none;" class="text-slate-900 dark:text-[#f1f5f4] text-2xl sm:text-3xl md:text-4xl font-bold tracking-widest tabular-nums">
                            Rp &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;
                        </span>

                        <span class="bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-[#23272a] text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center gap-1 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/>
                                <polyline points="16 7 22 7 22 13"/>
                            </svg>
                            <span>Margin {{ $kpi['margin_percent'] ?? 0 }}%</span>
                        </span>
                    </div>

                    <!-- Baris Sub-info -->
                    <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-[#8e9996] font-medium">
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>Untung Bersih:</span>
                            <strong class="text-emerald-700 dark:text-emerald-400 font-semibold tabular-nums" x-text="hideBalance ? 'Rp ••••••' : 'Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}'">
                                Rp {{ number_format((float) ($kpi['profit'] ?? 0), 0, ',', '.') }}
                            </strong>
                        </span>

                        <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-[#8e9996] font-medium">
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
                           class="bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] text-white border border-[#0f8a6c] dark:border-[#23272a] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">add_card</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-white/80 leading-tight block truncate">Top Up Stok</span>
                                <span class="text-xs font-semibold text-white leading-tight block truncate">Catat Kulakan</span>
                            </div>
                        </a>

                        <a href="{{ route('reports.index') }}"
                           class="bg-slate-50 hover:bg-[#eaf7f3]/60 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-slate-800 dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">monitoring</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-[#0b7a5c] dark:text-[#22c593] leading-tight block truncate">Rekap &amp; PDF</span>
                                <span class="text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] leading-tight block truncate">Tarik Laporan</span>
                            </div>
                        </a>
                    </div>
                </div>
            @else
                <!-- KARTU UTAMA KARYAWAN: RINGKASAN TUGAS & STOK HARIAN -->
                <div class="bg-white dark:bg-[#141719] rounded-3xl p-4 sm:p-5 md:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.06)] dark:shadow-none border border-[#d7e0df] dark:border-[#23272a] transition-colors duration-200">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-[#eaf7f3] dark:bg-[#1c2023] border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">inventory_2</span>
                            </span>
                            <span class="text-slate-800 dark:text-[#f1f5f4] font-semibold text-xs sm:text-sm whitespace-nowrap">
                                RINGKASAN TUGAS &amp; STOK HARIAN
                            </span>
                        </div>
                        <span class="text-xs font-medium text-slate-500 dark:text-[#8e9996] tabular-nums">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('inventory.materials') }}"
                           class="bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] text-white border border-[#0f8a6c] dark:border-[#23272a] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-white shrink-0">
                                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-white/80 leading-tight block truncate">Cek Rak Warung</span>
                                <span class="text-xs font-semibold text-white leading-tight block truncate">Cek Stok Rak</span>
                            </div>
                        </a>

                        <a href="{{ route('purchases.index') }}"
                           class="bg-slate-50 hover:bg-[#eaf7f3]/60 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-slate-900 dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 flex items-center gap-2.5 sm:gap-3 transition-colors active:scale-[0.98]">
                            <div class="w-9 h-9 rounded-xl bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-medium text-[#0b7a5c] dark:text-[#22c593] truncate">Kulakan Pasar</div>
                                <div class="text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] truncate">Catat Barang Masuk</div>
                            </div>
                        </a>
                    </div>
                </div>
            @endif
        </section>

        {{-- ===================================================================
             2. RINGKASAN STOK & SISA KEMARIN DI FIRST FOLD (3 KARTU MODERN BEBAS ELIPSIS)
             =================================================================== --}}
        <section aria-label="Ringkasan Kondisi Stok" class="grid grid-cols-3 gap-2.5 sm:gap-3.5">
            <!-- Kartu 1: Stok Habis (Merah Rose / Crimson Tajam) -->
            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#141719] hover:bg-slate-50/80 dark:hover:bg-[#1c2023] border border-slate-200/80 dark:border-[#23272a] rounded-2xl px-2.5 py-3 sm:p-4 text-left transition-all active:scale-[0.98] cursor-pointer shadow-sm dark:shadow-none flex flex-col justify-between">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] leading-tight">Stok Habis</span>
                    <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-1">
                    <span class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-rose-600 dark:text-rose-400 tabular-nums leading-none">{{ $habisCount }}</span>
                    <span class="text-[10.5px] sm:text-xs font-medium text-slate-400 dark:text-[#8e9996]">barang</span>
                </div>
                <span class="text-[10.5px] sm:text-xs text-rose-600 dark:text-rose-400 font-semibold block mt-1.5 leading-tight">Wajib kulakan</span>
            </button>

            <!-- Kartu 2: Stok Menipis (Kuning Amber Hangat) -->
            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#141719] hover:bg-slate-50/80 dark:hover:bg-[#1c2023] border border-slate-200/80 dark:border-[#23272a] rounded-2xl px-2.5 py-3 sm:p-4 text-left transition-all active:scale-[0.98] cursor-pointer shadow-sm dark:shadow-none flex flex-col justify-between">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] leading-tight">Stok Menipis</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-1">
                    <span class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-amber-500 dark:text-amber-400 tabular-nums leading-none">{{ $menipisCount }}</span>
                    <span class="text-[10.5px] sm:text-xs font-medium text-slate-400 dark:text-[#8e9996]">barang</span>
                </div>
                <span class="text-[10.5px] sm:text-xs text-amber-600 dark:text-amber-400 font-semibold block mt-1.5 leading-tight">Di bawah aman</span>
            </button>

            <!-- Kartu 3: Sisa Kemarin (Hijau Emerald Segar ala GoPay) -->
            <button type="button"
                    @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                    class="bg-white dark:bg-[#141719] hover:bg-slate-50/80 dark:hover:bg-[#1c2023] border border-slate-200/80 dark:border-[#23272a] rounded-2xl px-2.5 py-3 sm:p-4 text-left transition-all active:scale-[0.98] cursor-pointer shadow-sm dark:shadow-none flex flex-col justify-between">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] leading-tight">Sisa Kemarin</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-1">
                    <span class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-emerald-600 dark:text-emerald-400 tabular-nums leading-none">{{ $fifoItems->count() }}</span>
                    <span class="text-[10.5px] sm:text-xs font-medium text-slate-400 dark:text-[#8e9996]">barang</span>
                </div>
                <span class="text-[10.5px] sm:text-xs text-emerald-600 dark:text-emerald-400 font-semibold block mt-1.5 leading-tight">Jual duluan</span>
            </button>
        </section>

        {{-- ===================================================================
             3. KARTU "PENGINGAT" TERPADU ALA GOPAY (SMART VISIBILITY)
             Hanya dirender jika ada minimal 1 barang wajib beli/menipis ATAU Sisa Kemarin
             =================================================================== --}}
        @if($criticalItems->isNotEmpty() || $fifoItems->isNotEmpty())
            <section id="daftar-belanja" aria-label="Pengingat Belanja dan Sisa Kemarin">
                <div class="bg-white dark:bg-[#141719] rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-[#23272a] shadow-sm dark:shadow-none overflow-hidden transition-colors">
                    <!-- Header Kartu (Dalam Radius): Tombol Lingkaran Lipat (v) + Judul "Pengingat" & 1 Pill "Lihat Semua ->" -->
                    <div class="px-4 py-3.5 sm:px-5 sm:py-4 flex items-center justify-between gap-3 bg-white dark:bg-[#141719]">
                        <button type="button"
                                @click="reminderOpen = !reminderOpen"
                                :aria-expanded="reminderOpen"
                                class="inline-flex items-center gap-2.5 text-left group cursor-pointer">
                            <span class="w-7 h-7 rounded-full bg-slate-100 group-hover:bg-slate-200/80 dark:bg-[#1c2023] dark:group-hover:bg-[#23272a] border border-slate-200/80 dark:border-[#23272a] flex items-center justify-center text-slate-600 dark:text-[#f1f5f4] transition-colors shrink-0">
                                <svg class="w-3.5 h-3.5 transition-transform duration-200"
                                     :class="reminderOpen ? 'rotate-0' : '-rotate-90'"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </span>
                            <h2 class="text-[15px] sm:text-base font-bold text-slate-900 dark:text-[#f1f5f4] tracking-tight">
                                Pengingat
                            </h2>
                        </button>

                        <a href="{{ route('spk.index') }}"
                           class="px-3.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100/80 dark:bg-[#22c593]/15 dark:hover:bg-[#10b981] border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 text-xs font-semibold inline-flex items-center gap-1 transition-colors shrink-0">
                            <span>Lihat Semua</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>

                    <!-- Isi Kartu Berpola Daftar Ringkas Bergaris Putus-Putus ala GoPay -->
                    <div x-show="reminderOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="border-t border-dashed border-slate-200 dark:border-[#23272a] divide-y divide-dashed divide-amber-200/80 dark:divide-[#23272a] bg-[#FFFDF5] dark:bg-[#141719]">

                        {{-- Baris 1: Barang Wajib Beli / Menipis (Prioritas Teratas) --}}
                        @if($criticalItems->isNotEmpty())
                            @php
                                $topCritical = $criticalItems->first();
                                $topName = $topCritical->name ?? $topCritical->nama_barang ?? '-';
                                $topStatus = strtolower((string) ($topCritical->stock_status ?? $topCritical->status ?? 'habis'));
                                $topStock = (float) ($topCritical->current_stock ?? 0);
                                $topUnit = $topCritical->unit ?? 'Kg';
                                $topUnitLower = strtolower($topUnit);
                                $topRestock = (float) ($topCritical->recommended_restock_qty ?? 0);
                                $topEstCost = (float) ($topCritical->estimated_restock_cost ?? $topCritical->estimated_cost ?? 0);
                                $topImg = $topCritical->image_url ?? asset('images/commodities/default-commodity.svg');
                                $topStockFormatted = $topStatus === 'habis' ? '0' : number_format($topStock, $topStock == (int) $topStock ? 0 : 1, ',', '.');
                                $extraCriticalCount = max(0, $criticalItems->count() - 1);
                            @endphp
                            <div class="px-4 py-3.5 sm:px-5 sm:py-4 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <img src="{{ $topImg }}"
                                         alt="{{ $topName }}"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                         class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-slate-200/80 dark:border-[#23272a] bg-white dark:bg-[#141719] block" />

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-[#f1f5f4] leading-snug">
                                                {{ $topName }}
                                            </h3>
                                            @if($extraCriticalCount > 0)
                                                <span class="text-[10.5px] font-semibold text-rose-600 dark:text-rose-400 tabular-nums">
                                                    (+{{ $extraCriticalCount }} barang lainnya)
                                                </span>
                                            @endif
                                        </div>

                                        <p class="mt-0.5 text-[11px] sm:text-xs text-slate-600 dark:text-[#8e9996] leading-relaxed tabular-nums flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                            <strong class="{{ $topStatus === 'habis' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }} font-bold">
                                                {{ strtoupper($topStatus) }} ({{ $topStockFormatted }} {{ $topUnitLower }})
                                            </strong>
                                            <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                            <span class="font-semibold text-slate-700 dark:text-slate-300">
                                                Beli +{{ number_format($topRestock, 0, ',', '.') }} {{ $topUnitLower }}
                                            </span>
                                            @if($isOwner)
                                                <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                                <span>Est. &plusmn;Rp {{ number_format($topEstCost, 0, ',', '.') }}</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <a href="{{ route('purchases.index') }}"
                                   class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white text-xs font-semibold transition-colors active:scale-95 shrink-0 shadow-2xs">
                                    Belanja
                                </a>
                            </div>
                        @endif

                        {{-- Baris 2: Sisa Kemarin (Jual Duluan) di bawah garis putus-putus dalam kartu yang sama --}}
                        @if($fifoItems->isNotEmpty())
                            <div class="px-4 py-3.5 sm:px-5 sm:py-4 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 rounded-xl bg-amber-100/80 dark:bg-amber-500/15 border border-amber-200/80 dark:border-amber-500/25 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9"/>
                                            <path d="M12 7v5l3 2"/>
                                        </svg>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-[#f1f5f4] leading-snug">
                                            Sisa Kemarin &bull; Pajang Rak Depan ({{ $fifoItems->count() }} barang)
                                        </h3>
                                        <p class="mt-0.5 text-[11px] sm:text-xs text-slate-600 dark:text-[#8e9996] leading-relaxed line-clamp-2">
                                            Jual duluan: <strong class="font-semibold text-amber-800 dark:text-amber-300">{{ $fifoItems->pluck('name')->implode(', ') }}</strong>
                                        </p>
                                    </div>
                                </div>

                                <button type="button"
                                        @click="selectedCategory = 'KRITIS'; document.getElementById('daftar-stok-warung')?.scrollIntoView({ behavior: 'smooth' })"
                                        class="px-3.5 py-1.5 rounded-full bg-white hover:bg-amber-50 dark:bg-[#1c2023] dark:hover:bg-[#23272a] text-amber-700 dark:text-amber-300 border border-amber-300/80 dark:border-amber-500/35 text-xs font-semibold transition-colors active:scale-95 shrink-0 cursor-pointer">
                                    Cek
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <!-- ===================================================================
             4. DAFTAR STOK KOMODITAS WARUNG PER KATEGORI
             =================================================================== -->
        <section id="daftar-stok-warung" class="flex flex-col gap-3">
            <div class="bg-white dark:bg-[#141719] p-4 sm:p-5 rounded-2xl shadow-sm dark:shadow-none border border-slate-200/80 dark:border-[#23272a] flex flex-col gap-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[19px]">inventory_2</span>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                                Daftar Stok Barang Warung Adhi Jaya
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-[#8e9996]">
                                Pilih kategori atau ketik nama barang untuk mencari stok dengan cepat
                            </p>
                        </div>
                    </div>

                    <div x-show="selectedCategory === 'ALL' && searchQuery.trim() === ''"
                         role="group"
                         aria-label="Mode Tampilan Kategori"
                         class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] self-start sm:self-center shrink-0">
                        <button type="button"
                                @click="expandAll(true)"
                                :aria-pressed="Object.values(openSections).every(Boolean)"
                                :class="Object.values(openSections).every(Boolean)
                                    ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] shadow-2xs font-semibold'
                                    : 'bg-transparent text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-transparent font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1 cursor-pointer transition-colors">
                            <span class="material-symbols-outlined text-[15px]">unfold_more</span>
                            <span>Buka Semua</span>
                        </button>
                        <button type="button"
                                @click="expandAll(false)"
                                :aria-pressed="!Object.values(openSections).every(Boolean)"
                                :class="!Object.values(openSections).every(Boolean)
                                    ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] shadow-2xs font-semibold'
                                    : 'bg-transparent text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-transparent font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1 cursor-pointer transition-colors">
                            <span class="material-symbols-outlined text-[15px]">unfold_less</span>
                            <span>Ringkas</span>
                        </button>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="relative">
                    <span class="material-symbols-outlined text-slate-400 dark:text-[#8e9996] absolute left-3.5 top-1/2 -translate-y-1/2 text-[19px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari cepat barang (Cabai, Jagung, Bawang, Minyak, Beras, Telur)..."
                           class="w-full bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-xl pl-10 pr-9 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                    <button type="button"
                           x-show="searchQuery.length > 0"
                           @click="searchQuery = ''"
                           class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8e9996] hover:text-slate-600 dark:hover:text-[#f1f5f4] cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- Filter Tab Kategori Kapsul -->
                <div class="flex items-center gap-1.5 overflow-x-auto md:overflow-visible md:flex-wrap no-scrollbar pr-3 md:pr-0 pb-0.5">
                    <button type="button"
                            @click="selectedCategory = 'ALL'"
                            :class="selectedCategory === 'ALL' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                            class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                        Semua ({{ $sawItems->count() }})
                    </button>
                    <button type="button"
                            @click="selectedCategory = 'KRITIS'"
                            :class="selectedCategory === 'KRITIS' ? 'bg-rose-600 dark:bg-rose-700 text-white border border-rose-600 dark:border-rose-500/60 font-semibold' : 'bg-rose-50/80 dark:bg-[#1c2023] text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 font-medium hover:bg-rose-100/80 dark:hover:bg-[#23272a]'"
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
                                :class="selectedCategory === @js($catKey) ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                                class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                            {{ $meta['tab'] }} ({{ $catCount }})
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Accordion Kelompok Kategori (Opsi 1: Soft-Tinted Icon Box, 2 Baris Bersih & Seragam) -->
            <div class="flex flex-col gap-3">
                @foreach($categoryGroupsMeta as $catKey => $meta)
                    @php
                        $groupItems = $sawItems->where('kategori', $catKey)->values();
                        $groupCriticalCount = $groupItems->whereIn('stock_status', ['habis', 'menipis'])->count();
                    @endphp

                    @if($groupItems->isNotEmpty())
                        <div x-show="selectedCategory === 'ALL' || selectedCategory === 'KRITIS' || selectedCategory === @js($catKey)"
                             class="rounded-2xl bg-white dark:bg-[#141719] shadow-sm dark:shadow-none border border-slate-200/80 dark:border-[#23272a] overflow-hidden">

                            <!-- Accordion Category Header: Soft-Tinted SVG Icon Box + 2 Baris Konsisten -->
                            <button type="button"
                                    @click="toggleSection(@js($catKey))"
                                    :class="isSectionOpen(@js($catKey)) ? 'border-b border-slate-200/80 dark:border-[#23272a]' : ''"
                                    class="w-full px-4 py-3.5 sm:px-5 sm:py-4 bg-white dark:bg-[#141719] hover:bg-slate-50/80 dark:hover:bg-[#1c2023]/80 flex items-center justify-between gap-3.5 text-left transition-colors cursor-pointer">
                                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                    <!-- Soft-Tinted Icon Box (SVG Vektor Berkode Warna) -->
                                    <span class="w-11 h-11 rounded-2xl {{ $meta['boxClass'] }} flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            {!! $meta['svg'] !!}
                                        </svg>
                                    </span>

                                    <!-- Struktur 2 Baris Lega Tanpa Pill Bertumpuk & Tanpa Rincian Contoh Barang -->
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-sm sm:text-[15px] font-bold text-slate-900 dark:text-[#f1f5f4] leading-snug">
                                            {{ $meta['title'] }}
                                        </h3>
                                        <div class="mt-0.5 flex items-center flex-wrap gap-x-1.5 gap-y-0.5 text-xs font-medium text-slate-500 dark:text-[#8e9996] tabular-nums">
                                            <span>{{ $groupItems->count() }} barang</span>
                                            @if($groupCriticalCount > 0)
                                                <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                                <span class="text-rose-600 dark:text-rose-400 font-semibold">{{ $groupCriticalCount }} perlu beli</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <span class="material-symbols-outlined text-[22px] text-slate-400 dark:text-[#8e9996] transition-transform duration-200 shrink-0"
                                      :class="isSectionOpen(@js($catKey)) ? 'rotate-180 text-[#0b7a5c] dark:text-[#22c593]' : ''">
                                    expand_more
                                </span>
                            </button>

                            <!-- Accordion Body: Grid 2 Kolom (Kartu Per-Barang Lega & Harga Tidak Terpotong) -->
                            <div x-show="isSectionOpen(@js($catKey))" x-transition class="p-3.5 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5 bg-white dark:bg-[#141719]">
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
                                            $subTextClass = 'text-rose-600 dark:text-rose-400';
                                        } elseif ($isMenipis) {
                                            $badgeClass = 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/35';
                                            $badgeLabel = 'MENIPIS';
                                            $subTextClass = 'text-amber-700 dark:text-amber-400';
                                        } else {
                                            $badgeClass = 'bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-[#23272a]';
                                            $badgeLabel = 'AMAN';
                                            $subTextClass = 'text-emerald-700 dark:text-emerald-400';
                                        }
                                    @endphp

                                    <div x-show="matchesItem(@js($itemName), @js($itemKategori), @js($itemStatus), {{ $itemIsFifo ? 'true' : 'false' }}, @js($itemUnit))"
                                         class="p-4 rounded-2xl bg-slate-50/85 dark:bg-[#1c2023] border border-slate-200/80 dark:border-[#23272a] hover:border-[#0f8a6c] dark:hover:border-[#23272a] transition-colors flex items-start gap-3.5">

                                        <!-- Thumbnail Barang -->
                                        <img src="{{ $itemImgUrl }}"
                                             alt="{{ $itemName }}"
                                             loading="lazy"
                                             onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                             class="w-14 h-14 shrink-0 rounded-xl overflow-hidden object-cover object-center border border-slate-200/80 dark:border-[#23272a] bg-white dark:bg-[#141719] block mt-0.5" />

                                        <!-- Area Konten Kartu Lega -->
                                        <div class="flex-1 min-w-0 flex flex-col">
                                            <!-- Baris Atas: Nama Barang (Maks 2 Baris) di Kiri + Badge Status di Pojok Kanan Atas -->
                                            <div class="flex items-start justify-between gap-2.5">
                                                <h4 class="text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] leading-snug line-clamp-2 break-words">
                                                    {{ $itemName }}
                                                </h4>
                                                <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide shrink-0 {{ $badgeClass }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </div>

                                            <!-- Pengingat Sisa Kemarin / Harga Belum Diatur (Jarak Vertikal Lega) -->
                                            @if($itemIsFifo || ($isOwner && !empty($item->price_unset)))
                                                <div class="mt-2 mb-0.5 flex flex-wrap items-center gap-1.5">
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
                                            @endif

                                            <!-- Baris Tengah (Lebar Penuh Area Teks, flex-wrap Tanpa Truncate agar Harga & Satuan Utuh) -->
                                            <div class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-slate-600 dark:text-[#8e9996] tabular-nums leading-relaxed">
                                                @if($isOwner)
                                                    <span>Beli: <strong class="font-medium text-slate-700 dark:text-slate-300">Rp {{ number_format($itemCost, 0, ',', '.') }}/{{ $itemUnit }}</strong></span>
                                                    @if($item->linked_menu ?? null)
                                                        <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                                        <span>Jual: <strong class="font-medium text-slate-700 dark:text-slate-300">Rp {{ number_format((float) ($item->linked_menu->price_eceran ?? 0), 0, ',', '.') }}/{{ $item->linked_menu->sale_unit ?? $itemUnit }}</strong></span>
                                                    @endif
                                                @else
                                                    <span>Satuan: <strong class="font-medium text-slate-700 dark:text-slate-300">{{ $itemUnit }}</strong></span>
                                                @endif
                                            </div>

                                            <!-- Baris Bawah: Stok Tebal & Kontras di Kiri + Prioritas #XX di Kanan -->
                                            <div class="mt-2.5 pt-2 border-t border-slate-200/75 dark:border-[#23272a] flex items-center justify-between gap-2 tabular-nums">
                                                <span class="text-xs font-bold {{ $subTextClass }}">
                                                    Stok: {{ number_format($itemStock, $itemStock == (int) $itemStock ? 0 : 1, ',', '.') }} {{ $itemUnit }}
                                                </span>
                                                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996]">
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

                <div x-show="visibleItemsCount === 0"
                     style="display: none;"
                     class="py-10 px-4 text-center rounded-2xl bg-slate-50/70 dark:bg-[#1c2023] border border-dashed border-[#d7e0df] dark:border-[#242a2e]">
                    <span class="material-symbols-outlined text-[30px] text-slate-300 dark:text-slate-600">search_off</span>
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 mt-1.5">Tidak ada barang yang cocok</p>
                    <p class="text-[11px] text-slate-500 dark:text-[#8e9996] mt-0.5">Ubah kata kunci pencarian atau pilih kategori lain.</p>
                </div>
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
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-5 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">date_range</span>
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-[#f1f5f4]">Filter Tanggal Historis Omzet</h3>
                            <p class="text-[11px] text-slate-500 dark:text-[#8e9996] tabular-nums">Maksimal hingga hari ini ({{ now()->translatedFormat('d M Y') }})</p>
                        </div>
                    </div>
                    <button type="button"
                            @click="showDatePickerModal = false"
                            class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] flex items-center justify-center cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                @if($errors->hasAny(['date', 'start_date', 'end_date']))
                    <div class="mt-3 p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-500/40 text-xs text-rose-700 dark:text-rose-300 font-medium">
                        {{ $errors->first('date') ?: ($errors->first('start_date') ?: $errors->first('end_date')) }}
                    </div>
                @endif

                <!-- Switch Mode: 1 Tanggal vs Rentang Tanggal -->
                <div class="mt-4 grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a]">
                    <button type="button"
                            @click="dateMode = 'single'"
                            :class="dateMode === 'single' ? 'bg-white dark:bg-[#141719] text-[#0b7a5c] dark:text-[#22c593] border border-[#d7e0df] dark:border-[#23272a] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8e9996] border border-transparent font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition-colors cursor-pointer">
                        1 Tanggal Spesifik
                    </button>
                    <button type="button"
                            @click="dateMode = 'range'"
                            :class="dateMode === 'range' ? 'bg-white dark:bg-[#141719] text-[#0b7a5c] dark:text-[#22c593] border border-[#d7e0df] dark:border-[#23272a] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8e9996] border border-transparent font-medium'"
                            class="py-1.5 px-3 rounded-lg text-xs transition-colors cursor-pointer">
                        Rentang Tanggal
                    </button>
                </div>

                <!-- Form 1 Tanggal Spesifik -->
                <form x-show="dateMode === 'single'" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Pilih Tanggal</label>
                        <input type="date"
                               name="date"
                               x-model="filterSingleDate"
                               max="{{ now()->toDateString() }}"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] transition-colors">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Terapkan Tanggal
                        </button>
                    </div>
                </form>

                <!-- Form Rentang Tanggal -->
                <form x-show="dateMode === 'range'" style="display: none;" method="GET" action="{{ route('dashboard') }}" class="mt-4 space-y-3.5">
                    <input type="hidden" name="period" value="custom">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Dari Tanggal</label>
                            <input type="date"
                                   name="start_date"
                                   x-model="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Sampai Tanggal</label>
                            <input type="date"
                                   name="end_date"
                                   x-model="filterEndDate"
                                   :min="filterStartDate"
                                   max="{{ now()->toDateString() }}"
                                   required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('dashboard', ['period' => 'today']) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] transition-colors">
                            Reset Hari Ini
                        </a>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Terapkan Rentang
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
