<x-app-layout>
    @php
        $user = Auth::user();
        $isOwner = $user ? $user->isOwner() : false;
        $ingredients = collect($ingredients ?? []);
        $fifoItems = collect($fifoItems ?? []);
        $totalCount = (int) ($totalCount ?? $ingredients->count());
        $waCard = $waCard ?? [];

        // Susun JSON state awal untuk pembaruan stok cepat tanpa reload
        $defaultFallbackImg = asset('images/commodities/default-commodity.svg');
        $initialItemsState = [];
        foreach ($ingredients as $ing) {
            $status = strtolower((string) ($ing->stock_status ?? $ing->status ?? 'aman'));
            $label = strtoupper($status);
            $ingStock = (float) ($ing->current_stock ?? 0);
            $ingMin = (float) ($ing->minimum_stock ?? $ing->min_stock ?? 0);
            $ingUnit = $ing->unit ?? 'Kg';
            $qtyFormatted = $status === 'habis' ? '0' : number_format($ingStock, $ingStock == (int) $ingStock ? 0 : 1, ',', '.');
            $initialItemsState[$ing->id] = [
                'id'           => $ing->id,
                'name'         => $ing->name ?? $ing->nama_barang ?? '-',
                'kategori'     => $ing->kategori ?? $ing->category ?? 'Sayur & Buah Segar',
                'image_url'    => $ing->image_url ?? $defaultFallbackImg,
                'status'       => $status,
                'badge_text'   => "{$qtyFormatted} {$ingUnit} ({$label})",
                'stock'        => $ingStock,
                'min_stock'    => $ingMin,
                'prev_stock'   => $ingStock,
                'est_sold'     => 0.0,
                'unit'         => $ingUnit,
                'cost'         => $isOwner ? (float) ($ing->cost_per_unit ?? 0) : 0,
                'price_eceran' => (float) ($ing->linked_menu->price_eceran ?? 0),
                'rec_qty'      => (int) ($ing->recommended_restock_qty ?? max(5, ceil($ingMin * 1.5))),
                'is_fifo'         => (bool) ($ing->is_fifo ?? false),
                'perish_score'    => (int) ($ing->perishability_score ?? 1),
                'shelf_life_days' => (int) ($ing->shelf_life_days ?? 90),
                'saw_rank'        => (int) ($ing->saw_rank ?? $ing->rank ?? 99),
            ];
        }

        // Bangun daftar pesan WA real-time untuk tombol Kirim ke WA Owner
        $criticalList = $ingredients->whereIn('stock_status', ['habis', 'menipis'])->values();
        $waShoppingLines = [
            "*LAPORAN CEK STOK MALAM & DAFTAR BELANJA BESOK*",
            "Warung Sembako & Sayur Adhi Jaya • " . now()->translatedFormat('d F Y (H:i)') . " WIB",
            "----------------------------------------",
            "*RINGKASAN RAK MALAM INI:*",
            "• Total Komoditas Dicek: " . $ingredients->count() . " Barang",
            "• Barang Habis / Menipis: " . $criticalList->count() . " Barang",
            "• Sisa Kemarin - Jual Duluan: " . $fifoItems->count() . " Barang",
            "",
            "*DAFTAR BELANJA PASAR BESOK SUBUH:*",
        ];
        foreach ($criticalList->take(15) as $idx => $cItem) {
            $statusUpper = strtoupper($cItem->stock_status);
            $recQty = $cItem->recommended_restock_qty ?? max(5, ceil($cItem->minimum_stock * 1.5));
            $waShoppingLines[] = ($idx + 1) . ". {$cItem->name} [{$statusUpper}] -> Beli +{$recQty} {$cItem->unit}";
        }
        if ($fifoItems->isNotEmpty()) {
            $waShoppingLines[] = "";
            $waShoppingLines[] = "*SISA KEMARIN - JUAL DULUAN (TARUH DI DEPAN RAK):*";
            $waShoppingLines[] = "• " . $fifoItems->pluck('name')->implode(', ');
        }
        $waQuickUrl = 'https://wa.me/' . ($waCard['phone'] ?? \App\Models\Setting::ownerWhatsapp()) . '?text=' . rawurlencode(implode("\n", $waShoppingLines));

        $materialEndpoints = [
            'baseUrl'        => url('/'),
            'quickStatusUrl' => route('inventory.materials.quick_status', ['ingredient' => '__ID__']),
            'resetAmanUrl'   => route('inventory.materials.reset_aman'),
            'purchaseUrl'    => route('inventory.purchase'),
            'opnameUrl'      => route('inventory.opname'),
            'updateUrl'      => route('inventory.materials.update', ['ingredient' => '__ID__']),
            'destroyUrl'     => route('inventory.materials.destroy', ['ingredient' => '__ID__']),
        ];
    @endphp

    <div x-data="stokCepatHub(@js($initialItemsState), @js($materialEndpoints))" class="flex flex-col gap-5 pb-4">

        <!-- ===================================================================
             FLASH / TOAST NOTIFICATION
             =================================================================== -->
        @if(session('success'))
            <div class="bg-[#eaf7f3] dark:bg-[#141719] border border-[#bfe6da]/80 dark:border-[#23272a] text-slate-900 dark:text-[#f1f5f4] px-4 py-3 rounded-2xl flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-[#0b7a5c] dark:text-[#22c593]">check_circle</span>
                    <span class="text-xs font-semibold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/40 text-rose-900 dark:text-rose-200 px-4 py-3 rounded-2xl flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-rose-600 dark:text-rose-400">error</span>
                    <span class="text-xs font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Floating Toast Real-time -->
        <div x-show="toastVisible"
             x-transition
             style="display: none;"
             class="fixed top-20 md:top-auto md:bottom-6 left-4 right-4 md:left-auto md:right-24 z-[9995] max-w-sm mx-auto md:mx-0 bg-[#0f8a6c] dark:bg-[#141719] text-white dark:text-[#f1f5f4] px-4 py-3 rounded-2xl shadow-xl dark:shadow-[0_16px_40px_rgba(0,0,0,0.7)] border border-[#0f8a6c] dark:border-[#23272a] flex items-center gap-3">
            <span class="material-symbols-outlined text-white dark:text-[#22c593] text-[20px]">bolt</span>
            <div class="text-xs">
                <p class="font-semibold text-white dark:text-[#f1f5f4]" x-text="toastTitle"></p>
                <p class="text-white/90 dark:text-[#8e9996] text-[11px] tabular-nums" x-text="toastMessage"></p>
            </div>
        </div>

        <!-- ===================================================================
             1. HEADER HALAMAN CEK STOK & UPDATE STATUS RAK
             =================================================================== -->
        <section class="relative overflow-hidden rounded-3xl p-5 sm:p-6 bg-gradient-to-br from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] text-white shadow-[0_2px_8px_rgba(15,23,42,0.05)] dark:shadow-none border border-[#0f8a6c]/25 dark:border-[#23272a]">
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                        <span class="material-symbols-outlined text-[24px]">inventory_2</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-white/16 border border-white/25 text-white text-[10px] font-semibold uppercase tracking-wider">
                                Cek Rak Harian Warung
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/95 text-[#0b7a5c] dark:bg-[#141719]/90 dark:text-amber-300 border border-white/80 dark:border-[#23272a] text-[10px] font-semibold tabular-nums">
                                <span x-text="criticalTotal"></span> Barang Habis / Menipis
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight tabular-nums">
                            Cek &amp; Update Stok Barang Warung (<span x-text="countByTab('ALL')">{{ $totalCount }}</span> Komoditas)
                        </h1>
                        <p class="text-xs text-white/90 mt-1 leading-relaxed max-w-2xl">
                            Semua barang yang masih banyak otomatis berstatus Aman. Cukup ketuk Menipis atau Habis hanya pada barang yang berkurang di rak.
                        </p>
                    </div>
                </div>

                <!-- Tombol Aksi Cepat di Kanan Atas: Set Semua Aman & Tambah Komoditas (Khusus Owner) -->
                @if($isOwner)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                @click="setAllCategorySafe()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 text-xs font-semibold transition-colors active:scale-95 cursor-pointer"
                                title="Kembalikan barang di tab ini menjadi AMAN">
                            <span class="material-symbols-outlined text-[18px]">done_all</span>
                            <span>Set Tab Ini Semua AMAN</span>
                        </button>

                        <button type="button"
                                @click="showAddModal = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-[#eaf7f3] dark:bg-[#141719] dark:hover:bg-[#1c2023] text-[#0b7a5c] dark:text-[#f1f5f4] border border-white dark:border-[#23272a] text-xs font-semibold shadow-2xs dark:shadow-none transition-colors active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px] text-[#0b7a5c] dark:text-[#22c593]">add_circle</span>
                            <span>Barang Baru</span>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        <!-- ===================================================================
             2. FITUR FILTER KATEGORI KAPSUL + SEARCH BAR CEPAT
             =================================================================== -->
        <div class="relative bg-white dark:bg-[#141719] rounded-2xl p-4 shadow-sm dark:shadow-none border border-slate-200/80 dark:border-[#23272a] flex flex-col gap-3">
            <!-- Baris Search Cepat + Statistik Ringkas -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <span class="material-symbols-outlined text-slate-400 dark:text-[#8e9996] absolute left-3.5 top-1/2 -translate-y-1/2 text-[19px]">search</span>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Ketik nama barang (contoh: Cabai, Bawang, Telur, Minyak, Beras)..."
                           class="w-full bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-xl pl-10 pr-9 py-2.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            @click="searchQuery = ''"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-[#8e9996] hover:text-slate-600 dark:hover:text-[#f1f5f4] cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- 3 Indikator Status Real-Time -->
                <div class="flex items-center gap-2 shrink-0 overflow-x-auto no-scrollbar">
                    <button type="button"
                            @click="activeTab = 'KRITIS'"
                            class="px-3 py-2 rounded-xl bg-rose-50/80 dark:bg-[#1c2023] border border-rose-200/80 dark:border-rose-500/35 text-rose-700 dark:text-rose-300 text-xs font-semibold flex items-center gap-1.5 cursor-pointer hover:bg-rose-100/80 dark:hover:bg-[#23272a] transition-colors tabular-nums">
                        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                        <span>Habis: <strong x-text="habisTotal"></strong></span>
                    </button>
                    <button type="button"
                            @click="activeTab = 'KRITIS'"
                            class="px-3 py-2 rounded-xl bg-amber-50/80 dark:bg-[#1c2023] border border-amber-200/80 dark:border-amber-500/35 text-amber-800 dark:text-amber-300 text-xs font-semibold flex items-center gap-1.5 cursor-pointer hover:bg-amber-100/80 dark:hover:bg-[#23272a] transition-colors tabular-nums">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Menipis: <strong x-text="menipisTotal"></strong></span>
                    </button>
                    <span class="px-3 py-2 rounded-xl bg-emerald-50/80 dark:bg-[#1c2023] border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center gap-1.5 tabular-nums">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Aman: <strong x-text="amanTotal"></strong></span>
                    </span>
                </div>
            </div>

            <!-- Baris Tab Kategori Horizontal (Tidak Terpotong di Tepi Kanan Desktop) -->
            <div class="flex items-center gap-1.5 overflow-x-auto md:overflow-visible md:flex-wrap no-scrollbar pr-3 md:pr-0 pb-0.5">
                <!-- Tab 1 (Default): Prioritas Harian / Cepat Habis -->
                <button type="button"
                        @click="activeTab = 'PRIORITAS'"
                        :class="activeTab === 'PRIORITAS' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                    <span>Prioritas Harian / Cepat Habis</span>
                    <span :class="activeTab === 'PRIORITAS' ? 'bg-white/20 text-white' : 'bg-slate-200/70 dark:bg-[#141719] text-slate-700 dark:text-[#8e9996]'" class="px-1.5 py-0.5 rounded-full text-[10px] leading-none font-semibold" x-text="countByTab('PRIORITAS')"></span>
                </button>

                <!-- Tab 2: Sayur & Buah -->
                <button type="button"
                        @click="activeTab = 'Sayur & Buah Segar'"
                        :class="activeTab === 'Sayur & Buah Segar' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                    <span>Sayur &amp; Buah (<span x-text="countByTab('Sayur & Buah Segar')"></span>)</span>
                </button>

                <!-- Tab 3: Bumbu Dapur -->
                <button type="button"
                        @click="activeTab = 'Bumbu Dapur & Rempah'"
                        :class="activeTab === 'Bumbu Dapur & Rempah' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 21h10"/><path d="M12 21a9 9 0 0 0 9-9H3a9 9 0 0 0 9 9Z"/><path d="M11.38 12a2.4 2.4 0 0 1-.4-4.77 2.4 2.4 0 0 1 3.2-2.77 2.4 2.4 0 0 1 3.47-.63 2.4 2.4 0 0 1 3.37 3.37 2.4 2.4 0 0 1-1.1 3.7 2.51 2.51 0 0 1 .03 1.1"/></svg>
                    <span>Bumbu Dapur (<span x-text="countByTab('Bumbu Dapur & Rempah')"></span>)</span>
                </button>

                <!-- Tab 4: Minyak & Kecap -->
                <button type="button"
                        @click="activeTab = 'Minyak, Saus & Kecap'"
                        :class="activeTab === 'Minyak, Saus & Kecap' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/></svg>
                    <span>Minyak &amp; Kecap (<span x-text="countByTab('Minyak, Saus & Kecap')"></span>)</span>
                </button>

                <!-- Tab 5: Sembako & Mie -->
                <button type="button"
                        @click="activeTab = 'Sembako & Bahan Pokok'"
                        :class="activeTab === 'Sembako & Bahan Pokok' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 22 16 8"/><path d="M3.47 12.53 5 11l1.53 1.53a3.5 3.5 0 0 1 0 4.94L5 19l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M7.47 8.53 9 7l1.53 1.53a3.5 3.5 0 0 1 0 4.94L9 15l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M11.47 4.53 13 3l1.53 1.53a3.5 3.5 0 0 1 0 4.94L13 11l-1.53-1.53a3.5 3.5 0 0 1 0-4.94Z"/><path d="M20 2h2v2a4 4 0 0 1-4 4h-2V6a4 4 0 0 1 4-4Z"/></svg>
                    <span>Sembako &amp; Mie (<span x-text="countByTab('Sembako & Bahan Pokok')"></span>)</span>
                </button>

                <!-- Tab 6: Lainnya -->
                <button type="button"
                        @click="activeTab = 'Lauk, Minuman & Rumah Tangga'"
                        :class="activeTab === 'Lauk, Minuman & Rumah Tangga' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer inline-flex items-center gap-1.5 tabular-nums">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    <span>Lainnya (<span x-text="countByTab('Lauk, Minuman & Rumah Tangga')"></span>)</span>
                </button>

                <!-- Tab 7: Semua -->
                <button type="button"
                        @click="activeTab = 'ALL'"
                        :class="activeTab === 'ALL' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-slate-50 dark:bg-[#1c2023] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] font-medium hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                        class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors cursor-pointer tabular-nums">
                    Semua (<span x-text="countByTab('ALL')">{{ $totalCount }}</span>)
                </button>
            </div>
        </div>

        <!-- ===================================================================
             3. BANNER PENGINGAT SISA KEMARIN - JUAL DULUAN (BAHASA WARUNG)
             =================================================================== -->
        @if($fifoItems->isNotEmpty())
            <div class="bg-amber-50/80 dark:bg-[#141719] border border-amber-200/90 dark:border-amber-500/35 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3">
                    <span class="w-8 h-8 rounded-xl bg-amber-500/15 dark:bg-amber-500/20 border border-amber-300/60 dark:border-amber-500/30 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">priority_high</span>
                    </span>
                    <div class="text-xs leading-relaxed">
                        <span class="font-semibold text-amber-950 dark:text-[#f1f5f4] tabular-nums">Pengingat Sisa Kemarin - Jual Duluan ({{ $fifoItems->count() }} Barang Segar):</span>
                        <span class="text-amber-900 dark:text-[#8e9996]">
                            {{ $fifoItems->pluck('name')->implode(', ') }} — letakkan di rak paling depan agar terjual habis lebih dulu sebelum membuka stok baru.
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- ===================================================================
             4. GRID KOMODITAS WARUNG (TOMBOL STATUS CEPAT: AMAN | MENIPIS | HABIS)
             =================================================================== -->
        <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-3.5">
            @foreach($ingredients as $item)
                @php
                    $isFifo = (bool) ($item->is_fifo ?? false);
                    $perishScore = (int) ($item->perishability_score ?? 1);
                    $itemName = $item->name ?? $item->nama_barang ?? '-';
                    $itemKategori = $item->kategori ?? $item->category ?? '-';
                    $itemUnit = $item->unit ?? 'Kg';
                    $itemCost = (float) ($item->cost_per_unit ?? 0);
                    $itemMinStock = (float) ($item->minimum_stock ?? $item->min_stock ?? 0);
                    $itemRecQty = (int) ($item->recommended_restock_qty ?? 5);
                @endphp

                <div x-show="isVisible({{ $item->id }})"
                     :class="{
                        'border-rose-300 dark:border-rose-500/45 bg-white dark:bg-[#141719]': itemStatus({{ $item->id }}) === 'habis',
                        'border-amber-300 dark:border-amber-500/45 bg-white dark:bg-[#141719]': itemStatus({{ $item->id }}) === 'menipis',
                        'border-slate-200/80 dark:border-[#23272a] bg-white dark:bg-[#141719]': itemStatus({{ $item->id }}) === 'aman'
                     }"
                     class="h-full rounded-2xl p-4 shadow-sm dark:shadow-none border transition-colors flex flex-col">

                    <!-- Blok Atas Kartu (Kategori, Status, Foto, Nama, Batas Aman & Badge) -->
                    <div class="flex flex-col gap-3">
                        <!-- Baris 1 (Top Bar): Label Kategori (kiri) + Badge Status Stok (pojok kanan atas) -->
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] min-w-0 truncate"
                                  x-text="items[{{ $item->id }}] ? items[{{ $item->id }}].kategori : @js($itemKategori)">
                                {{ $itemKategori }}
                            </span>
                            <span :class="badgeClass({{ $item->id }})"
                                  class="px-2.5 py-0.5 rounded-md text-[10px] font-semibold uppercase shrink-0 whitespace-nowrap tabular-nums"
                                  x-text="badgeText({{ $item->id }})">
                            </span>
                        </div>

                        <!-- Baris 2 (Info Utama): Thumbnail (kiri) + Nama, Batas Aman, Badge FIFO (kanan) -->
                        <div class="flex items-start gap-3">
                            <div class="relative shrink-0">
                                <div class="w-14 h-14 rounded-xl overflow-hidden shrink-0 border border-[#d7e0df] dark:border-[#23272a] bg-slate-100 dark:bg-[#1c2023] relative">
                                    <img :src="itemImage({{ $item->id }})"
                                         src="{{ $item->image_url }}"
                                         alt="{{ $itemName }}"
                                         width="56" height="56"
                                         style="width:100%;height:100%;max-width:100%;object-fit:cover;"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ $defaultFallbackImg }}';"
                                         class="w-full h-full object-cover object-center block" />
                                </div>
                                <span :class="{
                                        'bg-rose-600': itemStatus({{ $item->id }}) === 'habis',
                                        'bg-amber-500': itemStatus({{ $item->id }}) === 'menipis',
                                        'bg-emerald-500': itemStatus({{ $item->id }}) === 'aman'
                                     }"
                                     class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white dark:border-[#141719]"></span>
                            </div>

                            <div class="flex-1 min-w-0">
                                <h3 class="text-[15px] font-semibold text-slate-900 dark:text-[#f1f5f4] leading-snug break-words"
                                    x-text="items[{{ $item->id }}] ? items[{{ $item->id }}].name : @js($itemName)">
                                    {{ $itemName }}
                                </h3>

                                <div class="text-xs text-slate-500 dark:text-[#8e9996] mt-1 tabular-nums flex flex-wrap items-center gap-x-1.5 gap-y-0.5 leading-relaxed">
                                    <span>Batas Aman: <strong class="font-semibold text-slate-700 dark:text-[#f1f5f4]"><span x-text="items[{{ $item->id }}] ? items[{{ $item->id }}].min_stock : {{ $itemMinStock }}">{{ number_format($itemMinStock, 0, ',', '.') }}</span> {{ $itemUnit }}</strong></span>
                                    @if($isOwner)
                                        <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                        <span>Modal: <strong class="font-semibold text-slate-800 dark:text-[#f1f5f4] tabular-nums">Rp {{ number_format($itemCost, 0, ',', '.') }}/{{ $itemUnit }}</strong></span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 empty:hidden">
                                    @if($isOwner && ($itemCost <= 0 || (float) ($item->linked_menu->price_eceran ?? 0) <= 0))
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 mt-1.5 rounded-md text-[10px] font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/40 whitespace-nowrap w-fit">
                                            <span class="material-symbols-outlined text-[12px]">sell</span>
                                            Harga Belum Diatur
                                        </span>
                                    @endif

                                    <template x-if="items[{{ $item->id }}] && items[{{ $item->id }}].is_fifo && items[{{ $item->id }}].stock > 0">
                                        <span class="inline-flex items-center px-2 py-0.5 mt-1.5 rounded-md text-[10px] font-semibold bg-amber-500/15 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-500/30 whitespace-nowrap w-fit">
                                            Sisa Kemarin - Jual Duluan
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Notifikasi Otomatis Estimasi Barang Laku Saat Diklik Menipis / Habis -->
                        <div x-show="estSold({{ $item->id }}) > 0"
                             x-transition
                             style="display: none;"
                             class="px-3 py-2 rounded-xl bg-[#eaf7f3]/70 dark:bg-[#1c2023] border border-[#bfe6da]/70 dark:border-[#23272a] text-[11px] text-slate-800 dark:text-[#f1f5f4] flex items-center justify-between tabular-nums">
                            <span class="flex items-center gap-1 font-medium">
                                <span class="material-symbols-outlined text-[15px] text-[#0b7a5c] dark:text-[#22c593]">trending_up</span>
                                <span>Otomatis tercatat laku hari ini:</span>
                            </span>
                            <strong class="font-semibold text-[#0b7a5c] dark:text-[#22c593] tabular-nums">
                                +<span x-text="estSold({{ $item->id }})"></span> {{ $itemUnit }}
                            </strong>
                        </div>
                    </div>

                    <!-- Blok Bawah Kartu (mt-auto agar baseline tombol Aman/Menipis/Habis & baris aksi bawah sejajar rapi antar kartu) -->
                    <div class="mt-auto pt-3.5 flex flex-col gap-2.5">
                        <!-- 3 TOMBOL STATUS CEPAT: [AMAN] [MENIPIS] [HABIS] -->
                        <div class="grid grid-cols-3 gap-1.5">
                            <!-- Tombol 1: AMAN -->
                            <button type="button"
                                    :disabled="loadingId === {{ $item->id }}"
                                    @click.stop="tapStatus({{ $item->id }}, 'aman')"
                                    :class="itemStatus({{ $item->id }}) === 'aman'
                                        ? 'bg-emerald-600 dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border border-emerald-600 dark:border-[#23272a] font-semibold'
                                        : 'bg-slate-50 text-slate-700 border border-[#d7e0df] hover:bg-slate-100 dark:bg-[#1c2023] dark:text-[#8e9996] dark:border-[#23272a] dark:hover:bg-[#23272a] dark:hover:text-[#f1f5f4] font-medium'"
                                    class="py-2 px-1.5 rounded-xl text-[11px] flex flex-col items-center justify-center gap-0.5 transition-colors active:scale-95 cursor-pointer tabular-nums">
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    <span>Aman</span>
                                </span>
                                <span class="text-[9px] opacity-85">Di Atas Batas</span>
                            </button>

                            <!-- Tombol 2: MENIPIS -->
                            <button type="button"
                                    :disabled="loadingId === {{ $item->id }}"
                                    @click.stop="tapStatus({{ $item->id }}, 'menipis')"
                                    :class="itemStatus({{ $item->id }}) === 'menipis'
                                        ? 'bg-amber-500 dark:bg-amber-600 text-white border border-amber-500 dark:border-amber-500/60 font-semibold'
                                        : 'bg-slate-50 text-slate-700 border border-[#d7e0df] hover:bg-slate-100 dark:bg-[#1c2023] dark:text-[#8e9996] dark:border-[#23272a] dark:hover:bg-[#23272a] dark:hover:text-[#f1f5f4] font-medium'"
                                    class="py-2 px-1.5 rounded-xl text-[11px] flex flex-col items-center justify-center gap-0.5 transition-colors active:scale-95 cursor-pointer tabular-nums">
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                                    <span>Menipis</span>
                                </span>
                                <span class="text-[9px] opacity-85">Sisa {{ number_format($itemMinStock, 0, ',', '.') }} {{ $itemUnit }}</span>
                            </button>

                            <!-- Tombol 3: HABIS -->
                            <button type="button"
                                    :disabled="loadingId === {{ $item->id }}"
                                    @click.stop="tapStatus({{ $item->id }}, 'habis')"
                                    :class="itemStatus({{ $item->id }}) === 'habis'
                                        ? 'bg-rose-600 dark:bg-rose-600 text-white border border-rose-600 dark:border-rose-500/60 font-semibold'
                                        : 'bg-slate-50 text-slate-700 border border-[#d7e0df] hover:bg-slate-100 dark:bg-[#1c2023] dark:text-[#8e9996] dark:border-[#23272a] dark:hover:bg-[#23272a] dark:hover:text-[#f1f5f4] font-medium'"
                                    class="py-2 px-1.5 rounded-xl text-[11px] flex flex-col items-center justify-center gap-0.5 transition-colors active:scale-95 cursor-pointer tabular-nums">
                                <span class="inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-300"></span>
                                    <span>Habis</span>
                                </span>
                                <span class="text-[9px] opacity-85">Stok 0 {{ $itemUnit }}</span>
                            </button>
                        </div>

                        <!-- Footer Aksi Tambahan: 1 Baris Rapi di Desktop (Koreksi Angka, Edit / Foto, Hapus, Kulakan Cepat) -->
                        <div class="pt-2.5 border-t border-[#d7e0df] dark:border-[#23272a] flex flex-wrap items-center justify-between gap-x-3 gap-y-2 text-[10.5px] xl:text-[11px]">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2 min-w-0">
                                <button type="button"
                                        @click.stop="openOpname({{ $item->id }})"
                                        class="text-slate-600 dark:text-[#8e9996] hover:text-[#0b7a5c] dark:hover:text-[#f1f5f4] font-medium inline-flex items-center gap-0.5 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                                    <span class="material-symbols-outlined text-[13.5px]">tune</span>
                                    <span>Koreksi Angka</span>
                                </button>

                                @if($isOwner)
                                    <button type="button"
                                            @click.stop="openEditModal({{ $item->id }})"
                                            class="text-slate-600 dark:text-[#8e9996] hover:text-[#0b7a5c] dark:hover:text-[#f1f5f4] font-medium inline-flex items-center gap-0.5 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[13.5px]">photo_camera</span>
                                        <span>Edit / Foto</span>
                                    </button>

                                    <button type="button"
                                            @click.stop="openDeleteModal({{ $item->id }})"
                                            class="text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 font-medium inline-flex items-center gap-0.5 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[13.5px]">delete</span>
                                        <span>Hapus</span>
                                    </button>
                                @endif
                            </div>

                            @if($isOwner)
                                <button type="button"
                                        @click.stop="openPurchase({{ $item->id }})"
                                        class="text-[#0b7a5c] dark:text-[#22c593] hover:underline font-semibold inline-flex items-center gap-0.5 whitespace-nowrap shrink-0 cursor-pointer">
                                    <span class="material-symbols-outlined text-[14px]">add_shopping_cart</span>
                                    <span>Kulakan Cepat</span>
                                </button>
                            @else
                                <span class="text-[10.5px] font-semibold text-[#0b7a5c] dark:text-[#22c593] whitespace-nowrap shrink-0 tabular-nums">
                                    Saran Beli: +{{ $itemRecQty }} {{ $itemUnit }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- ===================================================================
             5. BAGIAN BAWAH HALAMAN: TOMBOL PENGIRIMAN LAPORAN WHATSAPP
             Diletakkan rapi di bagian paling bawah halaman (bukan popup mengambang)
             =================================================================== -->
        <section class="bg-white dark:bg-[#141719] rounded-2xl p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#d7e0df] dark:border-[#23272a] flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-2xl bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">fact_check</span>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                        Selesai Cek Rak Malam Ini? Kirim Laporan ke WhatsApp Owner
                    </h2>
                    <p class="text-xs text-slate-600 dark:text-[#8e9996] mt-0.5 tabular-nums">
                        Saat ini tercatat <strong class="font-semibold text-rose-600 dark:text-rose-400" x-text="habisTotal"></strong> barang habis dan <strong class="font-semibold text-amber-600 dark:text-amber-400" x-text="menipisTotal"></strong> barang menipis yang siap masuk daftar belanja pasar besok subuh.
                    </p>
                </div>
            </div>

            <a :href="buildWaUrl()"
               @click="if (!@js(($waCard['phone'] ?? \App\Models\Setting::ownerWhatsapp()) !== '')) { $event.preventDefault(); showToast('Nomor WhatsApp Owner belum diatur', 'Isi dan simpan Nomor WhatsApp Owner di halaman Laporan terlebih dahulu.'); }"
               target="_blank"
               rel="noopener"
               class="py-3 px-5 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition-colors active:scale-95 shrink-0">
                <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.76.459 3.477 1.332 4.992L2 22l5.188-1.361a9.932 9.932 0 0 0 4.843 1.258h.004c5.515 0 9.965-4.452 9.965-9.968A9.908 9.908 0 0 0 19.08 4.92 9.905 9.905 0 0 0 12.031 2Zm5.82 14.127c-.246.693-1.432 1.326-1.988 1.41-.508.076-1.152.108-1.858-.116-.428-.136-.978-.317-1.682-.621-2.96-1.278-4.893-4.259-5.041-4.456-.147-.197-1.203-1.601-1.203-3.054 0-1.453.762-2.167 1.032-2.463.271-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.425-.069.665.508.246.591.836 2.044.91 2.192.074.148.123.32.025.517-.099.197-.148.32-.296.493-.147.172-.31.385-.443.517-.148.148-.302.308-.13.604.173.295.765 1.262 1.643 2.045 1.129 1.007 2.081 1.319 2.376 1.467.296.148.468.123.641-.074.172-.197.739-.862.936-1.158.197-.295.394-.246.665-.148.271.099 1.724.813 2.02.961.295.148.492.222.566.345.074.123.074.714-.171 1.407Z"/>
                </svg>
                <span>Kirim Rincian Stok &amp; Daftar Belanja ke WA Owner</span>
            </a>
        </section>

        <!-- ===================================================================
             MODAL 1: TAMBAH KULAKAN CEPAT DARI KARTU BARANG
             =================================================================== -->
        <div x-cloak style="display:none" x-show="showPurchase"
             @click.self="showPurchase = false"
             style="display: none;"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593]">Tambah Stok Masuk</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="selectedItemName"></h3>
                    </div>
                    <button type="button" @click="showPurchase = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('inventory.purchase') }}" method="POST" @submit.prevent="submitPurchase()" class="space-y-3.5 mt-4">
                    @csrf
                    <input type="hidden" name="ingredient_id" :value="selectedItemId">

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                            Jumlah Belanja Masuk (<span x-text="selectedItemUnit"></span>)
                        </label>
                        <input type="number" step="0.01" min="0.1" name="quantity"
                               x-model="purchaseQty"
                               @input="purchaseTotal = Math.round((parseFloat(purchaseQty) || 0) * selectedItemCost)"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                            Total Nota Belanja (Rp)
                        </label>
                        <input type="number" step="100" min="0" name="total_price"
                               x-model="purchaseTotal"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showPurchase = false" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Simpan Stok Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================
             MODAL 2: KOREKSI JUMLAH FISIK / BARANG BUSUK (OPNAME)
             =================================================================== -->
        <div x-cloak style="display:none" x-show="showOpname"
             @click.self="showOpname = false"
             style="display: none;"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">Koreksi Stok Fisik / Susut</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="selectedItemName"></h3>
                    </div>
                    <button type="button" @click="showOpname = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('inventory.opname') }}" method="POST" @submit.prevent="submitOpname()" class="space-y-3.5 mt-4">
                    @csrf
                    <input type="hidden" name="ingredient_id" :value="selectedItemId">

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs flex justify-between items-center tabular-nums">
                        <span class="text-slate-600 dark:text-[#8e9996]">Stok Tercatat / Batas Aman:</span>
                        <strong class="font-semibold text-slate-900 dark:text-[#f1f5f4]">
                            <span x-text="currentStock"></span> <span x-text="selectedItemUnit"></span>
                            <span class="text-slate-500 font-normal dark:text-[#8e9996]">(Batas: <span x-text="selectedItemMinStock"></span> <span x-text="selectedItemUnit"></span>)</span>
                        </strong>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                            Jumlah Fisik Sebenarnya di Rak (<span x-text="selectedItemUnit"></span>)
                        </label>
                        <input type="number" step="0.01" min="0" name="actual_stock"
                               x-model="opnameActual"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2.5 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        <p class="text-[11px] text-slate-500 dark:text-[#8e9996] mt-1 tabular-nums">
                            Otomatis: 0 = <strong class="text-slate-700 dark:text-[#f1f5f4]">HABIS</strong> &bull; &le; <span x-text="selectedItemMinStock"></span> = <strong class="text-slate-700 dark:text-[#f1f5f4]">MENIPIS</strong> &bull; &gt; <span x-text="selectedItemMinStock"></span> = <strong class="text-slate-700 dark:text-[#f1f5f4]">AMAN</strong>
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                            Keterangan Koreksi / Alasan Susut
                        </label>
                        <input type="text" name="reason"
                               x-model="opnameReason"
                               required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2.5 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showOpname = false" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Simpan Koreksi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================
             MODAL 3: TAMBAH BARANG BARU + UPLOAD FOTO & PREVIEW
             =================================================================== -->
        <div x-cloak style="display:none" x-show="showAddModal"
             @click.self="showAddModal = false"
             style="display: none;"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a] my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593]">Komoditas Baru Warung</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">Tambah Barang Dagangan</h3>
                    </div>
                    <button type="button" @click="showAddModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;" action="{{ route('inventory.materials.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 mt-4">
                    @csrf
                    <!-- Upload Foto Komoditas + Preview -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex items-center gap-3">
                        <img :src="addImagePreview || @js($defaultFallbackImg)"
                             alt="Preview Foto Barang"
                             class="w-16 h-16 rounded-xl object-cover border border-[#d7e0df] dark:border-[#23272a] bg-white dark:bg-[#141719] shrink-0" />
                        <div class="flex-1 min-w-0">
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                                Foto Riil Komoditas (JPG, PNG, WEBP maks 2MB)
                            </label>
                            <input type="file"
                                   name="image"
                                   accept="image/*"
                                   @change="handleAddImagePreview($event)"
                                   class="block w-full text-[11px] text-slate-600 dark:text-[#8e9996] file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-[#0f8a6c] dark:file:bg-[#0f8a6c] file:text-white hover:file:bg-[#0c725a] cursor-pointer" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Nama Barang</label>
                        <input type="text" name="name" required placeholder="Contoh: Cabai Rawit Merah"
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Kategori Rak</label>
                            <select name="kategori" class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]">
                                <option value="Sayur & Buah Segar">Sayur &amp; Buah Segar</option>
                                <option value="Bumbu Dapur & Rempah">Bumbu Dapur &amp; Rempah</option>
                                <option value="Minyak, Saus & Kecap">Minyak, Saus &amp; Kecap</option>
                                <option value="Sembako & Bahan Pokok">Sembako &amp; Bahan Pokok</option>
                                <option value="Lauk, Minuman & Rumah Tangga">Lauk, Minuman &amp; Rumah Tangga</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Satuan</label>
                            <input type="text" name="unit" value="kg" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Ketahanan Barang</label>
                        <select name="shelf_life_days" required
                                class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]">
                            <option value="2">Cepat Layu / Basi (1–3 hari)</option>
                            <option value="7">Tahan Seminggu (4–14 hari)</option>
                            <option value="90">Tahan Lama / Kemasan (&gt;30 hari)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 dark:text-[#8e9996] mt-1">
                            Barang cepat layu/basi dengan stok awal &gt; 0 otomatis masuk pantauan Sisa Kemarin (Jual Duluan).
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Stok Awal</label>
                            <input type="number" step="0.1" name="current_stock" value="10" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Batas Aman (Menipis)</label>
                            <input type="number" step="0.1" name="min_stock" value="3" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                    </div>

                    @if($isOwner)
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Modal / Satuan (Rp)</label>
                                <input type="number" step="100" name="cost_per_unit" value="15000"
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Jual Eceran (Rp)</label>
                                <input type="number" step="100" name="price_eceran" value="5000"
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="cost_per_unit" value="0">
                        <input type="hidden" name="price_eceran" value="0">
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Tambah Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================
             MODAL 4: EDIT BARANG & UPLOAD FOTO RIIL KOMODITAS
             =================================================================== -->
        <div x-cloak style="display:none" x-show="showEditModal"
             @click.self="showEditModal = false"
             style="display: none;"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a] my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593]">Edit Komoditas &amp; Foto</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="editForm.name"></h3>
                    </div>
                    <button type="button" @click="showEditModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form :action="editForm.id ? buildEndpoint('updateUrl', editForm.id) : '#'"
                      method="POST"
                      enctype="multipart/form-data"
                      @submit.prevent="submitEdit($event)"
                      class="space-y-3 mt-4">
                    @csrf
                    <!-- Upload Foto Komoditas + Preview -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex items-center gap-3">
                        <img :src="editImagePreview || editForm.image_url || @js($defaultFallbackImg)"
                             alt="Preview Foto Barang"
                             onerror="this.onerror=null;this.src='{{ $defaultFallbackImg }}';"
                             class="w-16 h-16 rounded-xl object-cover border border-[#d7e0df] dark:border-[#23272a] bg-white dark:bg-[#141719] shrink-0" />
                        <div class="flex-1 min-w-0">
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                                Ganti Foto Komoditas (JPG, PNG, WEBP maks 2MB)
                            </label>
                            <input type="file"
                                   name="image"
                                   accept="image/*"
                                   @change="handleEditImagePreview($event)"
                                   class="block w-full text-[11px] text-slate-600 dark:text-[#8e9996] file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-[#0f8a6c] dark:file:bg-[#0f8a6c] file:text-white hover:file:bg-[#0c725a] cursor-pointer" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Nama Barang</label>
                        <input type="text" name="name" x-model="editForm.name" required
                               class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Kategori Rak</label>
                            <select name="kategori" x-model="editForm.kategori" class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]">
                                <option value="Sayur & Buah Segar">Sayur &amp; Buah Segar</option>
                                <option value="Bumbu Dapur & Rempah">Bumbu Dapur &amp; Rempah</option>
                                <option value="Minyak, Saus & Kecap">Minyak, Saus &amp; Kecap</option>
                                <option value="Sembako & Bahan Pokok">Sembako &amp; Bahan Pokok</option>
                                <option value="Lauk, Minuman & Rumah Tangga">Lauk, Minuman &amp; Rumah Tangga</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Satuan</label>
                            <input type="text" name="unit" x-model="editForm.unit" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3.5 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Ketahanan Barang</label>
                        <select name="shelf_life_days" x-model="editForm.shelf_life_days" required
                                class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]">
                            <option value="2">Cepat Layu / Basi (1–3 hari)</option>
                            <option value="7">Tahan Seminggu (4–14 hari)</option>
                            <option value="90">Tahan Lama / Kemasan (&gt;30 hari)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Stok Saat Ini</label>
                            <input type="number" step="0.01" min="0" name="current_stock" x-model="editForm.current_stock" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Batas Aman (Menipis)</label>
                            <input type="number" step="0.01" min="0" name="min_stock" x-model="editForm.min_stock" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>
                    </div>

                    @if($isOwner)
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Modal / Satuan (Rp)</label>
                                <input type="number" step="100" min="0" name="cost_per_unit" x-model="editForm.cost_per_unit"
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Jual Eceran (Rp)</label>
                                <input type="number" step="100" min="0" name="price_eceran" x-model="editForm.price_eceran"
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================
             MODAL 5: KONFIRMASI HAPUS BARANG (SOFT DELETE)
             =================================================================== -->
        <div x-cloak style="display:none" x-show="showDeleteModal"
             @click.self="showDeleteModal = false"
             class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white dark:bg-[#141719] rounded-2xl max-w-md w-full p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#d7e0df] dark:border-[#23272a]">
                <div class="flex items-start gap-3 pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-500/35 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[21px]">delete_forever</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">Konfirmasi Hapus Barang</span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4] truncate" x-text="deleteTarget.name"></h3>
                    </div>
                    <button type="button" @click="showDeleteModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <p class="mt-4 text-xs sm:text-sm text-slate-600 dark:text-[#8e9996] leading-relaxed">
                    Yakin ingin berhenti menjual dan menghapus <strong class="font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="deleteTarget.name"></strong>? Data histori transaksi tetap aman.
                </p>

                <div class="flex items-center justify-end gap-2 pt-5">
                    <button type="button"
                            :disabled="deletingId !== null"
                            @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        Batal
                    </button>
                    <button type="button"
                            :disabled="deletingId !== null"
                            @click="confirmDelete()"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        <span x-text="deletingId !== null ? 'Menghapus...' : 'Ya, Hapus Barang'"></span>
                    </button>
                </div>
            </div>
        </div>

    </div>

    <script>
        window.stokCepatHub = function (initialItems, endpointsConfig) {
            const defaultEndpoints = @js($materialEndpoints);
            return {
                items: initialItems || {},
                endpoints: Object.assign({}, defaultEndpoints, endpointsConfig || {}),
                activeTab: 'PRIORITAS',
                searchQuery: @js($search ?? ''),
                loadingId: null,
                toastVisible: false,
                toastTitle: '',
                toastMessage: '',
                toastTimer: null,

                // Modal state
                showPurchase: false,
                showOpname: false,
                showAddModal: false,
                showEditModal: false,
                showDeleteModal: false,
                deletingId: null,
                deleteTarget: { id: null, name: '' },
                selectedItemId: null,
                selectedItemName: '',
                selectedItemUnit: 'Kg',
                selectedItemCost: 0,
                selectedItemMinStock: 3,
                currentStock: 0,
                purchaseQty: 5,
                purchaseTotal: 0,
                opnameActual: 0,
                opnameReason: 'Penyesuaian stok fisik di rak',

                // Preview foto upload
                addImagePreview: null,
                editImagePreview: null,
                editForm: {
                    id: null,
                    name: '',
                    kategori: 'Sayur & Buah Segar',
                    unit: 'kg',
                    current_stock: 0,
                    min_stock: 3,
                    cost_per_unit: 0,
                    price_eceran: 0,
                    shelf_life_days: 2,
                    image_url: ''
                },

                get habisTotal() {
                    return Object.values(this.items).filter(i => i.status === 'habis').length;
                },
                get menipisTotal() {
                    return Object.values(this.items).filter(i => i.status === 'menipis').length;
                },
                get amanTotal() {
                    return Object.values(this.items).filter(i => i.status === 'aman').length;
                },
                get criticalTotal() {
                    return this.habisTotal + this.menipisTotal;
                },

                itemStatus(id) {
                    return this.items[id] ? this.items[id].status : 'aman';
                },
                itemImage(id) {
                    return (this.items[id] && this.items[id].image_url) ? this.items[id].image_url : @js($defaultFallbackImg);
                },
                badgeText(id) {
                    return this.items[id] ? this.items[id].badge_text : '';
                },
                estSold(id) {
                    return this.items[id] ? (this.items[id].est_sold || 0) : 0;
                },
                badgeClass(id) {
                    const st = this.itemStatus(id);
                    if (st === 'habis') {
                        return 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-200 border border-rose-200 dark:border-rose-500/40';
                    }
                    if (st === 'menipis') {
                        return 'bg-amber-50 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-500/40';
                    }
                    return 'bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-[#23272a]';
                },

                isPriorityItem(item) {
                    if (!item) return false;
                    return item.status === 'habis'
                        || item.status === 'menipis'
                        || item.is_fifo
                        || item.perish_score >= 3
                        || item.saw_rank <= 25;
                },

                countByTab(tabName) {
                    const list = Object.values(this.items);
                    if (tabName === 'PRIORITAS') {
                        return list.filter(i => this.isPriorityItem(i)).length;
                    }
                    if (tabName === 'KRITIS') {
                        return list.filter(i => i.status === 'habis' || i.status === 'menipis').length;
                    }
                    if (tabName === 'ALL') {
                        return list.length;
                    }
                    return list.filter(i => i.kategori === tabName).length;
                },

                isVisible(id) {
                    const item = this.items[id];
                    if (!item) return false;

                    const q = (this.searchQuery || '').trim().toLowerCase();
                    if (q.length > 0) {
                        return String(item.name).toLowerCase().includes(q)
                            || String(item.kategori).toLowerCase().includes(q)
                            || String(item.unit).toLowerCase().includes(q);
                    }

                    if (this.activeTab === 'ALL') return true;
                    if (this.activeTab === 'KRITIS') {
                        return item.status === 'habis' || item.status === 'menipis';
                    }
                    if (this.activeTab === 'PRIORITAS') {
                        return this.isPriorityItem(item);
                    }
                    return item.kategori === this.activeTab;
                },

                showToast(title, message) {
                    this.toastTitle = title;
                    this.toastMessage = message;
                    this.toastVisible = true;
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => {
                        this.toastVisible = false;
                    }, 2800);
                },

                csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());
                },

                buildEndpoint(key, id = null) {
                    const tpl = (this.endpoints && this.endpoints[key]) ? String(this.endpoints[key]) : '';
                    if (id === null || typeof id === 'undefined' || id === '') {
                        return tpl;
                    }
                    return tpl.replace('__ID__', encodeURIComponent(String(id)));
                },

                async tapStatus(id, status) {
                    if (!this.items[id]) return;
                    this.loadingId = id;

                    const prevStock = parseFloat(this.items[id].stock) || 0;

                    try {
                        const res = await fetch(this.buildEndpoint('quickStatusUrl', id), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken()
                            },
                            body: JSON.stringify({ stock_status: status, status: status })
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success) {
                            const newStock = parseFloat(data.current_stock) || 0;
                            const soldDiff = Math.max(0, +(prevStock - newStock).toFixed(2));

                            this.items[id].status = data.stock_status;
                            this.items[id].stock = newStock;
                            this.items[id].badge_text = data.badge_text;
                            if (typeof data.is_fifo !== 'undefined') {
                                this.items[id].is_fifo = Boolean(data.is_fifo);
                            }
                            if (soldDiff > 0) {
                                this.items[id].est_sold = soldDiff;
                            } else if (status === 'aman') {
                                this.items[id].est_sold = 0;
                            }

                            const statusLabel = String(data.stock_status || status).toUpperCase();
                            const soldInfo = soldDiff > 0 ? ` • Otomatis tercatat laku +${soldDiff} ${this.items[id].unit}` : '';
                            this.showToast(`${this.items[id].name} -> ${statusLabel}`, `${data.badge_text}${soldInfo}`);
                        } else {
                            this.showToast('Gagal Memperbarui', (data && data.message) ? data.message : 'Silakan coba lagi.');
                        }
                    } catch (e) {
                        this.showToast('Gagal Menyimpan', 'Periksa koneksi Anda dan coba lagi.');
                    } finally {
                        this.loadingId = null;
                    }
                },

                async setAllCategorySafe() {
                    if (this.activeTab === 'ALL') {
                        try {
                            const res = await fetch(this.buildEndpoint('resetAmanUrl'), {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': this.csrfToken()
                                }
                            });
                            const data = await res.json();
                            if (res.ok && data && data.success) {
                                Object.values(this.items).forEach(i => {
                                    i.status = 'aman';
                                    i.badge_text = `${i.stock} ${i.unit} (AMAN)`;
                                    i.est_sold = 0;
                                });
                                this.showToast('Selesai Direset', data.message || 'Seluruh 96 komoditas diset menjadi AMAN.');
                                return;
                            }
                        } catch (e) {}
                    }

                    const visibleIds = Object.values(this.items)
                        .filter(i => this.isVisible(i.id) && i.status !== 'aman')
                        .map(i => i.id);

                    if (visibleIds.length === 0) {
                        this.showToast('Semua Sudah Aman', 'Seluruh barang pada tab ini sudah berstatus AMAN.');
                        return;
                    }

                    for (const id of visibleIds) {
                        await this.tapStatus(id, 'aman');
                    }
                    this.showToast('Selesai Direset', `${visibleIds.length} barang pada tab ini diset menjadi AMAN.`);
                },

                buildWaUrl() {
                    const phone = @js($waCard['phone'] ?? \App\Models\Setting::ownerWhatsapp());
                    const critical = Object.values(this.items).filter(i => i.status === 'habis' || i.status === 'menipis');
                    const lines = [
                        '*LAPORAN CEK STOK MALAM & DAFTAR BELANJA BESOK*',
                        'Warung Sembako & Sayur Adhi Jaya',
                        '----------------------------------------',
                        `*Ringkasan Rak:* Habis (${this.habisTotal}) • Menipis (${this.menipisTotal}) • Aman (${this.amanTotal})`,
                        '',
                        '*DAFTAR BELANJA PASAR BESOK SUBUH:*'
                    ];

                    if (critical.length === 0) {
                        lines.push('• Semua stok barang masih AMAN.');
                    } else {
                        critical.slice(0, 20).forEach((item, idx) => {
                            lines.push(`${idx + 1}. ${item.name} [${item.status.toUpperCase()}] -> Beli +${item.rec_qty} ${item.unit}`);
                        });
                    }

                    return 'https://wa.me/' + phone + '?text=' + encodeURIComponent(lines.join('\n'));
                },

                openPurchase(id) {
                    const item = this.items[id];
                    if (!item) return;
                    this.selectedItemId = item.id;
                    this.selectedItemName = item.name;
                    this.selectedItemUnit = item.unit;
                    this.selectedItemCost = item.cost || 0;
                    this.purchaseQty = item.rec_qty || 5;
                    this.purchaseTotal = Math.round(this.purchaseQty * (item.cost || 0));
                    this.showPurchase = true;
                    this.showOpname = false;
                    this.showAddModal = false;
                    this.showEditModal = false;
                },

                async submitPurchase() {
                    const id = this.selectedItemId;
                    if (!id) return;
                    try {
                        const res = await fetch(this.buildEndpoint('purchaseUrl'), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken()
                            },
                            body: JSON.stringify({
                                ingredient_id: id,
                                quantity: parseFloat(this.purchaseQty) || 1,
                                total_price: parseFloat(this.purchaseTotal) || 0
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success && this.items[id]) {
                            this.items[id].stock = parseFloat(data.current_stock) || 0;
                            this.items[id].status = data.stock_status;
                            this.items[id].badge_text = data.badge_text;
                            if (typeof data.is_fifo !== 'undefined') {
                                this.items[id].is_fifo = Boolean(data.is_fifo);
                            }
                            this.items[id].est_sold = 0;
                            this.showPurchase = false;
                            this.showToast('Stok Masuk Tersimpan', data.message);
                        } else {
                            this.showToast('Gagal Menyimpan', (data && data.message) || 'Pastikan jumlah kulakan benar.');
                        }
                    } catch (e) {
                        this.showToast('Gagal Menyimpan', 'Periksa koneksi Anda dan coba lagi.');
                    }
                },

                openOpname(id) {
                    const item = this.items[id];
                    if (!item) return;
                    this.selectedItemId = item.id;
                    this.selectedItemName = item.name;
                    this.currentStock = item.stock;
                    this.selectedItemUnit = item.unit;
                    this.selectedItemCost = item.cost || 0;
                    this.selectedItemMinStock = item.min_stock || 3;
                    this.opnameActual = item.stock;
                    this.opnameReason = 'Penyesuaian stok fisik di rak';
                    this.showOpname = true;
                    this.showPurchase = false;
                    this.showAddModal = false;
                    this.showEditModal = false;
                },

                async submitOpname() {
                    const id = this.selectedItemId;
                    if (!id) return;
                    try {
                        const res = await fetch(this.buildEndpoint('opnameUrl'), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken()
                            },
                            body: JSON.stringify({
                                ingredient_id: id,
                                actual_stock: parseFloat(this.opnameActual) || 0,
                                reason: this.opnameReason || 'Penyesuaian stok fisik di rak'
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success && this.items[id]) {
                            this.items[id].stock = parseFloat(data.current_stock) || 0;
                            this.items[id].status = data.stock_status;
                            this.items[id].badge_text = data.badge_text;
                            this.showOpname = false;
                            this.showToast(`${this.items[id].name} -> ${String(data.stock_status).toUpperCase()}`, data.message);
                        } else {
                            this.showToast('Gagal Menyimpan', (data && data.message) || 'Pastikan angka stok valid.');
                        }
                    } catch (e) {
                        this.showToast('Gagal Menyimpan', 'Periksa koneksi Anda dan coba lagi.');
                    }
                },

                openDeleteModal(id) {
                    const item = this.items[id];
                    if (!item) return;
                    this.deleteTarget = { id: item.id, name: item.name };
                    this.showDeleteModal = true;
                    this.showEditModal = false;
                    this.showOpname = false;
                    this.showPurchase = false;
                    this.showAddModal = false;
                },

                async confirmDelete() {
                    const id = this.deleteTarget.id;
                    const name = this.deleteTarget.name;
                    if (!id || this.deletingId !== null) return;
                    this.deletingId = id;

                    try {
                        const res = await fetch(this.buildEndpoint('destroyUrl', id), {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken()
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success) {
                            const updatedItems = { ...this.items };
                            delete updatedItems[id];
                            this.items = updatedItems;
                            this.showDeleteModal = false;
                            this.deleteTarget = { id: null, name: '' };
                            this.showToast('Barang Dihapus', data.message || `Barang "${name}" berhasil dihapus.`);
                        } else {
                            this.showToast('Gagal Menghapus', (data && data.message) || 'Terjadi kesalahan saat menghapus barang.');
                        }
                    } catch (e) {
                        this.showToast('Gagal Menghapus', 'Periksa koneksi Anda dan coba lagi.');
                    } finally {
                        this.deletingId = null;
                    }
                },

                openEditModal(id) {
                    const item = this.items[id];
                    if (!item) return;
                    this.editForm = {
                        id: item.id,
                        name: item.name,
                        kategori: item.kategori,
                        unit: item.unit,
                        current_stock: item.stock,
                        min_stock: item.min_stock || 3,
                        cost_per_unit: item.cost || 0,
                        price_eceran: item.price_eceran || 0,
                        shelf_life_days: item.shelf_life_days || (item.perish_score >= 3 ? 2 : (item.perish_score === 2 ? 7 : 90)),
                        image_url: item.image_url || @js($defaultFallbackImg)
                    };
                    this.editImagePreview = null;
                    this.showEditModal = true;
                    this.showOpname = false;
                    this.showPurchase = false;
                    this.showAddModal = false;
                },

                handleAddImagePreview(event) {
                    const file = event.target.files && event.target.files[0];
                    if (file) {
                        this.addImagePreview = URL.createObjectURL(file);
                    }
                },

                handleEditImagePreview(event) {
                    const file = event.target.files && event.target.files[0];
                    if (file) {
                        this.editImagePreview = URL.createObjectURL(file);
                    }
                },

                async submitEdit(event) {
                    const id = this.editForm.id;
                    if (!id) return;
                    const formEl = event.target;
                    const formData = new FormData(formEl);

                    try {
                        const res = await fetch(this.buildEndpoint('updateUrl', id), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken()
                            },
                            body: formData
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success && this.items[id]) {
                            this.items[id].name = data.name;
                            this.items[id].kategori = data.kategori;
                            this.items[id].unit = data.unit;
                            this.items[id].stock = parseFloat(data.current_stock) || 0;
                            this.items[id].min_stock = parseFloat(data.min_stock) || 0;
                            this.items[id].status = data.stock_status;
                            this.items[id].badge_text = data.badge_text;
                            if (typeof data.perish_score !== 'undefined') {
                                this.items[id].perish_score = parseInt(data.perish_score, 10) || 1;
                            }
                            if (typeof data.shelf_life_days !== 'undefined') {
                                this.items[id].shelf_life_days = parseInt(data.shelf_life_days, 10) || 90;
                            }
                            if (typeof data.is_fifo !== 'undefined') {
                                this.items[id].is_fifo = Boolean(data.is_fifo);
                            }
                            if (data.image_url) {
                                this.items[id].image_url = data.image_url + '?t=' + Date.now();
                            }
                            this.showEditModal = false;
                            this.showToast('Berhasil Diperbarui', data.message);
                        } else {
                            this.showToast('Gagal Memperbarui', (data && data.message) || 'Pastikan foto maks 2MB (JPG/PNG/WEBP).');
                        }
                    } catch (e) {
                        this.showToast('Gagal Menyimpan', 'Periksa ukuran file foto (maks 2MB) dan coba lagi.');
                    }
                }
            };
        };

        document.addEventListener('alpine:init', () => {
            Alpine.data('stokCepatHub', window.stokCepatHub);
        });
    </script>
</x-app-layout>
