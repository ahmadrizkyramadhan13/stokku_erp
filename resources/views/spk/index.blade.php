<x-app-layout>
    @php
        $user = Auth::user();
        $isOwner = $user ? $user->isOwner() : false;
        $sawItems = collect($sawItems ?? []);
        $waCard = $waCard ?? [];
        $sawSummary = $sawSummary ?? [];
        $habisCount = $sawItems->where('stock_status', 'habis')->count();
        $menipisCount = $sawItems->where('stock_status', 'menipis')->count();
        $amanCount = $sawItems->where('stock_status', 'aman')->count();
        $fifoList = $sawItems->where('is_fifo', true)->values();
        $urgentSawCount = (int) ($sawSummary['urgent_count'] ?? ($habisCount + $menipisCount));

        // Hitung ringkasan keuangan harian dari data waCard & sawSummary untuk kartu KPI atas
        $grossIncome = (float) ($waCard['today_revenue'] ?? 0);
        $hasSawBasketModal = isset($sawSummary['total_estimated_cost']) || isset($sawSummary['total_modal']);
        $shoppingModal = (float) ($sawSummary['total_estimated_cost'] ?? $sawSummary['total_modal'] ?? ($waCard['today_purchases'] ?? 0));
        $netProfit = (float) ($waCard['today_net_profit'] ?? max(0, $grossIncome - $shoppingModal));
        $totalOutflow = (float) (($waCard['today_purchases'] ?? 0) + ($waCard['today_expenses'] ?? 0));
        $effectiveOutflow = $totalOutflow > 0 ? $totalOutflow : $shoppingModal;
        $maxChartVal = max(1, $grossIncome, $effectiveOutflow);
        $incomeBarPct = $grossIncome > 0 ? min(100, max(6, round(($grossIncome / $maxChartVal) * 100))) : 0;
        $outflowBarPct = $effectiveOutflow > 0 ? min(100, max(6, round(($effectiveOutflow / $maxChartVal) * 100))) : 0;
    @endphp

    <div x-data="spkManager()" class="flex flex-col gap-5">

        <!-- ===================================================================
             1. PAGE HEADER RINGKAS KONSISTEN DENGAN HALAMAN LAPORAN
             =================================================================== -->
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-1">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-slate-100 tracking-tight">
                        Prioritas Belanja Pasar
                    </h1>
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 border border-amber-200/80 dark:border-amber-800/70 text-amber-800 dark:text-amber-300 text-xs font-medium tabular-nums">
                        {{ $habisCount + $menipisCount }} Stok Kritis
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Urutan belanja pasar esok pagi berdasarkan kondisi stok di rak, kecepatan laku harian, dan ketahanan kesegaran barang
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('inventory.materials') }}"
                   class="h-9 px-3.5 rounded-lg bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400">inventory_2</span>
                    <span>Update Stok Rak</span>
                </a>
                @if($isOwner)
                    <a href="{{ route('spk.export', ['days' => $days ?? 30]) }}"
                       class="h-9 px-3.5 rounded-lg bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-slate-400">download</span>
                        <span>Unduh PDF SPK</span>
                    </a>
                    <a href="{{ route('reports.index') }}"
                       class="h-9 px-3.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">bar_chart</span>
                        <span>Laporan Keuangan</span>
                    </a>
                @endif
            </div>
        </header>

        <!-- ===================================================================
             2. TIGA KARTU KPI UTAMA (OWNER FINANSIAL | STAF OPERASIONAL BERKONTRAS TINGGI)
             =================================================================== -->
        @if($isOwner)
            <section aria-label="Ringkasan KPI Prioritas Belanja Owner" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Pemasukan Kotor (Hari Ini)</span>
                        <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">payments</span>
                        </span>
                    </div>
                    <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                        Rp {{ number_format($grossIncome, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Omzet penjualan warung hari ini</span>
                </div>

                <!-- Subjudul Selaras dengan Perhitungan Total Keranjang Prioritas SAW -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Estimasi Modal Keranjang Belanja</span>
                        <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 border border-amber-200/70 dark:border-amber-800/70 text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">shopping_bag</span>
                        </span>
                    </div>
                    <p class="text-2xl font-semibold text-slate-900 dark:text-slate-50 tabular-nums tracking-tight leading-none">
                        Rp {{ number_format($shoppingModal, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                        @if($hasSawBasketModal)
                            Total {{ $urgentSawCount }} barang prioritas SAW ({{ $habisCount }} habis, {{ $menipisCount }} menipis)
                        @else
                            Total belanja kulakan pasar tercatat hari ini
                        @endif
                    </span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-[#0F766E] rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Keuntungan Bersih (Hari Ini)</span>
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/70 dark:border-emerald-800/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">trending_up</span>
                        </span>
                    </div>
                    <p class="text-2xl font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums tracking-tight leading-none">
                        Rp {{ number_format($netProfit, 0, ',', '.') }}
                    </p>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Laba bersih operasional warung hari ini</span>
                </div>
            </section>
        @else
            <!-- Tampilan Staf Gudang dengan Ikon Status Berkontras Jelas di Light & Dark Mode -->
            <section aria-label="Ringkasan KPI Operasional Staf Gudang" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Stok Habis Total</span>
                        <span class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800/70 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">cancel</span>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-semibold text-rose-600 dark:text-rose-400 tabular-nums leading-none">{{ $habisCount }}</span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Barang</span>
                    </div>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Wajib dibeli besok subuh</span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Stok Menipis</span>
                        <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/70 border border-amber-200 dark:border-amber-800/70 text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">warning</span>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-semibold text-amber-600 dark:text-amber-400 tabular-nums leading-none">{{ $menipisCount }}</span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Barang</span>
                    </div>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Di bawah batas aman rak</span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400">Wajib FIFO (Sisa Kemarin)</span>
                        <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/70 border border-teal-200 dark:border-teal-800/70 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">priority_high</span>
                        </span>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-semibold text-[#0F766E] dark:text-teal-300 tabular-nums leading-none">{{ $fifoList->count() }}</span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Komoditas</span>
                    </div>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Pajang di bagian paling depan rak</span>
                </div>
            </section>
        @endif

        <!-- ===================================================================
             3. PERBANDINGAN ARUS KAS / KESIAPAN RAK & PENGINGAT SISA KEMARIN
             =================================================================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <section class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
                @if($isOwner)
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[19px]">bar_chart</span>
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                                    Perbandingan Pendapatan vs Kebutuhan Modal
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Ringkasan arus uang masuk dan estimasi modal belanja pasar
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-medium tabular-nums shrink-0">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-[#0F766E]"></span>
                                    <span>Pendapatan Masuk (Omzet Hari Ini)</span>
                                </span>
                                <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                    Rp {{ number_format($grossIncome, 0, ',', '.') }}
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-md bg-[#0F766E] transition-[width] duration-300"
                                     style="width: {{ $incomeBarPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-amber-500"></span>
                                    <span>Pengeluaran &amp; Estimasi Modal Belanja</span>
                                </span>
                                <strong class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                    Rp {{ number_format($effectiveOutflow, 0, ',', '.') }}
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-md bg-amber-500 transition-[width] duration-300"
                                     style="width: {{ $outflowBarPct }}%"></div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[19px]">inventory</span>
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                                    Status Kesiapan Operasional Rak
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Proporsi ketersediaan barang dagangan di rak warung
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-medium tabular-nums shrink-0">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    @php
                        $totalKomoditas = max(1, $sawItems->count());
                        $amanPct = min(100, round(($amanCount / $totalKomoditas) * 100));
                        $kritisPct = min(100, round((($habisCount + $menipisCount) / $totalKomoditas) * 100));
                    @endphp

                    <div class="space-y-3.5">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span>
                                    <span>Kesiapan Stok Aman</span>
                                </span>
                                <strong class="font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">
                                    {{ $amanCount }} dari {{ $totalKomoditas }} Barang ({{ $amanPct }}%)
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-md bg-emerald-600 transition-[width] duration-300"
                                     style="width: {{ $amanPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-rose-600"></span>
                                    <span>Stok Kritis (Habis &amp; Menipis)</span>
                                </span>
                                <strong class="font-semibold text-rose-600 dark:text-rose-400 tabular-nums">
                                    {{ $habisCount + $menipisCount }} Barang ({{ $kritisPct }}%)
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-md bg-rose-600 transition-[width] duration-300"
                                     style="width: {{ $kritisPct }}%"></div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                    <span class="text-slate-600 dark:text-slate-400">
                        Status stok:
                        <strong class="font-semibold text-rose-600 dark:text-rose-400">{{ $habisCount }} Habis</strong>
                        &bull;
                        <strong class="font-semibold text-amber-600 dark:text-amber-400">{{ $menipisCount }} Menipis</strong>
                        &bull;
                        <strong class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $amanCount }} Aman</strong>
                    </span>
                    <span class="font-medium text-slate-700 dark:text-slate-300">
                        Total {{ $sawItems->count() }} komoditas
                    </span>
                </div>
            </section>

            <!-- Kartu Kanan: Pengingat Sisa Kemarin - Jual Duluan -->
            <section class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 text-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Sisa Kemarin (Jual Duluan)</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 tabular-nums">
                            {{ $fifoList->count() }} Barang
                        </span>
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Komoditas segar berikut masih memiliki stok sisa kemarin. Pajang di bagian paling depan rak agar terjual lebih dulu sebelum membuka belanjaan baru:
                    </p>

                    <div class="flex flex-wrap gap-1.5 tabular-nums">
                        @forelse($fifoList as $fItem)
                            <span class="px-2.5 py-1 rounded-lg bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200 text-xs font-medium">
                                {{ $fItem->name ?? $fItem->nama_barang ?? '-' }} ({{ number_format((float) ($fItem->current_stock ?? 0), 0, ',', '.') }} {{ $fItem->unit ?? 'Kg' }})
                            </span>
                        @empty
                            <span class="text-xs text-emerald-700 dark:text-emerald-400 font-medium">
                                Semua komoditas segar di rak merupakan stok baru.
                            </span>
                        @endforelse
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Cegah sayur &amp; bumbu layu di gudang</span>
                    <button type="button"
                            @click="filterStatus = 'SISA_KEMARIN'"
                            class="h-8 px-3 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-teal-50 dark:hover:bg-teal-950/50 text-[#0F766E] dark:text-teal-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                        Filter Sisa Kemarin
                    </button>
                </div>
            </section>
        </div>

        <!-- ===================================================================
             4. ASISTEN ALOKASI MODAL BELANJA PASAR (SEJAJAR PRESISI & IKON ERP)
             =================================================================== -->
        <section class="bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-[#0F766E] flex items-center justify-center shrink-0 p-1 overflow-hidden">
                        <img src="{{ asset('images/falah-mascot.png') }}" alt="AI Falah" class="w-full h-full object-contain select-none" />
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] font-semibold text-[#0F766E] dark:text-teal-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0F766E] dark:bg-teal-400"></span>
                            <span>AI Falah &bull; Simulasi Anggaran Kulakan</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                            Asisten Alokasi Modal Belanja Pasar
                        </h2>
                    </div>
                </div>

                <span class="text-xs text-slate-500 dark:text-slate-400">
                    Memadukan peringkat SAW (V<sub>i</sub>) &amp; batas ketahanan sayur segar
                </span>
            </div>

            <!-- Baris Input Modal Rp Sejajar Langsung dengan Tombol Racik Daftar Belanja (Tanpa Ruang Kosong) -->
            <div class="flex flex-col gap-2.5">
                <label for="ai_budget_modal_input" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Simulasi Modal Belanja Hari Ini
                </label>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative flex-1 flex items-center">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 select-none">
                            Rp
                        </span>
                        <input id="ai_budget_modal_input"
                               type="number"
                               x-model.number="aiBudgetModal"
                               step="50000"
                               min="50000"
                               placeholder="750000"
                               class="w-full h-10 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg pl-12 pr-4 text-sm font-semibold text-slate-900 dark:text-slate-100 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E] transition-colors" />
                    </div>

                    <button type="button"
                            @click="generateAiRestock()"
                            :disabled="isGeneratingRestock"
                            class="h-10 px-5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:opacity-50 shrink-0 whitespace-nowrap">
                        <template x-if="isGeneratingRestock">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Menghitung Alokasi...</span>
                            </span>
                        </template>
                        <template x-if="!isGeneratingRestock">
                            <span class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">calculate</span>
                                <span>Racik Daftar Belanja AI Falah</span>
                            </span>
                        </template>
                    </button>
                </div>

                <!-- Baris Pilihan Cepat Nominal di Bawah Input -->
                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                    <span class="text-[11px] text-slate-500 dark:text-slate-400 mr-1">Nominal cepat:</span>
                    <button type="button" @click="aiBudgetModal = 500000"
                            :class="aiBudgetModal === 500000 ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 500.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 750000"
                            :class="aiBudgetModal === 750000 ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 750.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 1000000"
                            :class="aiBudgetModal === 1000000 ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 1.000.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 1500000"
                            :class="aiBudgetModal === 1500000 ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold' : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 1.500.000
                    </button>
                </div>
            </div>

            <!-- Card Hasil Rekomendasi Alokasi Belanja AI Falah -->
            <div x-show="aiRestockResult" x-cloak class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800">
                <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[17px] text-[#0F766E] dark:text-teal-400">fact_check</span>
                        <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">Rekomendasi Alokasi Belanja AI Falah</span>
                    </div>
                    <button type="button"
                            @click="navigator.clipboard.writeText(aiRestockResult); alert('Daftar belanja AI Falah berhasil disalin.')"
                            class="text-xs font-semibold text-[#0F766E] dark:text-teal-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">content_copy</span>
                        <span>Salin Teks</span>
                    </button>
                </div>
                <div x-html="formatAiMarkdown(aiRestockResult)" class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed space-y-2 tabular-nums"></div>
            </div>
        </section>

        <!-- ===================================================================
             5. TABEL URUTAN PRIORITAS BELANJA PASAR BESOK PAGI (RINGAN & RAPI)
             =================================================================== -->
        <section class="bg-white dark:bg-slate-900 rounded-xl p-4 sm:p-5 border border-slate-200 dark:border-slate-800 flex flex-col gap-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-teal-50 dark:bg-teal-950/60 border border-teal-200/70 dark:border-teal-800 text-[#0F766E] dark:text-teal-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[19px]">format_list_numbered</span>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-slate-100">
                            Urutan Prioritas Belanja Pasar Besok Pagi
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Diurutkan berdasarkan skor SAW (V<sub>i</sub>), kondisi stok rak, aturan FIFO, dan kuantitas saran beli (Q<sub>beli</sub>)
                        </p>
                    </div>
                </div>

                <!-- Pencarian Cepat Lokal -->
                <div class="relative w-full md:w-72">
                    <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 text-[18px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari nama barang belanjaan..."
                           class="w-full h-9 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg pl-9 pr-8 text-xs text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E] transition-colors" />
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            @click="searchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>
            </div>

            <!-- Baris Tab Filter Status dengan Horizontal Scroll Halus -->
            <div x-data="{
                    canLeft: false,
                    canRight: false,
                    checkScroll() {
                        const el = this.$refs.spkTabTrack;
                        if (!el) return;
                        this.canLeft = el.scrollLeft > 4;
                        this.canRight = (el.scrollLeft + el.clientWidth) < (el.scrollWidth - 4);
                    },
                    scrollTabs(dir) {
                        const el = this.$refs.spkTabTrack;
                        if (!el) return;
                        el.scrollBy({ left: dir * 220, behavior: 'smooth' });
                    }
                }"
                x-init="$nextTick(() => checkScroll())"
                @resize.window="checkScroll()"
                class="relative">

                <div x-show="canLeft" style="display: none;" class="pointer-events-none absolute left-0 top-0 bottom-0 w-10 bg-gradient-to-r from-white dark:from-slate-900 to-transparent z-10 flex items-center">
                    <button type="button" @click="scrollTabs(-1)" aria-label="Geser filter ke kiri" class="pointer-events-auto w-7 h-7 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xs flex items-center justify-center text-slate-600 dark:text-slate-300 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                    </button>
                </div>

                <div x-ref="spkTabTrack"
                     @scroll.passive="checkScroll()"
                     class="flex items-center gap-1.5 overflow-x-auto no-scrollbar scroll-smooth py-0.5 pr-8 tabular-nums">
                    <button type="button"
                            @click="filterStatus = 'KRITIS'"
                            :class="filterStatus === 'KRITIS'
                                ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold'
                                : 'bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 font-medium hover:bg-slate-100 dark:hover:bg-slate-800'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span>Wajib Beli Besok ({{ $habisCount + $menipisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'HABIS'"
                            :class="filterStatus === 'HABIS'
                                ? 'bg-rose-600 text-white border-rose-600 font-semibold'
                                : 'bg-rose-50/70 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/60 font-medium hover:bg-rose-100/80 dark:hover:bg-rose-950/70'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span class="w-1.5 h-1.5 rounded-full" :class="filterStatus === 'HABIS' ? 'bg-white' : 'bg-rose-600'"></span>
                        <span>Stok Habis ({{ $habisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'MENIPIS'"
                            :class="filterStatus === 'MENIPIS'
                                ? 'bg-amber-600 text-white border-amber-600 font-semibold'
                                : 'bg-amber-50/70 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/60 font-medium hover:bg-amber-100/80 dark:hover:bg-amber-950/70'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span class="w-1.5 h-1.5 rounded-full" :class="filterStatus === 'MENIPIS' ? 'bg-white' : 'bg-amber-500'"></span>
                        <span>Stok Menipis ({{ $menipisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'SISA_KEMARIN'"
                            :class="filterStatus === 'SISA_KEMARIN'
                                ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold'
                                : 'bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 font-medium hover:bg-slate-100 dark:hover:bg-slate-800'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span>Sisa Kemarin &middot; FIFO ({{ $fifoList->count() }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'ALL'"
                            :class="filterStatus === 'ALL'
                                ? 'bg-[#0F766E] text-white border-[#0F766E] font-semibold'
                                : 'bg-slate-50 dark:bg-slate-950 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 font-medium hover:bg-slate-100 dark:hover:bg-slate-800'"
                            class="px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        Semua Barang ({{ $sawItems->count() }})
                    </button>
                </div>

                <div x-show="canRight" style="display: none;" class="pointer-events-none absolute right-0 top-0 bottom-0 w-10 bg-gradient-to-l from-white dark:from-slate-900 to-transparent z-10 flex items-center justify-end">
                    <button type="button" @click="scrollTabs(1)" aria-label="Geser filter ke kanan" class="pointer-events-auto w-7 h-7 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xs flex items-center justify-center text-slate-600 dark:text-slate-300 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </button>
                </div>
            </div>

            <!-- MOBILE CARD LIST -->
            <div class="block md:hidden space-y-2.5">
                @foreach($sawItems as $item)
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
                        $itemRank = (int) ($item->saw_rank ?? $item->rank ?? $item->peringkat ?? $loop->iteration);
                        $estCost = (float) ($item->estimated_cost ?? $item->estimated_restock_cost ?? 0);
                        $viScore = (float) ($item->saw_score_exact ?? $item->saw_score ?? 0);
                        $decisionCode = $item->decision_code ?? '';
                        $decisionLabel = $item->decision_label ?? 'Stok Cukup';
                    @endphp
                    <div x-show="matchesRow(@js($itemName), @js($itemKategori), @js($itemStatus), {{ $itemIsFifo ? 'true' : 'false' }})"
                         class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md {{ $itemRank <= 10 ? 'bg-[#0F766E] text-white' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }} font-semibold text-xs tabular-nums shrink-0">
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

                            <div class="text-right shrink-0">
                                <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 block">Skor V<sub>i</sub></span>
                                <span class="text-sm font-semibold text-[#0F766E] dark:text-teal-400 tabular-nums">{{ number_format($viScore, 3, ',', '.') }}</span>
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

                        <div class="pt-2 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400 block">Keputusan SAW</span>
                                @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                    <span class="text-xs font-semibold text-amber-700 dark:text-amber-300">Tahan Belanja — Habiskan FIFO</span>
                                @elseif($decisionCode === 'WAJIB_BELI_SEGERA')
                                    <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $decisionLabel }}</span>
                                @elseif($decisionCode === 'PRIORITAS_TINGGI')
                                    <span class="text-xs font-semibold text-amber-700 dark:text-amber-300">{{ $decisionLabel }}</span>
                                @else
                                    <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ $decisionLabel }}</span>
                                @endif
                            </div>

                            <div class="text-right shrink-0">
                                @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold tabular-nums">
                                        0 {{ $itemUnit }}
                                    </span>
                                @elseif($itemRestockQty > 0 && in_array($decisionCode, ['WAJIB_BELI_SEGERA', 'PRIORITAS_TINGGI'], true))
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-[#0F766E] text-white font-semibold text-xs tabular-nums">
                                        Beli +{{ rtrim(rtrim(number_format($itemRestockQty, 2, ',', '.'), '0'), ',') }} {{ $itemUnit }}
                                    </span>
                                    @if($isOwner)
                                        <span class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 tabular-nums mt-0.5">
                                            &plusmn; Rp {{ number_format($estCost, 0, ',', '.') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold tabular-nums">
                                        0 {{ $itemUnit }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- DESKTOP TABLE -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-950/80">
                            <th class="px-4 py-3 w-16 align-middle">Rank</th>
                            <th class="px-4 py-3 align-middle">Nama Barang</th>
                            <th class="px-4 py-3 align-middle">Status Stok &amp; FIFO</th>
                            <th class="px-4 py-3 text-right align-middle whitespace-nowrap">Skor SAW (V<sub>i</sub>)</th>
                            <th class="px-4 py-3 align-middle">Keputusan Threshold</th>
                            <th class="px-4 py-3 text-right align-middle whitespace-nowrap">Saran Beli (Q<sub>beli</sub>)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                        @foreach($sawItems as $item)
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
                                $itemRank = (int) ($item->saw_rank ?? $item->rank ?? $item->peringkat ?? $loop->iteration);
                                $estCost = (float) ($item->estimated_cost ?? $item->estimated_restock_cost ?? 0);
                                $viScore = (float) ($item->saw_score_exact ?? $item->saw_score ?? 0);
                                $decisionCode = $item->decision_code ?? '';
                                $decisionLabel = $item->decision_label ?? 'Stok Cukup';
                            @endphp
                            <tr x-show="matchesRow(@js($itemName), @js($itemKategori), @js($itemStatus), {{ $itemIsFifo ? 'true' : 'false' }})"
                                class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <!-- Peringkat -->
                                <td class="px-4 py-3 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md {{ $itemRank <= 10 ? 'bg-[#0F766E] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }} font-semibold text-xs tabular-nums">
                                        #{{ $itemRank }}
                                    </span>
                                </td>

                                <!-- Nama Barang -->
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $itemImgUrl }}"
                                             alt="{{ $itemName }}"
                                             loading="lazy"
                                             onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                             class="w-10 h-10 shrink-0 rounded-lg overflow-hidden object-cover object-center border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 block" />
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-sm text-slate-900 dark:text-slate-100 leading-snug break-words">{{ $itemName }}</span>
                                                @if($isOwner && !empty($item->price_unset))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 whitespace-nowrap">
                                                        Harga belum diatur
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $itemKategori }}</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status Stok & Badge FIFO -->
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

                                <!-- Skor SAW (V_i 3 desimal) -->
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap">
                                    <span class="font-semibold text-sm text-[#0F766E] dark:text-teal-400 tabular-nums">
                                        {{ number_format($viScore, 3, ',', '.') }}
                                    </span>
                                </td>

                                <!-- Keputusan Threshold -->
                                <td class="px-4 py-3 align-middle">
                                    @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[11px] font-medium">
                                            Tahan Belanja — Habiskan FIFO
                                        </span>
                                    @elseif($decisionCode === 'WAJIB_BELI_SEGERA')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold">
                                            {{ $decisionLabel }}
                                        </span>
                                    @elseif($decisionCode === 'PRIORITAS_TINGGI')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 text-[11px] font-semibold">
                                            {{ $decisionLabel }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-medium">
                                            {{ $decisionLabel }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Saran Beli (Q_beli Order-Up-To) -->
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap">
                                    @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-medium text-xs tabular-nums">
                                            0 {{ $itemUnit }}
                                        </span>
                                    @elseif($itemRestockQty > 0 && in_array($decisionCode, ['WAJIB_BELI_SEGERA', 'PRIORITAS_TINGGI'], true))
                                        <div class="inline-flex flex-col items-end gap-0.5">
                                            <span class="px-2.5 py-1 rounded-md bg-[#0F766E] text-white font-semibold text-xs tabular-nums">
                                                Beli +{{ rtrim(rtrim(number_format($itemRestockQty, 2, ',', '.'), '0'), ',') }} {{ $itemUnit }}
                                            </span>
                                            @if($isOwner)
                                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums">
                                                    &plusmn; Rp {{ number_format($estCost, 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-medium text-xs tabular-nums">
                                            0 {{ $itemUnit }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===================================================================
             6. KARTU PENGIRIMAN LAPORAN KE WHATSAPP OWNER
             =================================================================== -->
        @include('partials.wa-report-card', ['waCard' => $waCard, 'variant' => 'prioritas'])

    </div>

    <script>
        window.spkManager = function() {
            return {
                filterStatus: 'KRITIS',
                searchQuery: '',
                aiBudgetModal: 750000,
                isGeneratingRestock: false,
                aiRestockResult: '',
                formatAiMarkdown(text) {
                    if (!text) return '';
                    let escaped = text
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                    escaped = escaped.replace(/^### (.*$)/gim, '<h4 class="text-sm font-semibold text-[#0F766E] dark:text-teal-300 mt-2 mb-1">$1</h4>');
                    escaped = escaped.replace(/^## (.*$)/gim, '<h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 mt-2 mb-1">$1</h3>');
                    escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold text-slate-900 dark:text-slate-100">$1</strong>');
                    escaped = escaped.replace(/\*(.*?)\*/g, '<span class="text-slate-600 dark:text-slate-400">$1</span>');
                    escaped = escaped.replace(/^\s*-\s+(.*$)/gim, '<li class="ml-4 list-disc text-xs leading-relaxed text-slate-700 dark:text-slate-300">$1</li>');
                    escaped = escaped.replace(/\n/g, '<br>');
                    return escaped;
                },
                async generateAiRestock() {
                    if (this.isGeneratingRestock) return;
                    this.isGeneratingRestock = true;
                    try {
                        const res = await fetch('{{ route('spk.ai_recommendation') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                            },
                            body: JSON.stringify({ budget_modal: this.aiBudgetModal, days: {{ $days ?? 30 }} })
                        });
                        const data = await res.json();
                        if (data && data.recommendation) {
                            this.aiRestockResult = data.recommendation;
                        }
                    } catch (e) {
                        this.aiRestockResult = 'Terjadi kendala saat meracik rekomendasi belanja AI.';
                    } finally {
                        this.isGeneratingRestock = false;
                    }
                },
                matchesRow(name, kategori, status, isFifo) {
                    const q = (this.searchQuery || '').trim().toLowerCase();
                    if (q.length > 0) {
                        if (!String(name).toLowerCase().includes(q) && !String(kategori).toLowerCase().includes(q)) {
                            return false;
                        }
                    }
                    if (this.filterStatus === 'ALL') return true;
                    if (this.filterStatus === 'KRITIS') return status === 'habis' || status === 'menipis';
                    if (this.filterStatus === 'HABIS') return status === 'habis';
                    if (this.filterStatus === 'MENIPIS') return status === 'menipis';
                    if (this.filterStatus === 'SISA_KEMARIN') return !!isFifo;
                    return true;
                }
            };
        };

        document.addEventListener('alpine:init', () => {
            if (typeof Alpine !== 'undefined' && typeof window.spkManager === 'function') {
                Alpine.data('spkManager', window.spkManager);
            }
        });
    </script>
</x-app-layout>
