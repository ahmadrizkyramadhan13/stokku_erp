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

    @php
        $spkFilterMeta = $sawItems->map(fn ($i) => [
            'n' => strtolower((string) ($i->name ?? '')),
            'k' => strtolower((string) ($i->kategori ?? '')),
            's' => strtolower((string) ($i->stock_status ?? 'aman')),
            'f' => (bool) ($i->is_fifo ?? false),
        ])->values();
    @endphp
    <div x-data="spkManager(@js($spkFilterMeta))" class="flex flex-col gap-5 pb-4">

        <!-- ===================================================================
             1. HERO BANNER HIJAU STOKKU + 3 KOTAK METRIK (OWNER & KARYAWAN)
             =================================================================== -->
        <section class="relative overflow-hidden rounded-3xl p-5 sm:p-6 bg-gradient-to-br from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] text-white border border-[#0f8a6c]/25 dark:border-[#23272a] shadow-[0_2px_8px_rgba(15,23,42,0.05)] dark:shadow-none">
            <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                        <span class="material-symbols-outlined text-[24px]">checklist</span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-full bg-white/16 border border-white/25 text-white text-[10px] font-semibold uppercase tracking-wider">
                                Panduan Belanja Subuh
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/95 text-[#0b7a5c] dark:bg-[#141719] dark:text-amber-300 border border-white dark:border-[#23272a] text-[10px] font-semibold tabular-nums">
                                {{ $habisCount + $menipisCount }} Barang Perlu Dibeli
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                            Prioritas Belanja Pasar &amp; Ringkasan Usaha
                        </h1>
                        <p class="text-xs text-white/90 mt-0.5 leading-relaxed max-w-2xl">
                            Urutan belanja pasar esok pagi berdasarkan kondisi stok di rak, kecepatan laku harian, dan daya tahan kesegaran barang
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('inventory.materials') }}"
                       class="h-9 px-3.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                        <span>Update Stok Rak</span>
                    </a>
                    @if($isOwner)
                        <a href="{{ route('spk.export', ['days' => $days ?? 30]) }}"
                           class="h-9 px-3.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">download</span>
                            <span>Unduh PDF SPK</span>
                        </a>
                        <a href="{{ route('reports.index') }}"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-[#eaf7f3] dark:bg-[#141719] dark:hover:bg-[#1c2023] text-[#0b7a5c] dark:text-[#f1f5f4] border border-white dark:border-[#23272a] text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[16px] text-[#0b7a5c] dark:text-[#22c593]">bar_chart</span>
                            <span>Laporan Keuangan</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- 3 KOTAK METRIK DI DALAM HERO BANNER (OWNER FINANSIAL | STAF OPERASIONAL) -->
            @if($isOwner)
                <div aria-label="Ringkasan KPI Prioritas Belanja Owner" class="relative z-10 grid grid-cols-1 sm:grid-cols-3 gap-3.5 mt-5">
                    <div class="p-4 rounded-2xl bg-white/16 dark:bg-[#141719] border border-white/25 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white/95 dark:text-[#8e9996]">Pemasukan Kotor</span>
                            <span class="w-8 h-8 rounded-lg bg-white/18 dark:bg-[#1c2023] border border-white/25 dark:border-[#23272a] text-white dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">payments</span>
                            </span>
                        </div>
                        <p class="text-xl sm:text-2xl font-bold text-white dark:text-[#f1f5f4] tabular-nums tracking-tight leading-none">
                            Rp {{ number_format($grossIncome, 0, ',', '.') }}
                        </p>
                        <span class="text-[11px] text-white/85 dark:text-[#8e9996]">Omzet penjualan warung hari ini</span>
                    </div>

                    <!-- Kartu Modal Belanja dengan Subjudul yang Konsisten dengan Angka yang Ditampilkan -->
                    <div class="p-4 rounded-2xl bg-white/16 dark:bg-[#141719] border border-white/25 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white/95 dark:text-[#8e9996]">Modal Belanja</span>
                            <span class="w-8 h-8 rounded-lg bg-white/18 dark:bg-[#1c2023] border border-white/25 dark:border-[#23272a] text-white dark:text-amber-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">shopping_bag</span>
                            </span>
                        </div>
                        <p class="text-xl sm:text-2xl font-bold text-white dark:text-[#f1f5f4] tabular-nums tracking-tight leading-none">
                            Rp {{ number_format($shoppingModal, 0, ',', '.') }}
                        </p>
                        <span class="text-[11px] text-white/85 dark:text-[#8e9996] tabular-nums">
                            @if($hasSawBasketModal)
                                @if($urgentSawCount > 0)
                                    Estimasi kulakan {{ $urgentSawCount }} barang prioritas beli besok
                                @else
                                    Stok rak aman, belum ada barang wajib kulakan
                                @endif
                            @else
                                Total belanja kulakan pasar tercatat hari ini
                            @endif
                        </span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/20 dark:bg-[#141719] border border-white/35 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white dark:text-[#8e9996]">Keuntungan Bersih</span>
                            <span class="w-8 h-8 rounded-lg bg-white/20 dark:bg-[#22c593]/15 border border-white/30 dark:border-[#23272a] text-white dark:text-emerald-300 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">trending_up</span>
                            </span>
                        </div>
                        <p class="text-xl sm:text-2xl font-bold text-white dark:text-emerald-400 tabular-nums tracking-tight leading-none">
                            Rp {{ number_format($netProfit, 0, ',', '.') }}
                        </p>
                        <span class="text-[11px] text-white/90 dark:text-[#8e9996]">Laba bersih operasional warung hari ini</span>
                    </div>
                </div>
            @else
                <div aria-label="Ringkasan KPI Operasional Karyawan" class="relative z-10 grid grid-cols-1 sm:grid-cols-3 gap-3.5 mt-5">
                    <div class="p-4 rounded-2xl bg-white/16 dark:bg-[#141719] border border-white/25 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white/95 dark:text-[#8e9996]">Stok Habis Total</span>
                            <span class="w-8 h-8 rounded-lg bg-white/18 dark:bg-[#1c2023] border border-white/25 dark:border-[#23272a] text-white dark:text-rose-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">cancel</span>
                            </span>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl sm:text-2xl font-bold text-white dark:text-rose-400 tabular-nums leading-none">{{ $habisCount }}</span>
                            <span class="text-xs font-medium text-white/85 dark:text-[#8e9996]">Barang</span>
                        </div>
                        <span class="text-[11px] text-white/85 dark:text-[#8e9996]">Wajib dibeli besok subuh</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/16 dark:bg-[#141719] border border-white/25 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white/95 dark:text-[#8e9996]">Stok Menipis</span>
                            <span class="w-8 h-8 rounded-lg bg-white/18 dark:bg-[#1c2023] border border-white/25 dark:border-[#23272a] text-white dark:text-amber-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">warning</span>
                            </span>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl sm:text-2xl font-bold text-white dark:text-amber-400 tabular-nums leading-none">{{ $menipisCount }}</span>
                            <span class="text-xs font-medium text-white/85 dark:text-[#8e9996]">Barang</span>
                        </div>
                        <span class="text-[11px] text-white/85 dark:text-[#8e9996]">Di bawah batas aman rak</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/20 dark:bg-[#141719] border border-white/35 dark:border-[#23272a] flex flex-col justify-between gap-2 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-white dark:text-[#8e9996]">Sisa Kemarin (Jual Duluan)</span>
                            <span class="w-8 h-8 rounded-lg bg-white/20 dark:bg-[#22c593]/15 border border-white/30 dark:border-[#23272a] text-white dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[17px]">priority_high</span>
                            </span>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl sm:text-2xl font-bold text-white dark:text-[#22c593] tabular-nums leading-none">{{ $fifoList->count() }}</span>
                            <span class="text-xs font-medium text-white/90 dark:text-[#8e9996]">Komoditas</span>
                        </div>
                        <span class="text-[11px] text-white/90 dark:text-[#8e9996]">Pajang di bagian paling depan rak</span>
                    </div>
                </div>
            @endif
        </section>

        <!-- ===================================================================
             2. PERBANDINGAN ARUS KAS / KESIAPAN RAK & PENGINGAT SISA KEMARIN
             =================================================================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <section class="lg:col-span-7 bg-white dark:bg-[#141719] rounded-2xl p-5 border border-[#d7e0df] dark:border-[#23272a] shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col justify-between gap-4">
                @if($isOwner)
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[19px]">bar_chart</span>
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                                    Perbandingan Pendapatan vs Kebutuhan Modal
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-[#8e9996]">
                                    Ringkasan arus uang masuk dan estimasi modal belanja pasar
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-slate-600 dark:text-[#8e9996] text-[11px] font-semibold tabular-nums shrink-0">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-[#f1f5f4] flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-[#0f8a6c] dark:bg-[#22c593]"></span>
                                    <span>Pendapatan Masuk (Omzet Hari Ini)</span>
                                </span>
                                <strong class="font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums">
                                    Rp {{ number_format($grossIncome, 0, ',', '.') }}
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df]/60 dark:border-[#23272a] overflow-hidden">
                                <div class="h-full rounded-md bg-[#0f8a6c] dark:bg-[#22c593]"
                                     style="width: {{ $incomeBarPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-[#f1f5f4] flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-amber-500"></span>
                                    <span>Pengeluaran &amp; Estimasi Modal Belanja</span>
                                </span>
                                <strong class="font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums">
                                    Rp {{ number_format($effectiveOutflow, 0, ',', '.') }}
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df]/60 dark:border-[#23272a] overflow-hidden">
                                <div class="h-full rounded-md bg-amber-500"
                                     style="width: {{ $outflowBarPct }}%"></div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[19px]">inventory</span>
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                                    Status Kesiapan Operasional Rak
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-[#8e9996]">
                                    Proporsi ketersediaan barang dagangan di rak warung
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-slate-600 dark:text-[#8e9996] text-[11px] font-semibold tabular-nums shrink-0">
                            {{ now()->translatedFormat('d M Y') }}
                        </span>
                    </div>

                    @php
                        $totalKomoditas = max(1, $sawItems->count());
                        $amanPct = min(100, round(($amanCount / $totalKomoditas) * 100));
                        $kritisPct = min(100, round((($habisCount + $menipisCount) / $totalKomoditas) * 100));
                    @endphp

                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-[#f1f5f4] flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span>
                                    <span>Kesiapan Stok Aman</span>
                                </span>
                                <strong class="font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">
                                    {{ $amanCount }} dari {{ $totalKomoditas }} Barang ({{ $amanPct }}%)
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df]/60 dark:border-[#23272a] overflow-hidden">
                                <div class="h-full rounded-md bg-emerald-600"
                                     style="width: {{ $amanPct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-[#f1f5f4] flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-rose-600"></span>
                                    <span>Stok Kritis (Habis &amp; Menipis)</span>
                                </span>
                                <strong class="font-semibold text-rose-600 dark:text-rose-400 tabular-nums">
                                    {{ $habisCount + $menipisCount }} Barang ({{ $kritisPct }}%)
                                </strong>
                            </div>
                            <div class="w-full h-3 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df]/60 dark:border-[#23272a] overflow-hidden">
                                <div class="h-full rounded-md bg-rose-600"
                                     style="width: {{ $kritisPct }}%"></div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-[#d7e0df] dark:border-[#23272a] flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                    <span class="text-slate-600 dark:text-[#8e9996]">
                        Status stok:
                        <strong class="font-semibold text-rose-600 dark:text-rose-400">{{ $habisCount }} Habis</strong>
                        &bull;
                        <strong class="font-semibold text-amber-600 dark:text-amber-400">{{ $menipisCount }} Menipis</strong>
                        &bull;
                        <strong class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $amanCount }} Aman</strong>
                    </span>
                    <span class="font-medium text-slate-700 dark:text-[#f1f5f4]">
                        Total {{ $sawItems->count() }} komoditas
                    </span>
                </div>
            </section>

            <!-- Kartu Kanan: Pengingat Sisa Kemarin - Jual Duluan -->
            <section class="lg:col-span-5 bg-white dark:bg-[#141719] rounded-2xl p-5 border border-[#d7e0df] dark:border-[#23272a] shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30 text-xs font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Sisa Kemarin (Jual Duluan)</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] tabular-nums">
                            {{ $fifoList->count() }} Barang
                        </span>
                    </div>

                    <p class="text-xs text-slate-600 dark:text-[#8e9996] leading-relaxed">
                        Komoditas segar berikut masih memiliki stok sisa kemarin. Pajang di bagian paling depan rak agar terjual lebih dulu sebelum membuka belanjaan baru:
                    </p>

                    <div class="flex flex-wrap gap-1.5 tabular-nums">
                        @forelse($fifoList as $fItem)
                            <span class="px-2.5 py-1 rounded-lg bg-amber-50/80 dark:bg-[#1c2023] border border-amber-200 dark:border-[#23272a] text-amber-900 dark:text-[#f1f5f4] text-xs font-medium">
                                {{ $fItem->name ?? $fItem->nama_barang ?? '-' }} ({{ number_format((float) ($fItem->current_stock ?? 0), 0, ',', '.') }} {{ $fItem->unit ?? 'Kg' }})
                            </span>
                        @empty
                            <span class="text-xs text-emerald-700 dark:text-emerald-400 font-medium">
                                Semua komoditas segar di rak merupakan stok baru.
                            </span>
                        @endforelse
                    </div>
                </div>

                <div class="pt-3 border-t border-[#d7e0df] dark:border-[#23272a] flex items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">Cegah sayur &amp; bumbu layu di gudang</span>
                    <button type="button"
                            @click="filterStatus = 'SISA_KEMARIN'"
                            class="h-8 px-3 rounded-lg bg-slate-50 dark:bg-[#1c2023] hover:bg-[#eaf7f3] dark:hover:bg-[#23272a] text-[#0b7a5c] dark:text-[#22c593] border border-[#CBD5E1] dark:border-[#23272a] text-xs font-semibold cursor-pointer transition-colors">
                        Filter Sisa Kemarin
                    </button>
                </div>
            </section>
        </div>

        <!-- ===================================================================
             3. ASISTEN ALOKASI MODAL BELANJA PASAR (KHUSUS OWNER)
             =================================================================== -->
        @if($isOwner)
        <section class="bg-white dark:bg-[#141719] rounded-2xl p-5 border border-[#d7e0df] dark:border-[#23272a] shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] flex items-center justify-center shrink-0 p-1 overflow-hidden">
                        <img src="{{ asset('images/falah-mascot.png') }}" alt="AI Falah" class="w-full h-full object-contain select-none" />
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#0f8a6c] dark:bg-[#22c593]"></span>
                            <span>AI Falah &bull; Simulasi Anggaran Kulakan</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                            Asisten Alokasi Modal Belanja Pasar
                        </h2>
                    </div>
                </div>

                <span class="text-xs text-slate-500 dark:text-[#8e9996]">
                    Memadukan prioritas stok &amp; perlindungan barang cepat layu
                </span>
            </div>

            <!-- Baris Input Modal Rp Sejajar Langsung dengan Tombol Racik Daftar Belanja (Tanpa Ruang Kosong) -->
            <div class="flex flex-col gap-2.5">
                <label for="ai_budget_modal_input" class="block text-xs font-semibold text-slate-700 dark:text-[#f1f5f4]">
                    Simulasi Modal Belanja Hari Ini
                </label>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative flex-1 flex items-center">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 px-2 py-0.5 rounded-md bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold text-slate-600 dark:text-[#8e9996] select-none">
                            Rp
                        </span>
                        <input id="ai_budget_modal_input"
                               type="number"
                               x-model.number="aiBudgetModal"
                               step="50000"
                               min="50000"
                               placeholder="750000"
                               class="w-full h-11 bg-slate-50 dark:bg-[#1c2023] border border-[#CBD5E1] dark:border-[#23272a] rounded-xl pl-12 pr-4 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                    </div>

                    <button type="button"
                            @click="generateAiRestock()"
                            :disabled="isGeneratingRestock"
                            class="h-11 px-5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:opacity-50 shrink-0 whitespace-nowrap">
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
                                <span class="material-symbols-outlined text-[18px]">shopping_cart_checkout</span>
                                <span>Racik Daftar Belanja AI Falah</span>
                            </span>
                        </template>
                    </button>
                </div>

                <!-- Baris Pilihan Cepat Nominal di Bawah Input -->
                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                    <span class="text-[11px] text-slate-500 dark:text-[#8e9996] mr-1">Nominal cepat:</span>
                    <button type="button" @click="aiBudgetModal = 500000"
                            :class="aiBudgetModal === 500000 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 500.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 750000"
                            :class="aiBudgetModal === 750000 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 750.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 1000000"
                            :class="aiBudgetModal === 1000000 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 1.000.000
                    </button>
                    <button type="button" @click="aiBudgetModal = 1500000"
                            :class="aiBudgetModal === 1500000 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                            class="px-2.5 py-1 rounded-md text-[11px] border transition-colors cursor-pointer tabular-nums">
                        Rp 1.500.000
                    </button>
                </div>
            </div>

            <!-- Card Hasil Rekomendasi Alokasi Belanja AI Falah -->
            <div x-show="aiRestockResult" x-cloak class="p-4 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[17px] text-[#0b7a5c] dark:text-[#22c593]">fact_check</span>
                        <span class="text-xs font-semibold text-slate-900 dark:text-[#f1f5f4]">Rekomendasi Alokasi Belanja AI Falah</span>
                    </div>
                    <button type="button"
                            @click="navigator.clipboard.writeText(aiRestockResult); alert('Daftar belanja AI Falah berhasil disalin.')"
                            class="text-xs font-semibold text-[#0b7a5c] dark:text-[#22c593] hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">content_copy</span>
                        <span>Salin Teks</span>
                    </button>
                </div>
                <div x-html="formatAiMarkdown(aiRestockResult)" class="text-xs text-slate-700 dark:text-[#f1f5f4] leading-relaxed space-y-2 tabular-nums"></div>
            </div>
        </section>
        @endif

        <!-- ===================================================================
             4. TABEL URUTAN PRIORITAS BELANJA PASAR BESOK PAGI (RINGAN & RAPI)
             =================================================================== -->
        <section class="bg-white dark:bg-[#141719] rounded-2xl p-5 border border-[#d7e0df] dark:border-[#23272a] shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col gap-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[19px]">format_list_numbered</span>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                            Urutan Prioritas Belanja Pasar Besok Pagi
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-[#8e9996]">
                            Diurutkan otomatis berdasarkan kondisi stok rak, kecepatan laku harian, dan kesegaran barang.
                        </p>
                    </div>
                </div>

                <!-- Pencarian Cepat Lokal -->
                <div class="relative w-full md:w-72">
                    <span class="material-symbols-outlined text-slate-400 dark:text-[#8e9996] absolute left-3 top-1/2 -translate-y-1/2 text-[18px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari nama barang belanjaan..."
                           class="w-full h-9 bg-slate-50 dark:bg-[#1c2023] border border-[#CBD5E1] dark:border-[#23272a] rounded-xl pl-9 pr-8 text-xs text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            @click="searchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8e9996] hover:text-slate-600 dark:hover:text-[#f1f5f4] cursor-pointer">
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

                <div x-show="canLeft" style="display: none;" class="pointer-events-none absolute left-0 top-0 bottom-0 w-10 bg-gradient-to-r from-white dark:from-[#141719] to-transparent z-10 flex items-center">
                    <button type="button" @click="scrollTabs(-1)" aria-label="Geser filter ke kiri" class="pointer-events-auto w-7 h-7 rounded-full bg-white dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] shadow-xs flex items-center justify-center text-slate-600 dark:text-[#f1f5f4] cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                    </button>
                </div>

                <div x-ref="spkTabTrack"
                     @scroll.passive="checkScroll()"
                     class="flex items-center gap-1.5 overflow-x-auto md:overflow-visible md:flex-wrap no-scrollbar scroll-smooth py-0.5 pr-4 md:pr-0 tabular-nums">
                    <button type="button"
                            @click="filterStatus = 'KRITIS'"
                            :class="filterStatus === 'KRITIS'
                                ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold'
                                : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span>Wajib Beli Besok ({{ $habisCount + $menipisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'HABIS'"
                            :class="filterStatus === 'HABIS'
                                ? 'bg-rose-600 text-white border-rose-600 font-semibold'
                                : 'bg-rose-50/70 dark:bg-[#1c2023] text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-500/35 font-medium hover:bg-rose-100/80 dark:hover:bg-[#23272a]'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span class="w-1.5 h-1.5 rounded-full" :class="filterStatus === 'HABIS' ? 'bg-white' : 'bg-rose-600'"></span>
                        <span>Stok Habis ({{ $habisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'MENIPIS'"
                            :class="filterStatus === 'MENIPIS'
                                ? 'bg-amber-600 text-white border-amber-600 font-semibold'
                                : 'bg-amber-50/70 dark:bg-[#1c2023] text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-500/35 font-medium hover:bg-amber-100/80 dark:hover:bg-[#23272a]'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span class="w-1.5 h-1.5 rounded-full" :class="filterStatus === 'MENIPIS' ? 'bg-white' : 'bg-amber-500'"></span>
                        <span>Stok Menipis ({{ $menipisCount }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'SISA_KEMARIN'"
                            :class="filterStatus === 'SISA_KEMARIN'
                                ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold'
                                : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        <span>Sisa Kemarin &middot; Jual Duluan ({{ $fifoList->count() }})</span>
                    </button>
                    <button type="button"
                            @click="filterStatus = 'ALL'"
                            :class="filterStatus === 'ALL'
                                ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold'
                                : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                            class="px-3.5 py-1.5 rounded-lg border text-xs whitespace-nowrap transition-colors cursor-pointer">
                        Semua Barang ({{ $sawItems->count() }})
                    </button>
                </div>

                <div x-show="canRight" style="display: none;" class="pointer-events-none md:hidden absolute right-0 top-0 bottom-0 w-10 bg-gradient-to-l from-white dark:from-[#141719] to-transparent z-10 flex items-center justify-end">
                    <button type="button" @click="scrollTabs(1)" aria-label="Geser filter ke kanan" class="pointer-events-auto w-7 h-7 rounded-full bg-white dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] shadow-xs flex items-center justify-center text-slate-600 dark:text-[#f1f5f4] cursor-pointer">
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
                         class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex flex-col gap-2.5">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md {{ $itemRank <= 10 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] border border-[#d7e0df] dark:border-[#23272a]' }} font-semibold text-xs tabular-nums shrink-0">
                                    #{{ $itemRank }}
                                </span>
                                <img src="{{ $itemImgUrl }}"
                                     alt="{{ $itemName }}"
                                     loading="lazy"
                                     onerror="this.onerror=null;this.src='{{ asset('images/commodities/default-commodity.svg') }}';"
                                     class="w-11 h-11 shrink-0 rounded-lg object-cover border border-[#d7e0df] dark:border-[#23272a] bg-white dark:bg-[#141719]" />
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] leading-snug break-words">{{ $itemName }}</h3>
                                    <span class="text-[11px] text-slate-500 dark:text-[#8e9996] block truncate">{{ $itemKategori }}</span>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="text-[10px] font-medium text-slate-500 dark:text-[#8e9996] block">Tingkat Prioritas</span>
                                <span class="text-sm font-semibold text-[#0b7a5c] dark:text-[#22c593] tabular-nums">{{ round($viScore * 100) }} / 100</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                            @if($isHabis)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/35 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                    <span>Habis (0 {{ $itemUnit }})</span>
                                </span>
                            @elseif($isMenipis)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/35 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Menipis ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-[#23272a] text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Aman ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                </span>
                            @endif

                            @if($itemIsFifo)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-500/15 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-500/30 text-[10px] font-semibold">
                                    Sisa Kemarin (Jual Duluan)
                                </span>
                            @endif
                        </div>

                        <div class="pt-2 border-t border-[#d7e0df] dark:border-[#23272a] flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] font-medium text-slate-500 dark:text-[#8e9996] block">Status Belanja</span>
                                @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                    <span class="text-xs font-semibold text-amber-700 dark:text-amber-300">Tahan Belanja — Habiskan Sisa Kemarin</span>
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
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white dark:bg-[#141719] text-slate-600 dark:text-[#8e9996] border border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold tabular-nums">
                                        0 {{ $itemUnit }}
                                    </span>
                                @elseif($itemRestockQty > 0 && in_array($decisionCode, ['WAJIB_BELI_SEGERA', 'PRIORITAS_TINGGI'], true))
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white font-semibold text-xs tabular-nums">
                                        Beli +{{ rtrim(rtrim(number_format($itemRestockQty, 2, ',', '.'), '0'), ',') }} {{ $itemUnit }}
                                    </span>
                                    @if($isOwner)
                                        <span class="block text-[11px] font-medium text-slate-600 dark:text-[#8e9996] tabular-nums mt-0.5">
                                            &plusmn; Rp {{ number_format($estCost, 0, ',', '.') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-white dark:bg-[#141719] text-slate-600 dark:text-[#8e9996] border border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold tabular-nums">
                                        0 {{ $itemUnit }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- DESKTOP TABLE -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-[#d7e0df] dark:border-[#23272a]">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold text-slate-600 dark:text-[#8e9996] bg-slate-50 dark:bg-[#1c2023]">
                            <th class="px-4 py-3 w-16 align-middle">Rank</th>
                            <th class="px-4 py-3 align-middle">Nama Barang</th>
                            <th class="px-4 py-3 align-middle">Kondisi Stok</th>
                            <th class="px-4 py-3 text-right align-middle whitespace-nowrap">Tingkat Prioritas</th>
                            <th class="px-4 py-3 align-middle">Status Belanja</th>
                            <th class="px-4 py-3 text-right align-middle whitespace-nowrap">Saran Beli</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#d7e0df] dark:divide-[#23272a] text-xs">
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
                                class="hover:bg-slate-50/80 dark:hover:bg-[#1c2023]/65 transition-colors">
                                <!-- Peringkat -->
                                <td class="px-4 py-3 align-middle whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md {{ $itemRank <= 10 ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white' : 'bg-slate-100 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] border border-[#d7e0df] dark:border-[#23272a]' }} font-semibold text-xs tabular-nums">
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
                                             class="w-10 h-10 shrink-0 rounded-lg overflow-hidden object-cover object-center border border-[#d7e0df] dark:border-[#23272a] bg-slate-100 dark:bg-[#1c2023] block" />
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-sm text-slate-900 dark:text-[#f1f5f4] leading-snug break-words">{{ $itemName }}</span>
                                                @if($isOwner && !empty($item->price_unset))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/35 whitespace-nowrap">
                                                        Harga belum diatur
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">{{ $itemKategori }}</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status Stok & Badge FIFO -->
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-wrap items-center gap-1.5 tabular-nums">
                                        @if($isHabis)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/35 text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 shrink-0"></span>
                                                <span>Habis (0 {{ $itemUnit }})</span>
                                            </span>
                                        @elseif($isMenipis)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/35 text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                                <span>Menipis ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-[#23272a] text-[11px] font-semibold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                <span>Aman ({{ number_format($itemCurrentStock, $itemCurrentStock == (int) $itemCurrentStock ? 0 : 1, ',', '.') }} {{ $itemUnit }})</span>
                                            </span>
                                        @endif

                                        @if($itemIsFifo)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-500/15 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-500/30 text-[10px] font-semibold whitespace-nowrap">
                                                Sisa Kemarin (Jual Duluan)
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Tingkat Prioritas -->
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap">
                                    <span class="font-semibold text-sm text-[#0b7a5c] dark:text-[#22c593] tabular-nums">
                                        {{ round($viScore * 100) }} / 100
                                    </span>
                                </td>

                                <!-- Status Belanja -->
                                <td class="px-4 py-3 align-middle">
                                    @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/35 text-[11px] font-medium">
                                            Tahan Belanja — Habiskan Sisa Kemarin
                                        </span>
                                    @elseif($decisionCode === 'WAJIB_BELI_SEGERA')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/35 text-[11px] font-semibold">
                                            {{ $decisionLabel }}
                                        </span>
                                    @elseif($decisionCode === 'PRIORITAS_TINGGI')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/35 text-[11px] font-semibold">
                                            {{ $decisionLabel }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-[#23272a] text-[11px] font-medium">
                                            {{ $decisionLabel }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Saran Beli (Q_beli Order-Up-To) -->
                                <td class="px-4 py-3 text-right align-middle whitespace-nowrap">
                                    @if($decisionCode === 'TAHAN_BELANJA_FIFO')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-slate-600 dark:text-[#8e9996] font-medium text-xs tabular-nums">
                                            0 {{ $itemUnit }}
                                        </span>
                                    @elseif($itemRestockQty > 0 && in_array($decisionCode, ['WAJIB_BELI_SEGERA', 'PRIORITAS_TINGGI'], true))
                                        <div class="inline-flex flex-col items-end gap-0.5">
                                            <span class="px-2.5 py-1 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white font-semibold text-xs tabular-nums">
                                                Beli +{{ rtrim(rtrim(number_format($itemRestockQty, 2, ',', '.'), '0'), ',') }} {{ $itemUnit }}
                                            </span>
                                            @if($isOwner)
                                                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] tabular-nums">
                                                    &plusmn; Rp {{ number_format($estCost, 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-slate-600 dark:text-[#8e9996] font-medium text-xs tabular-nums">
                                            0 {{ $itemUnit }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr x-show="visibleRowCount === 0" style="display: none;">
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-[#8e9996]">
                                <span class="material-symbols-outlined text-[26px] text-slate-300 dark:text-slate-600 block mb-1">inventory_2</span>
                                Tidak ada komoditas yang cocok dengan filter atau pencarian saat ini.
                            </td>
                        </tr>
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
        window.spkManager = function(itemsMeta = []) {
            return {
                itemsMeta: Array.isArray(itemsMeta) ? itemsMeta : [],
                filterStatus: 'KRITIS',
                searchQuery: '',
                aiBudgetModal: 750000,
                isGeneratingRestock: false,
                aiRestockResult: '',
                get visibleRowCount() {
                    return this.itemsMeta.filter(it => this.matchesRow(it.n, it.k, it.s, it.f)).length;
                },
                formatAiMarkdown(text) {
                    if (!text) return '';
                    let escaped = text
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                    escaped = escaped.replace(/^### (.*$)/gim, '<h4 class="text-sm font-semibold text-[#0b7a5c] dark:text-[#22c593] mt-2 mb-1">$1</h4>');
                    escaped = escaped.replace(/^## (.*$)/gim, '<h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4] mt-2 mb-1">$1</h3>');
                    escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold text-slate-900 dark:text-[#f1f5f4]">$1</strong>');
                    escaped = escaped.replace(/\*(.*?)\*/g, '<span class="text-slate-600 dark:text-[#8e9996]">$1</span>');
                    escaped = escaped.replace(/^\s*-\s+(.*$)/gim, '<li class="ml-4 list-disc text-xs leading-relaxed text-slate-700 dark:text-[#f1f5f4]">$1</li>');
                    escaped = escaped.replace(/\n/g, '<br>');
                    return escaped;
                },
                async generateAiRestock() {
                    if (this.isGeneratingRestock) return;
                    this.isGeneratingRestock = true;
                    try {
                        const res = await fetch(@js(route('spk.ai_recommendation')), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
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
