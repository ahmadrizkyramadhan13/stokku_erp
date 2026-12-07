<x-app-layout>
    @php
        $period = $period ?? 'today';
        $todayRevenue = (float) ($todayRevenue ?? 0);
        $todayPurchases = (float) ($todayPurchases ?? 0);
        $todayOperationalExpenses = (float) ($todayOperationalExpenses ?? 0);
        $todaySpoilage = (float) ($todaySpoilage ?? 0);
        $todayNetProfit = (float) ($todayNetProfit ?? 0);
        $monthRevenue = (float) ($monthRevenue ?? 0);
        $monthPurchases = (float) ($monthPurchases ?? 0);
        $monthHpp = (float) ($monthHpp ?? 0);
        $monthExpenses = (float) ($monthExpenses ?? (($monthOperationalExpenses ?? 0) + ($monthSpoilage ?? 0)));
        $monthNetProfit = (float) ($monthNetProfit ?? 0);
        $totalAssetValue = (float) ($totalAssetValue ?? 0);
        $fifoAssetValue = (float) ($fifoAssetValue ?? ($waCard['fifo_asset_value'] ?? 0));
        $avgMarginPct = (float) ($avgMarginPct ?? 20);
        $topSawItems = collect($topSawItems ?? []);
        $recentExpenses = collect($recentExpenses ?? []);
        $waCard = $waCard ?? [];

        // Perhitungan bar chart Pendapatan vs Pengeluaran untuk Hari Ini & Bulan Ini
        $todayOutflow = (float) ($todayPurchases + $todayOperationalExpenses + $todaySpoilage);
        $todayMaxBar = max(1, $todayRevenue, $todayOutflow);
        $todayRevPct = $todayRevenue > 0 ? min(100, max(6, round(($todayRevenue / $todayMaxBar) * 100))) : 0;
        $todayOutPct = $todayOutflow > 0 ? min(100, max(6, round(($todayOutflow / $todayMaxBar) * 100))) : 0;
        $todayOutRatioPct = $todayRevenue > 0 ? round(($todayOutflow / $todayRevenue) * 100, 1) : 0;

        $monthOutflow = (float) ($monthPurchases + $monthExpenses);
        $monthMaxBar = max(1, $monthRevenue, $monthOutflow);
        $monthRevPct = $monthRevenue > 0 ? min(100, max(6, round(($monthRevenue / $monthMaxBar) * 100))) : 0;
        $monthOutPct = $monthOutflow > 0 ? min(100, max(6, round(($monthOutflow / $monthMaxBar) * 100))) : 0;
        $monthOutRatioPct = $monthRevenue > 0 ? round(($monthOutflow / $monthRevenue) * 100, 1) : 0;
    @endphp

    <div x-data="{
            activeTab: @js($period === 'this_month' ? 'this_month' : 'today'),
            showExpenseModal: false
        }"
        class="flex flex-col gap-5">

        <!-- ===================================================================
             FLASH MESSAGE
             =================================================================== -->
        @if(session('success'))
            <div class="bg-teal-50 dark:bg-teal-950/50 border border-teal-200 dark:border-teal-800/70 text-slate-900 dark:text-slate-100 px-4 py-3 rounded-xl flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-[#0F766E] dark:text-teal-400">check_circle</span>
                    <span class="text-xs font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- ===================================================================
             1. PAGE HEADER RINGKAS + SWITCHER PERIODE + UNDUH PDF DI AREA ATAS
             =================================================================== -->
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-1">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-slate-100 tracking-tight">
                        Laporan Usaha &amp; Keuangan
                    </h1>
                    <span class="px-2 py-0.5 rounded-md bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 text-xs font-medium tabular-nums">
                        Margin rata-rata {{ $avgMarginPct }}%
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau omzet kotor, modal belanja pasar, keuntungan bersih warung, serta daftar prioritas kulakan esok pagi
                </p>
            </div>

            <!-- Kontrol Periode & Unduh PDF yang Mudah Diakses di Area Atas -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <!-- Switcher Periode: Hari Ini / Bulan Ini -->
                <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700" role="group" aria-label="Pilih periode laporan">
                    <button type="button"
                            @click="activeTab = 'today'"
                            :aria-pressed="activeTab === 'today'"
                            :class="activeTab === 'today'
                                ? 'bg-[#0F766E] text-white font-semibold shadow-2xs'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-medium'"
                            class="px-3 py-1.5 rounded-md text-xs transition-colors cursor-pointer whitespace-nowrap">
                        Hari Ini
                    </button>
                    <button type="button"
                            @click="activeTab = 'this_month'"
                            :aria-pressed="activeTab === 'this_month'"
                            :class="activeTab === 'this_month'
                                ? 'bg-[#0F766E] text-white font-semibold shadow-2xs'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-medium'"
                            class="px-3 py-1.5 rounded-md text-xs transition-colors cursor-pointer whitespace-nowrap">
                        Bulan Ini ({{ now()->translatedFormat('M Y') }})
                    </button>
                </div>

                <!-- Tombol Unduh PDF Langsung di Area Atas -->
                <a :href="'{{ route('reports.finance') }}?period=' + activeTab"
                   class="h-9 px-3.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                    <span class="material-symbols-outlined text-[16px]">download</span>
                    <span>Unduh PDF Keuangan</span>
                </a>

                <a href="{{ route('reports.inventory') }}"
                   class="h-9 px-3 rounded-lg bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-medium inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                    <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400">picture_as_pdf</span>
                    <span>PDF Stok Rak</span>
                </a>
            </div>
        </header>

        <!-- ===================================================================
             2. TIGA KARTU KPI UTAMA (TAJAM, BERSIH, TABULAR-NUMS)
             =================================================================== -->
        <!-- KPI Hari Ini -->
        <section x-show="activeTab === 'today'" aria-label="Ringkasan KPI Hari Ini" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Omzet Kotor (Hari Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">payments</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($todayRevenue, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Total penjualan kotor dari barang terjual</span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Modal Belanja Pasar (Hari Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 border border-amber-200/70 dark:border-amber-800/70 text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">shopping_bag</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($todayPurchases, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                    Beban ops &amp; susut: Rp {{ number_format($todayOperationalExpenses + $todaySpoilage, 0, ',', '.') }}
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-[#0F766E] rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Laba Bersih (Hari Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/70 dark:border-emerald-800/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">trending_up</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($todayNetProfit, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Omzet kotor dikurangi belanja pasar &amp; beban</span>
            </div>
        </section>

        <!-- KPI Bulan Ini -->
        <section x-show="activeTab === 'this_month'" style="display: none;" aria-label="Ringkasan KPI Bulan Ini" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Omzet Kotor (Bulan Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">payments</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($monthRevenue, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Akumulasi omzet kotor {{ now()->translatedFormat('F Y') }}</span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Modal Belanja Pasar (Bulan Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 border border-amber-200/70 dark:border-amber-800/70 text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">shopping_bag</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($monthPurchases, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                    Beban ops &amp; susut: Rp {{ number_format($monthExpenses, 0, ',', '.') }}
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-[#0F766E] rounded-xl p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Laba Bersih (Bulan Ini)</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/70 dark:border-emerald-800/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[17px]">trending_up</span>
                    </span>
                </div>
                <p class="text-2xl font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums tracking-tight leading-none">
                    Rp {{ number_format($monthNetProfit, 0, ',', '.') }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                    Nilai stok rak saat ini: Rp {{ number_format($totalAssetValue, 0, ',', '.') }}
                </span>
            </div>
        </section>

        <!-- ===================================================================
             3. GRAFIK PENDAPATAN VS PENGELUARAN & RINCIAN LABA (RINGKAS & SEIMBANG)
             =================================================================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <!-- Kartu Kiri: Grafik Pendapatan vs Pengeluaran -->
            <section class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[19px]">analytics</span>
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                                Grafik Pendapatan vs Pengeluaran
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="activeTab === 'today' ? 'Perbandingan arus kas masuk dan belanja hari ini' : 'Perbandingan akumulasi kas bulan berjalan'"></p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-medium shrink-0"
                          x-text="activeTab === 'today' ? 'Hari Ini' : 'Bulan Ini'"></span>
                </div>

                <!-- Bar Chart untuk Hari Ini -->
                <div x-show="activeTab === 'today'" class="space-y-3.5">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-[#0F766E]"></span>
                                <span>Pemasukan Kotor</span>
                            </span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                Rp {{ number_format($todayRevenue, 0, ',', '.') }}
                            </strong>
                        </div>
                        <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-md bg-[#0F766E] transition-[width] duration-300"
                                 style="width: {{ $todayRevPct }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-amber-500"></span>
                                <span>Total Pengeluaran &amp; Modal Belanja</span>
                            </span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                Rp {{ number_format($todayOutflow, 0, ',', '.') }}
                            </strong>
                        </div>
                        <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-md bg-amber-500 transition-[width] duration-300"
                                 style="width: {{ $todayOutPct }}%"></div>
                        </div>
                    </div>

                    <!-- Ringkasan Proporsional 3 Metrik Bawah Grafik -->
                    <div class="grid grid-cols-3 gap-2.5 pt-2">
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Rasio Belanja</span>
                            <strong class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5 block">{{ $todayOutRatioPct }}%</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Nilai Stok Rak</span>
                            <strong class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5 block">Rp {{ number_format($totalAssetValue, 0, ',', '.') }}</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Aset Stok FIFO</span>
                            <strong class="text-xs sm:text-sm font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums mt-0.5 block">Rp {{ number_format($fifoAssetValue, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Bar Chart untuk Bulan Ini -->
                <div x-show="activeTab === 'this_month'" style="display: none;" class="space-y-3.5">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-[#0F766E]"></span>
                                <span>Pemasukan Kotor Bulan Ini</span>
                            </span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                Rp {{ number_format($monthRevenue, 0, ',', '.') }}
                            </strong>
                        </div>
                        <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-md bg-[#0F766E] transition-[width] duration-300"
                                 style="width: {{ $monthRevPct }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-amber-500"></span>
                                <span>Total Pengeluaran &amp; Modal Belanja</span>
                            </span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                Rp {{ number_format($monthOutflow, 0, ',', '.') }}
                            </strong>
                        </div>
                        <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-md bg-amber-500 transition-[width] duration-300"
                                 style="width: {{ $monthOutPct }}%"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 pt-2">
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Rasio Belanja</span>
                            <strong class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5 block">{{ $monthOutRatioPct }}%</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Nilai Stok Rak</span>
                            <strong class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5 block">Rp {{ number_format($totalAssetValue, 0, ',', '.') }}</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">Aset Stok FIFO</span>
                            <strong class="text-xs sm:text-sm font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums mt-0.5 block">Rp {{ number_format($fifoAssetValue, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Kartu Kanan: Rincian Perhitungan Laba Warung & Catat Pengeluaran (Tanpa '+' Ganda) -->
            <section class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-3.5">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                            Rincian Perhitungan Laba Warung
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-md bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 text-[11px] font-medium"
                              x-text="activeTab === 'today' ? 'Hari Ini' : 'Bulan Ini'"></span>
                    </div>

                    <!-- Rincian Hari Ini -->
                    <div x-show="activeTab === 'today'" class="bg-slate-50/80 dark:bg-slate-950/70 rounded-lg p-3.5 border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Pemasukan kotor penjualan</span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Modal belanja pasar</span>
                            <strong class="font-medium text-rose-600 dark:text-rose-400 tabular-nums">- Rp {{ number_format($todayPurchases, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Biaya operasional (plastik, es, listrik)</span>
                            <strong class="font-medium text-rose-600 dark:text-rose-400 tabular-nums">- Rp {{ number_format($todayOperationalExpenses, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Susut barang layu / rusak</span>
                            <strong class="font-medium text-rose-600 dark:text-rose-400 tabular-nums">- Rp {{ number_format($todaySpoilage, 0, ',', '.') }}</strong>
                        </div>
                        <div class="pt-2.5 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900 dark:text-slate-100">Keuntungan Bersih Hari Ini</span>
                            <strong class="text-sm font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">
                                Rp {{ number_format($todayNetProfit, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>

                    <!-- Rincian Bulan Ini -->
                    <div x-show="activeTab === 'this_month'" style="display: none;" class="bg-slate-50/80 dark:bg-slate-950/70 rounded-lg p-3.5 border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Pemasukan kotor bulan ini</span>
                            <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Modal pokok barang terjual</span>
                            <strong class="font-medium text-rose-600 dark:text-rose-400 tabular-nums">- Rp {{ number_format($monthHpp, 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400">Total biaya operasional &amp; susut</span>
                            <strong class="font-medium text-rose-600 dark:text-rose-400 tabular-nums">- Rp {{ number_format($monthExpenses, 0, ',', '.') }}</strong>
                        </div>
                        <div class="pt-2.5 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900 dark:text-slate-100">Keuntungan Bersih Bulan Ini</span>
                            <strong class="text-sm font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">
                                Rp {{ number_format($monthNetProfit, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>
                </div>

                <!-- Tombol Catat Pengeluaran Tanpa Tanda '+' Ganda -->
                <button type="button"
                        @click="showExpenseModal = true"
                        class="w-full h-10 px-4 rounded-lg bg-slate-50 dark:bg-slate-800 hover:bg-teal-50 dark:hover:bg-teal-950/50 text-[#0F766E] dark:text-teal-300 border border-slate-200 dark:border-slate-700 hover:border-teal-300 dark:hover:border-teal-800 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">add</span>
                    <span>Catat Pengeluaran Operasional Warung</span>
                </button>
            </section>
        </div>

        <!-- ===================================================================
             4. DAFTAR URUTAN PRIORITAS BELANJA PASAR (DESKTOP TABLE + MOBILE CARD LIST)
             =================================================================== -->
        <section class="bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[19px]">checklist</span>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                            Urutan Prioritas Belanja Pasar Besok Pagi
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Daftar barang prioritas tertinggi berdasarkan kondisi stok, kecepatan laku, skor SAW, dan saran jumlah beli
                        </p>
                    </div>
                </div>

                <a href="{{ route('spk.index') }}"
                   class="h-9 px-3.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors self-start sm:self-center shrink-0">
                    <span>Lihat Semua Prioritas</span>
                    <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                </a>
            </div>

            <!-- Mobile Card List -->
            <div class="block md:hidden space-y-2.5">
                @foreach($topSawItems as $item)
                    @php
                        $itemName = $item->name ?? $item->nama_barang ?? '-';
                        $itemKategori = $item->kategori ?? $item->category ?? '-';
                        $itemStatus = strtolower((string) ($item->stock_status ?? $item->status ?? 'aman'));
                        $itemUnit = $item->unit ?? 'Kg';
                        $itemCurrentStock = (float) ($item->current_stock ?? 0);
                        $itemRestockQty = (float) ($item->recommended_restock_qty ?? 0);
                        $itemIsFifo = (bool) ($item->is_fifo ?? false);
                        $itemImgUrl = $item->image_url ?? asset('images/commodities/default-commodity.svg');
                        $isHabis = $itemStatus === 'habis';
                        $isMenipis = $itemStatus === 'menipis';
                        $itemRank = $item->saw_rank ?? $item->rank ?? $item->peringkat ?? $loop->iteration;
                        $dailySpeed = (float) ($item->avg_daily_demand ?? (($item->sold_qty ?? 0) > 0 ? round(($item->sold_qty ?? 0) / 30, 1) : ($item->popularity_score ?? 3)));
                        $viScore = (float) ($item->saw_score_exact ?? $item->saw_score ?? 0);
                    @endphp
                    <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#0F766E] text-white font-semibold text-xs tabular-nums shrink-0">
                                    #{{ $itemRank }}
                                </span>
                                <img src="{{ $itemImgUrl }}"
                                     alt="{{ $itemName }}"
                                     loading="lazy"
                                     onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                     class="w-11 h-11 shrink-0 rounded-lg object-cover border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800" />
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug break-words">{{ $itemName }}</h3>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block truncate">{{ $itemKategori }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                            @if($isHabis)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                    <span>Habis (0 {{ $itemUnit }})</span>
                                </span>
                            @elseif($isMenipis)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Menipis ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Aman ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                </span>
                            @endif

                            @if($itemIsFifo)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[10px] font-medium">
                                    Sisa Kemarin (FIFO)
                                </span>
                            @endif
                        </div>

                        <div class="pt-2 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
                            <div class="flex flex-col gap-0.5 text-[11px] text-slate-600 dark:text-slate-400">
                                <span>Laku: <strong class="font-semibold text-slate-800 dark:text-slate-200 tabular-nums">&plusmn; {{ number_format(max(1, $dailySpeed), 0, ',', '.') }} {{ $itemUnit }}/hari</strong></span>
                                <span>Skor SAW (V<sub>i</sub>): <strong class="font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums">{{ number_format($viScore, 3, ',', '.') }}</strong></span>
                            </div>

                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#0F766E] text-white font-semibold text-xs tabular-nums shrink-0">
                                Beli +{{ number_format($itemRestockQty, 0, ',', '.') }} {{ $itemUnit }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-950/80">
                            <th class="px-4 py-3 w-16 align-middle">Urutan</th>
                            <th class="px-4 py-3 align-middle">Nama Barang</th>
                            <th class="px-4 py-3 align-middle">Status Stok</th>
                            <th class="px-4 py-3 align-middle">Kecepatan Laku</th>
                            <th class="px-4 py-3 text-right align-middle">Skor SAW (V<sub>i</sub>)</th>
                            <th class="px-4 py-3 text-right align-middle">Saran Beli</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                        @foreach($topSawItems as $item)
                            @php
                                $itemName = $item->name ?? $item->nama_barang ?? '-';
                                $itemKategori = $item->kategori ?? $item->category ?? '-';
                                $itemStatus = strtolower((string) ($item->stock_status ?? $item->status ?? 'aman'));
                                $itemUnit = $item->unit ?? 'Kg';
                                $itemCurrentStock = (float) ($item->current_stock ?? 0);
                                $itemRestockQty = (float) ($item->recommended_restock_qty ?? 0);
                                $itemIsFifo = (bool) ($item->is_fifo ?? false);
                                $itemImgUrl = $item->image_url ?? asset('images/commodities/default-commodity.svg');
                                $isHabis = $itemStatus === 'habis';
                                $isMenipis = $itemStatus === 'menipis';
                                $itemRank = $item->saw_rank ?? $item->rank ?? $item->peringkat ?? $loop->iteration;
                                $dailySpeed = (float) ($item->avg_daily_demand ?? (($item->sold_qty ?? 0) > 0 ? round(($item->sold_qty ?? 0) / 30, 1) : ($item->popularity_score ?? 3)));
                                $viScore = (float) ($item->saw_score_exact ?? $item->saw_score ?? 0);
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#0F766E] text-white font-semibold text-xs tabular-nums">
                                        #{{ $itemRank }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $itemImgUrl }}"
                                             alt="{{ $itemName }}"
                                             loading="lazy"
                                             onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                             class="w-10 h-10 shrink-0 rounded-lg overflow-hidden object-cover object-center border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 block" />
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-semibold text-sm text-slate-900 dark:text-slate-100 leading-snug break-words">{{ $itemName }}</span>
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $itemKategori }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                        @if($isHabis)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 shrink-0"></span>
                                                <span>Habis (0 {{ $itemUnit }})</span>
                                            </span>
                                        @elseif($isMenipis)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                <span>Menipis ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                <span>Aman ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                            </span>
                                        @endif

                                        @if($itemIsFifo)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[10px] font-medium whitespace-nowrap">
                                                Sisa Kemarin (FIFO)
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle whitespace-nowrap font-medium text-slate-700 dark:text-slate-300 tabular-nums">
                                    &plusmn; {{ number_format(max(1, $dailySpeed), 0, ',', '.') }} {{ $itemUnit }} / hari
                                </td>
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums">
                                    {{ number_format($viScore, 3, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-teal-50 dark:bg-teal-950/60 border border-teal-200/80 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 font-semibold text-xs tabular-nums">
                                        Beli +{{ number_format($itemRestockQty, 0, ',', '.') }} {{ $itemUnit }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===================================================================
             5. RIWAYAT PENGELUARAN OPERASIONAL WARUNG
             =================================================================== -->
        <section class="bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[19px]">receipt_long</span>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                            Catatan Biaya Operasional &amp; Susut Barang
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pengeluaran plastik kresek, es batu, listrik, bensin pasar, dan susut barang
                        </p>
                    </div>
                </div>
            </div>

            <!-- Mobile Card List -->
            <div class="block md:hidden space-y-2.5">
                @forelse($recentExpenses as $exp)
                    <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 flex-wrap min-w-0">
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">
                                    {{ Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at ?? now())->translatedFormat('d M Y') }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[10px] font-medium">
                                    {{ $exp->category ?? 'Operasional' }}
                                </span>
                            </div>
                            <span class="text-xs font-semibold text-rose-600 dark:text-rose-400 tabular-nums whitespace-nowrap shrink-0">
                                Rp {{ number_format((float) ($exp->amount ?? 0), 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-800 dark:text-slate-200 leading-snug">
                            {{ $exp->description ?? '-' }}
                        </p>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada catatan biaya operasional.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/80 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <th class="py-3 px-4 w-36">Tanggal</th>
                            <th class="py-3 px-4 w-48">Kategori</th>
                            <th class="py-3 px-4">Keterangan</th>
                            <th class="py-3 px-4 text-right w-40">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                        @forelse($recentExpenses as $exp)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-medium text-slate-600 dark:text-slate-300 whitespace-nowrap tabular-nums">
                                    {{ Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at ?? now())->translatedFormat('d M Y') }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-[11px] font-medium">
                                        {{ $exp->category ?? 'Operasional' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-900 dark:text-slate-100 font-medium">{{ $exp->description ?? '-' }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-rose-600 dark:text-rose-400 tabular-nums whitespace-nowrap">
                                    Rp {{ number_format((float) ($exp->amount ?? 0), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada catatan biaya operasional.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===================================================================
             6. KARTU LAPORAN TUTUP WARUNG KE WHATSAPP OWNER
             =================================================================== -->
        @include('partials.wa-report-card', ['waCard' => $waCard, 'fifoAssetValue' => $fifoAssetValue, 'variant' => 'reports'])

        <!-- ===================================================================
             MODAL CATAT PENGELUARAN OPERASIONAL
             =================================================================== -->
        <div x-show="showExpenseModal"
             x-cloak
             style="display: none;"
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="showExpenseModal = false"
                 class="bg-white dark:bg-slate-900 rounded-xl max-w-md w-full p-5 sm:p-6 shadow-xl border border-slate-200 dark:border-slate-800">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <span class="text-xs font-medium text-[#0F766E] dark:text-teal-400">Biaya Operasional Warung</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">Catat Pengeluaran Baru</h3>
                    </div>
                    <button type="button" @click="showExpenseModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-slate-700 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('reports.store_expense') }}" method="POST" class="space-y-3.5 mt-4">
                    @csrf
                    <input type="hidden" name="expense_date" value="{{ now()->toDateString() }}">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Kategori Pengeluaran</label>
                        <select name="category" required
                                class="w-full h-10 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 px-3 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E]">
                            <option value="Plastik & Kemasan">Plastik Kresek &amp; Kemasan</option>
                            <option value="Es Batu & Pendingin">Es Batu &amp; Pendingin</option>
                            <option value="Transportasi Pasar">Bensin / Ongkos Angkut Pasar</option>
                            <option value="Listrik & Air">Listrik, Air &amp; Kebersihan</option>
                            <option value="Operasional Lainnya">Operasional Warung Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nominal Biaya</label>
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-3 text-xs font-semibold text-slate-400 select-none">Rp</span>
                            <input type="number" name="amount" min="500" step="500" placeholder="25000" required
                                   class="w-full h-10 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 pl-10 pr-3.5 text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E]" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Keterangan Singkat</label>
                        <input type="text" name="description" placeholder="Contoh: Beli 3 pak plastik kresek & es batu" required
                               class="w-full h-10 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 px-3.5 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E]" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showExpenseModal = false" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Simpan Pengeluaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
