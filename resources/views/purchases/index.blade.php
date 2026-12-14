<x-app-layout>
    @php
        $initialExtracted = $initialExtracted ?? [];
        $sampleText = $sampleText ?? 'Beli cabai keriting 8kg 360000, daun jeruk 10 ikat 100000, jagung manis 12kg 144000';
        $ingredients = collect($ingredients ?? []);
        $recentPurchases = collect($recentPurchases ?? []);
        $todayOmsetKotor = (float) ($todayOmsetKotor ?? 0);
        $todayModalBelanja = (float) ($todayModalBelanja ?? 0);
        $todayNetProfit = (float) ($todayNetProfit ?? ($todayOmsetKotor - $todayModalBelanja));
        $authUser = Auth::user();
        $isOwner = $authUser ? $authUser->isOwner() : false;
        $todayIncomingCount = $recentPurchases->filter(fn($p) => \Carbon\Carbon::parse($p->purchase_date ?? $p->created_at)->isToday())->count();
    @endphp
    {{-- RBAC: harga modal (cost) hanya dikirim ke JS untuk Owner agar Staf tidak bisa melihat HPP lewat auto-fill --}}
    <div x-data="purchaseManager(@js($initialExtracted), @js($sampleText), @js($ingredients->map(fn($i) => [
            'id' => $i->id,
            'name' => $i->name ?? $i->nama_barang ?? '-',
            'unit' => $i->unit ?? 'Kg',
            'stock' => (float) ($i->current_stock ?? 0),
            'cost' => $isOwner ? (float) ($i->cost_per_unit ?? 0) : 0
        ])->values()), @js([
            'detailUrl' => route('purchases.detail', ['purchase' => '__PURCHASE_ID__']),
            'costsUrl'  => route('purchases.update_costs', ['purchase' => '__PURCHASE_ID__']),
            'pdfUrl'    => route('purchases.pdf', ['purchase' => '__PURCHASE_ID__']),
        ]))"
         @keydown.escape.window="if (detailModalOpen) { closePurchaseDetail(); } else if (receiptModalOpen) { receiptModalOpen = false; } else if (showAddModal) { showAddModal = false; }"
         class="flex flex-col gap-5 pb-4">

        <!-- ===================================================================
             FLASH NOTIFICATIONS
             =================================================================== -->
        @if(session('success'))
            <div class="bg-[#eaf7f3] dark:bg-[#141719] border border-[#bfe6da]/80 dark:border-[#23272a] text-slate-900 dark:text-[#f1f5f4] px-4 py-3.5 rounded-2xl flex items-start gap-3">
                <span class="material-symbols-outlined text-[#0b7a5c] dark:text-[#22c593] mt-0.5">check_circle</span>
                <div class="text-xs font-semibold leading-relaxed">{{ session('success') }}</div>
            </div>
        @endif

        @if($isOwner && session('price_recommendations') && count(session('price_recommendations')) > 0)
            <div class="bg-amber-50/85 dark:bg-[#141719] border border-amber-300 dark:border-amber-500/40 text-amber-950 dark:text-[#f1f5f4] p-4 sm:p-5 rounded-2xl flex flex-col gap-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/15 dark:bg-amber-500/20 border border-amber-300/70 dark:border-amber-500/30 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[21px]">price_change</span>
                        </div>
                        <div>
                            <span class="px-2 py-0.5 rounded-md bg-amber-200/70 dark:bg-amber-500/20 text-amber-900 dark:text-amber-300 text-[10px] font-semibold uppercase">
                                Peringatan Kenaikan Modal Pasar
                            </span>
                            <h3 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4] mt-0.5">
                                Harga Kulakan Naik — Sesuaikan Harga Jual Warung Agar Margin Aman
                            </h3>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach(session('price_recommendations') as $rec)
                        <div class="bg-white dark:bg-[#1c2023] rounded-xl p-4 border border-[#d7e0df] dark:border-[#23272a] flex flex-col justify-between gap-3">
                            <div class="tabular-nums">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs sm:text-sm font-semibold text-slate-900 dark:text-[#f1f5f4]">{{ $rec['name'] }}</h4>
                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 border border-rose-200/80 dark:border-rose-500/35 text-rose-700 dark:text-rose-300 text-[10px] font-semibold">
                                        Modal Naik +{{ $rec['increase_pct'] }}%
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-600 dark:text-[#8e9996] mt-1">
                                    Modal Lama: <strong class="font-semibold text-slate-800 dark:text-[#f1f5f4]">Rp {{ number_format($rec['old_cost'], 0, ',', '.') }}</strong>
                                    &rarr; Modal Baru: <strong class="font-semibold text-rose-600 dark:text-rose-400">Rp {{ number_format($rec['new_cost'], 0, ',', '.') }}/{{ $rec['unit'] }}</strong>
                                </p>
                                <p class="text-[11px] text-[#0b7a5c] dark:text-[#22c593] font-semibold mt-0.5">
                                    Harga Jual Saat Ini: Rp {{ number_format($rec['current_sell_price'], 0, ',', '.') }}
                                    &rarr; Saran Harga Baru: <strong class="underline">Rp {{ number_format($rec['recommended_sell_price'], 0, ',', '.') }}/{{ $rec['sale_unit'] }}</strong>
                                </p>
                            </div>

                            @if(!empty($rec['ingredient_id']) || !empty($rec['menu_id']))
                                <form action="{{ route('purchases.update_price') }}" method="POST" class="flex items-center justify-end gap-2 pt-2 border-t border-[#d7e0df] dark:border-[#23272a]">
                                    @csrf
                                    <input type="hidden" name="ingredient_id" value="{{ $rec['ingredient_id'] ?? $rec['menu_id'] }}">
                                    <input type="hidden" name="new_price" value="{{ $rec['recommended_sell_price'] }}">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold cursor-pointer transition-colors active:scale-95 tabular-nums">
                                        Terapkan Harga Jual Rp {{ number_format($rec['recommended_sell_price'], 0, ',', '.') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/40 text-rose-900 dark:text-rose-200 px-4 py-3 rounded-2xl flex items-center gap-3">
                <span class="material-symbols-outlined text-rose-600 dark:text-rose-400">error</span>
                <span class="text-xs font-semibold">{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/40 text-rose-900 dark:text-rose-200 px-4 py-3 rounded-2xl text-xs font-medium">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ===================================================================
             1. HERO BANNER HIJAU: BELANJA PASAR & KONVERSI
             =================================================================== -->
        <section class="relative overflow-hidden rounded-3xl p-5 sm:p-6 bg-gradient-to-br from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] text-white border border-[#0f8a6c]/25 dark:border-[#23272a] shadow-[0_2px_8px_rgba(15,23,42,0.05)] dark:shadow-none flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                    <span class="material-symbols-outlined text-[24px]">shopping_bag</span>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight">
                        Belanja Pasar &amp; Konversi Eceran
                    </h1>
                    <p class="text-xs text-white/90 mt-0.5 leading-relaxed">
                        Catat kulakan grosir (karung, dus, bal, ikat) otomatis menjadi stok rak eceran
                    </p>
                </div>
            </div>

            @if($isOwner)
                <button type="button"
                        @click="showAddModal = true"
                        class="px-4 py-2.5 rounded-xl bg-white hover:bg-[#eaf7f3] dark:bg-[#141719] dark:hover:bg-[#1c2023] border border-white dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer transition-colors shrink-0 self-start sm:self-center">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>Barang Baru</span>
                </button>
            @endif
        </section>

        <!-- ===================================================================
             2. INPUT CEPAT 2 TAB: INPUT MANUAL | SCAN NOTA AI FALAH
             =================================================================== -->
        <section class="bg-white dark:bg-[#141719] rounded-2xl p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#d7e0df] dark:border-[#23272a] flex flex-col gap-5">
            <!-- Baris Tab Navigasi -->
            <div class="flex items-center p-1 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] w-full sm:w-fit">
                <button type="button"
                        @click="inputTab = 'manual'"
                        :class="inputTab === 'manual' ? 'bg-white dark:bg-[#141719] text-[#0b7a5c] dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-transparent font-medium'"
                        class="flex-1 sm:flex-initial px-4 py-2 rounded-lg text-xs inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">calculate</span>
                    <span>Input Manual</span>
                </button>
                <button type="button"
                        @click="inputTab = 'scan'"
                        :class="inputTab === 'scan' ? 'bg-white dark:bg-[#141719] text-[#0b7a5c] dark:text-[#f1f5f4] border border-[#d7e0df] dark:border-[#23272a] shadow-2xs font-semibold' : 'text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border border-transparent font-medium'"
                        class="flex-1 sm:flex-initial px-4 py-2 rounded-lg text-xs inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">document_scanner</span>
                    <span>Scan Nota AI Falah</span>
                </button>
            </div>

            <!-- TAB 1: INPUT MANUAL KONVERSI GROSIR KE ECERAN -->
            <div x-show="inputTab === 'manual'" class="flex flex-col gap-4">
                <form x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;" action="{{ route('purchases.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <!-- Langkah 1: Pilih Barang Warung -->
                    <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] space-y-2">
                        <label for="manual_ingredient_select" class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold tabular-nums shrink-0">1</span>
                            <span>Pilih Barang yang Dibeli di Pasar</span>
                        </label>
                        <select id="manual_ingredient_select"
                                name="ingredient_id"
                                x-model="manualIngredientId"
                                @change="onManualIngredientChange()"
                                required
                                class="w-full h-11 rounded-xl bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-3.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors">
                            <option value="">-- Pilih Komoditas Warung ({{ $ingredients->count() }} Barang) --</option>
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">
                                    {{ $ing->name }} (Stok: {{ number_format($ing->current_stock, 0, ',', '.') }} {{ $ing->unit }}@if($isOwner) &bull; Modal Lama: Rp {{ number_format($ing->cost_per_unit, 0, ',', '.') }}/{{ $ing->unit }}@endif)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Langkah 2: Pilih Jenis Kemasan Grosir & Isi per Kemasan -->
                    <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold tabular-nums shrink-0">2</span>
                                <span>Konversi Kemasan Grosir ke Eceran</span>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/80 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-[11px] font-semibold shrink-0"
                                  x-text="'Satuan Rak: ' + manualUnit"></span>
                        </div>

                        <!-- Baris Preset Kemasan -->
                        <div class="flex overflow-x-auto md:overflow-visible md:flex-wrap whitespace-nowrap gap-1.5 no-scrollbar pr-2 md:pr-0 pb-0.5">
                            <button type="button" @click="applyPackPreset('Eceran Langsung', 1)"
                                    :class="packType === 'Eceran Langsung' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0">
                                Langsung (<span x-text="manualUnit"></span>)
                            </button>
                            <button type="button" @click="applyPackPreset('Karung 25 Kg', 25)"
                                    :class="packType === 'Karung 25 Kg' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0 tabular-nums">
                                Karung (25 Kg)
                            </button>
                            <button type="button" @click="applyPackPreset('Karung 50 Kg', 50)"
                                    :class="packType === 'Karung 50 Kg' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0 tabular-nums">
                                Karung (50 Kg)
                            </button>
                            <button type="button" @click="applyPackPreset('Dus Isi 40', 40)"
                                    :class="packType === 'Dus Isi 40' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0 tabular-nums">
                                Dus Mie (Isi 40)
                            </button>
                            <button type="button" @click="applyPackPreset('Dus Isi 12', 12)"
                                    :class="packType === 'Dus Isi 12' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0 tabular-nums">
                                Dus Minyak (Isi 12)
                            </button>
                            <button type="button" @click="applyPackPreset('Peti / Ikat 10', 10)"
                                    :class="packType === 'Peti / Ikat 10' ? 'bg-[#0f8a6c] dark:bg-[#0f8a6c] text-white dark:text-[#f1f5f4] border-[#0f8a6c] dark:border-[#23272a] font-semibold' : 'bg-white dark:bg-[#141719] text-slate-700 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] border-[#CBD5E1] dark:border-[#23272a] hover:bg-slate-100 dark:hover:bg-[#23272a] font-medium'"
                                    class="px-3 py-1.5 rounded-full border text-xs cursor-pointer transition-colors shrink-0 tabular-nums">
                                Ikat / Pak (Isi 10)
                            </button>
                        </div>

                        <!-- Grid 2 Kolom Sejajar: Jumlah Beli & Isi per Kemasan -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-[#8e9996] mb-1 truncate">
                                    Jumlah Beli (<span x-text="packType"></span>)
                                </label>
                                <input type="number" step="0.01" min="0.1"
                                       x-model="packCount"
                                       @input="recalcConversion()"
                                       class="w-full h-10 rounded-xl bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-3 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                            </div>

                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 dark:text-[#8e9996] mb-1 truncate">
                                    Isi per Kemasan (<span x-text="manualUnit"></span>)
                                </label>
                                <input type="number" step="0.01" min="0.1"
                                       x-model="packSize"
                                       :readonly="isBulkBaseUnit()"
                                       @input="recalcConversion()"
                                       :class="isBulkBaseUnit() ? 'opacity-70 cursor-not-allowed' : ''"
                                       class="w-full h-10 rounded-xl bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-3 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                            </div>

                            <!-- Total Masuk Rak -->
                            <div>
                                <label class="block text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] mb-1 truncate">
                                    Total Masuk Rak (<span x-text="manualUnit"></span>)
                                </label>
                                <input type="number" step="0.01" min="0.1" name="quantity"
                                       x-model="manualQty"
                                       required
                                       class="w-full h-10 rounded-xl bg-[#eaf7f3]/80 dark:bg-[#22c593]/15 border border-[#6ee0be] dark:border-[#23272a] px-3 text-sm font-bold text-[#0b7a5c] dark:text-[#9be8cd] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                            </div>
                        </div>
                    </div>

                    <!-- Langkah 3 & 4: Total Harga Nota (Dengan Prefiks Rp) & Pemasok -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] space-y-2">
                            <label for="manual_total_price_input" class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold tabular-nums shrink-0">3</span>
                                <span>Total Harga Beli di Nota</span>
                            </label>
                            <div class="relative flex items-center">
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold text-slate-600 dark:text-[#8e9996] select-none">
                                    Rp
                                </span>
                                <input id="manual_total_price_input"
                                       type="number" step="100" min="0" name="total_price"
                                       x-model="manualTotal"
                                       required
                                       placeholder="350000"
                                       class="w-full h-11 rounded-xl bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] pl-12 pr-3.5 text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] space-y-2">
                            <label for="manual_supplier_input" class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold tabular-nums shrink-0">4</span>
                                <span>Nama Pedagang / Pasar <span class="font-normal text-slate-500 dark:text-[#8e9996]">(Opsional)</span></span>
                            </label>
                            <input id="manual_supplier_input"
                                   type="text" name="supplier_name"
                                   list="suppliers_datalist"
                                   placeholder="Contoh: Agen Grosir Pasar Induk"
                                   class="w-full h-11 rounded-xl bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-3.5 text-xs sm:text-sm font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                            <datalist id="suppliers_datalist">
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->name }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <!-- Langkah 5: Upload Struk / Nota Belanja Pasar (Custom Clean Trigger, Tanpa Raw Browser Input) -->
                    <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl overflow-hidden shrink-0 border border-[#CBD5E1] dark:border-[#23272a] bg-white dark:bg-[#141719] flex items-center justify-center">
                                <template x-if="manualReceiptPreview">
                                    <img :src="manualReceiptPreview" alt="Preview Struk" width="48" height="48" style="width:48px;height:48px;object-fit:cover;" class="w-full h-full object-cover object-center">
                                </template>
                                <template x-if="!manualReceiptPreview">
                                    <span class="material-symbols-outlined text-[21px] text-[#0b7a5c] dark:text-[#22c593]">receipt_long</span>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#0f8a6c] dark:bg-[#0f8a6c] border border-[#0f8a6c] dark:border-[#23272a] text-white text-[11px] font-semibold tabular-nums shrink-0">5</span>
                                    <span>Upload Struk / Foto Nota Belanja <span class="font-normal text-slate-500 dark:text-[#8e9996]">(Opsional)</span></span>
                                </div>
                                <p x-show="!manualReceiptPreview" class="text-[11px] text-slate-500 dark:text-[#8e9996] mt-0.5">
                                    Format JPG, PNG, atau WEBP (maks. 4MB) untuk arsip bukti pengeluaran kas warung
                                </p>
                                <p x-show="manualReceiptPreview" x-cloak class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium mt-0.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                    <span>Foto nota sudah dilampirkan dan siap disimpan</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <label for="manual_receipt_file_input"
                                   class="h-9 px-3.5 rounded-lg bg-white dark:bg-[#141719] hover:bg-slate-100 dark:hover:bg-[#23272a] text-slate-700 dark:text-[#f1f5f4] border border-[#CBD5E1] dark:border-[#23272a] text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                                <span class="material-symbols-outlined text-[16px] text-[#0b7a5c] dark:text-[#22c593]">upload_file</span>
                                <span x-text="manualReceiptPreview ? 'Ganti Foto Nota' : 'Pilih Foto Nota'">Pilih Foto Nota</span>
                            </label>
                            <input id="manual_receipt_file_input"
                                   type="file"
                                   name="receipt"
                                   accept="image/*"
                                   @change="previewManualReceipt($event)"
                                   class="sr-only">
                        </div>
                    </div>

                    <!-- Hasil Hitung Otomatis & Submit -->
                    <div class="p-4 rounded-xl bg-[#eaf7f3]/50 dark:bg-[#1c2023] border border-[#bfe6da]/80 dark:border-[#23272a] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs space-y-0.5 tabular-nums">
                            @if($isOwner)
                                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">
                                    Hasil Hitung Otomatis
                                </span>
                                <p class="text-slate-800 dark:text-[#f1f5f4] font-medium">
                                    Modal Baru per <span x-text="manualUnit"></span>:
                                    <strong class="text-sm font-bold text-slate-900 dark:text-[#f1f5f4] tabular-nums" x-text="formatRupiah(unitCostPreview)"></strong>
                                </p>
                                <p class="text-[11px] text-slate-600 dark:text-[#8e9996]">
                                    Saran Harga Jual Warung (+25%):
                                    <strong class="text-[#0b7a5c] dark:text-[#22c593] font-semibold tabular-nums" x-text="formatRupiah(recommendedSellPreview)"></strong>/<span x-text="manualUnit"></span>
                                </p>
                            @else
                                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">
                                    Barang Masuk Rak
                                </span>
                                <p class="text-slate-800 dark:text-[#f1f5f4] font-semibold">
                                    +<span class="tabular-nums" x-text="manualQty"></span> <span x-text="manualUnit"></span> akan ditambahkan ke stok
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-[#8e9996]">Salin total harga persis seperti yang tertulis di nota pasar</p>
                            @endif
                        </div>

                        <button type="submit"
                                class="h-11 px-5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition-colors cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>Simpan Belanja &amp; Tambah Stok</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- TAB 2: SCAN NOTA AI FALAH -->
            <div x-show="inputTab === 'scan'" style="display: none;" class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#0f6e57] to-[#0a4c3d] dark:from-[#0c4034] dark:to-[#082d25] border border-[#0f8a6c] dark:border-[#23272a] flex items-center justify-center shrink-0 p-1 overflow-hidden">
                            <img src="{{ asset('images/falah-mascot.png') }}" alt="AI Falah" class="w-full h-full object-contain select-none" />
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-[#eaf7f3] dark:bg-[#22c593]/15 text-[#0b7a5c] dark:text-[#22c593] border border-[#bfe6da]/70 dark:border-[#23272a] text-[10px] font-semibold">
                                Scan Nota AI Falah
                            </span>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] mt-0.5">
                                Scan Foto Nota atau Catatan Teks Tengkulak
                            </h2>
                        </div>
                    </div>

                    <button type="button"
                            @click="fillSampleText()"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-[#1c2023] hover:bg-slate-200 dark:hover:bg-[#23272a] border border-[#d7e0df] dark:border-[#23272a] text-slate-700 dark:text-[#f1f5f4] text-xs font-medium cursor-pointer transition-colors shrink-0">
                        Contoh Nota
                    </button>
                </div>

                <textarea x-model="rawText"
                          rows="4"
                          placeholder="Ketik atau tempel catatan belanja dari pasar, contoh:&#10;Cabai Rawit Merah 10 Kg 420000&#10;Telur Ayam 15 Kg 405000&#10;Bawang Merah 8 kg 304000"
                          class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#CBD5E1] dark:border-[#23272a] p-3.5 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors"></textarea>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button"
                            @click="parseTextNote()"
                            :disabled="isParsing"
                            class="flex-1 h-10 px-4 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer transition-colors disabled:opacity-50">
                        <template x-if="isParsing">
                            <span class="flex items-center gap-1.5">
                                <svg class="animate-spin -ml-1 mr-1 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>AI Falah Sedang Memindai...</span>
                            </span>
                        </template>
                        <template x-if="!isParsing">
                            <span class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[17px]">document_scanner</span>
                                <span>Pindai Catatan AI Falah</span>
                            </span>
                        </template>
                    </button>

                    <label class="h-10 px-4 rounded-xl bg-slate-50 dark:bg-[#1c2023] hover:bg-slate-100 dark:hover:bg-[#23272a] text-slate-700 dark:text-[#f1f5f4] border border-[#CBD5E1] dark:border-[#23272a] text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[17px] text-[#0b7a5c] dark:text-[#22c593]">photo_camera</span>
                        <span>Upload Foto Nota</span>
                        <input type="file" name="receipt" accept="image/*" class="hidden" @change="uploadReceiptImage($event)">
                    </label>
                </div>

                <!-- Indikator Sumber & Status Parsing AI -->
                <div x-show="parseMessage" x-cloak class="p-3 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da] dark:border-[#23272a] flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2 text-[#0b7a5c] dark:text-[#9be8cd]">
                        <span class="material-symbols-outlined text-[18px] text-[#0b7a5c] dark:text-[#22c593]">check_circle</span>
                        <span x-text="parseMessage" class="font-medium text-xs"></span>
                    </div>
                    <span x-text="parseSource" class="text-[10px] font-semibold px-2 py-0.5 rounded-md bg-white dark:bg-[#141719] border border-[#bfe6da] dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593]"></span>
                </div>

                <!-- Preview Foto Struk / Nota Pasar yang Baru Diunggah -->
                <div x-show="receiptPreviewUrl" x-cloak class="p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-11 h-11 rounded-lg overflow-hidden shrink-0 border border-[#d7e0df] dark:border-[#23272a] bg-white dark:bg-[#141719]">
                            <img :src="receiptPreviewUrl" alt="Struk" width="44" height="44" style="width:44px;height:44px;object-fit:cover;" class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-semibold text-slate-800 dark:text-[#f1f5f4] block truncate">Foto Nota Pasar Terlampir</span>
                            <span class="text-[11px] text-slate-500 dark:text-[#8e9996] block">Siap disimpan bersama stok belanja di bawah</span>
                        </div>
                    </div>
                    <button type="button" @click="receiptPreviewUrl = null; uploadedReceiptPath = ''" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline shrink-0 cursor-pointer">
                        Hapus
                    </button>
                </div>

                <!-- Tabel Preview Item Hasil Baca Nota -->
                <form x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;" action="{{ route('purchases.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-[#d7e0df] dark:border-[#23272a]">
                    @csrf
                    <input type="hidden" name="receipt_path" :value="uploadedReceiptPath">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums">
                            Daftar Barang Siap Disimpan (<span x-text="extractedItems.length"></span>)
                        </span>
                        <button type="button"
                                @click="addEmptyRow()"
                                class="text-xs font-semibold text-[#0b7a5c] dark:text-[#22c593] hover:underline inline-flex items-center gap-1 cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">add</span>
                            <span>Tambah Baris</span>
                        </button>
                    </div>

                    <div class="max-h-60 overflow-y-auto space-y-2 pr-1">
                        <template x-for="(row, index) in extractedItems" :key="index">
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <select :name="'items[' + index + '][ingredient_id]'"
                                            x-model="row.ingredient_id"
                                            required
                                            class="flex-1 rounded-lg bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-2.5 py-1.5 text-xs font-medium text-slate-900 dark:text-[#f1f5f4]">
                                        @foreach($ingredients as $ing)
                                            <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                        @endforeach
                                    </select>
                                    <button type="button" @click="removeRow(index)" class="text-rose-500 hover:text-rose-700 dark:text-rose-400 cursor-pointer">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" step="0.01" min="0.1"
                                           :name="'items[' + index + '][quantity]'"
                                           x-model="row.quantity"
                                           placeholder="Jumlah"
                                           required
                                           class="rounded-lg bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] px-2.5 py-1.5 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] tabular-nums" />
                                    <div class="relative flex items-center">
                                        <span class="pointer-events-none absolute left-2.5 text-[11px] font-semibold text-slate-500 dark:text-[#8e9996] select-none">Rp</span>
                                        <input type="number" step="100" min="0"
                                               :name="'items[' + index + '][subtotal]'"
                                               x-model="row.subtotal"
                                               placeholder="Total Nota"
                                               required
                                               class="w-full rounded-lg bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] pl-8 pr-2.5 py-1.5 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] tabular-nums" />
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="submit"
                            x-show="extractedItems.length > 0"
                            class="w-full h-10 px-4 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">done_all</span>
                        <span>Simpan Semua ke Stok Rak</span>
                    </button>
                </form>
            </div>
        </section>

        <!-- ===================================================================
             3. RIWAYAT BELANJA PASAR TERAKHIR (DESKTOP TABLE + MOBILE CARD LIST)
             =================================================================== -->
        <section class="bg-white dark:bg-[#141719] rounded-2xl p-5 sm:p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none border border-[#d7e0df] dark:border-[#23272a]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">history</span>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                            Riwayat Belanja Pasar Terakhir
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-[#8e9996]">
                            @if($isOwner)
                                Ketuk salah satu kartu nota untuk melihat rincian seluruh barang &amp; proyeksi laba bersih
                            @else
                                Riwayat pencatatan komoditas belanja pasar yang telah masuk ke stok gudang
                            @endif
                        </p>
                    </div>
                </div>
                @if($isOwner)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#eaf7f3]/80 dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-[11px] font-semibold self-start sm:self-center shrink-0">
                        <span class="material-symbols-outlined text-[15px]">analytics</span>
                        <span>Klik Nota = Proyeksi Laba</span>
                    </span>
                @endif
            </div>

            <!-- Mobile Card List -->
            <div class="block md:hidden space-y-2.5">
                @forelse($recentPurchases as $pur)
                    @php
                        $totalItemsCount = $pur->items->count();
                        $firstItem = $pur->items->first();
                        $extraCount = max(0, $totalItemsCount - 1);
                        $totalQtyText = $pur->items->map(function($it) {
                            return '+' . rtrim(rtrim(number_format((float)$it->quantity, 2, ',', '.'), '0'), ',') . ' ' . ($it->ingredient->unit ?? 'Kg');
                        })->take(2)->implode(', ');
                        $itemTitle = $firstItem?->ingredient?->name ?? ($pur->notes ?: 'Belanja Komoditas Pasar');
                        $supplierLabel = $pur->supplier?->name ?? 'Pasar Induk';
                    @endphp
                    <div @if($isOwner)
                             role="button"
                             tabindex="0"
                             @click="openPurchaseDetail({{ $pur->id }})"
                             @keydown.enter.prevent="openPurchaseDetail({{ $pur->id }})"
                         @endif
                         class="group p-3.5 rounded-xl bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] flex flex-col gap-2.5 transition-all {{ $isOwner ? 'hover:bg-[#eaf7f3]/40 hover:border-[#0f8a6c] cursor-pointer active:scale-[0.99]' : '' }}">
                        <!-- Baris Atas: Nama Barang + Badge Total Komoditas (Kiri) + Total Nota Bold (Kanan) -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md bg-[#d5efe7]/80 dark:bg-[#22c593]/15 border border-[#bfe6da] dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-[10px] font-bold tabular-nums">
                                        {{ $totalItemsCount }} Komoditas
                                    </span>
                                    <span class="text-[11px] text-slate-500 dark:text-[#8e9996] truncate">
                                        {{ $supplierLabel }}
                                    </span>
                                </div>
                                <span class="text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] block leading-snug">
                                    {{ $itemTitle }}
                                    @if($extraCount > 0)
                                        <span class="text-[11px] font-medium text-[#0b7a5c] dark:text-[#22c593] tabular-nums">
                                            (+{{ $extraCount }} barang lainnya)
                                        </span>
                                    @endif
                                </span>
                            </div>
                            @if($isOwner)
                                <span class="text-xs font-bold text-slate-900 dark:text-[#f1f5f4] tabular-nums whitespace-nowrap shrink-0">
                                    Rp {{ number_format($pur->total_amount ?? 0, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>

                        <!-- Baris Bawah: Tanggal & Jumlah Masuk (Kiri) + Lihat Struk & Lihat Rincian (Kanan) -->
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#d7e0df] dark:border-[#23272a]">
                            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                <span class="text-[11px] text-slate-600 dark:text-[#8e9996] tabular-nums whitespace-nowrap">
                                    {{ Carbon\Carbon::parse($pur->purchase_date ?? $pur->created_at)->translatedFormat('d M Y') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 font-semibold text-[10px] tabular-nums truncate max-w-[140px]">
                                    {{ $totalQtyText ?: 'Stok Masuk' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if($pur->receipt_url)
                                    <button type="button"
                                            @click.stop="openReceiptPreview('{{ $pur->receipt_url }}', '{{ addslashes($itemTitle) }}')"
                                            class="px-2 py-1 rounded-lg bg-white dark:bg-[#141719] hover:bg-slate-100 dark:hover:bg-[#23272a] border border-[#CBD5E1] dark:border-[#23272a] text-slate-700 dark:text-[#f1f5f4] font-semibold text-[10px] inline-flex items-center gap-1 cursor-pointer transition-colors">
                                        <span class="material-symbols-outlined text-[13px] text-[#0b7a5c] dark:text-[#22c593]">receipt_long</span>
                                        <span>Struk</span>
                                    </button>
                                @endif
                                @if($isOwner)
                                    <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] group-hover:translate-x-0.5 transition-transform whitespace-nowrap">
                                        Lihat Rincian &rarr;
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-500 dark:text-[#8e9996]">
                        Belum ada riwayat belanja pasar yang tercatat.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto rounded-xl border border-[#d7e0df] dark:border-[#23272a]">
                <table class="hidden md:table w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#d7e0df] dark:border-[#23272a] bg-slate-50 dark:bg-[#1c2023] text-xs font-semibold text-slate-600 dark:text-[#8e9996]">
                            <th class="py-3 px-3 xl:px-4 whitespace-nowrap">Waktu</th>
                            <th class="py-3 px-3 xl:px-4 whitespace-nowrap">Rincian Nota &amp; Pedagang</th>
                            <th class="py-3 px-3 xl:px-4 whitespace-nowrap">Total Item</th>
                            <th class="py-3 px-3 xl:px-4 whitespace-nowrap">Jumlah Masuk</th>
                            <th class="py-3 px-3 xl:px-4 whitespace-nowrap">Bukti Nota</th>
                            @if($isOwner)
                                <th class="py-3 px-3 xl:px-4 whitespace-nowrap text-right">Total Nota (Rp)</th>
                                <th class="py-3 px-3 xl:px-4 whitespace-nowrap text-right">Detail</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#d7e0df] dark:divide-[#23272a] text-xs">
                        @forelse($recentPurchases as $pur)
                            @php
                                $totalItemsCount = $pur->items->count();
                                $firstItem = $pur->items->first();
                                $extraCount = max(0, $totalItemsCount - 1);
                                $totalQtyText = $pur->items->map(function($it) {
                                    return '+' . rtrim(rtrim(number_format((float)$it->quantity, 2, ',', '.'), '0'), ',') . ' ' . ($it->ingredient->unit ?? 'Kg');
                                })->take(2)->implode(', ');
                                $itemTitle = $firstItem?->ingredient?->name ?? ($pur->notes ?: 'Belanja Komoditas Pasar');
                                $supplierLabel = $pur->supplier?->name ?? 'Pasar Induk';
                            @endphp
                            <tr @if($isOwner)
                                    role="button"
                                    tabindex="0"
                                    @click="openPurchaseDetail({{ $pur->id }})"
                                    @keydown.enter.prevent="openPurchaseDetail({{ $pur->id }})"
                                @endif
                                class="group transition-colors {{ $isOwner ? 'hover:bg-[#eaf7f3]/45 dark:hover:bg-[#1c2023]/85 cursor-pointer' : '' }}">
                                <td class="py-3 px-3 xl:px-4 font-medium text-slate-600 dark:text-[#8e9996] whitespace-nowrap tabular-nums">
                                    {{ Carbon\Carbon::parse($pur->purchase_date ?? $pur->created_at)->translatedFormat('d M Y') }}
                                </td>
                                <td class="py-3 px-3 xl:px-4">
                                    <div class="font-semibold text-slate-900 dark:text-[#f1f5f4]">
                                        {{ $itemTitle }}
                                        @if($extraCount > 0)
                                            <span class="ml-1 text-[11px] font-medium text-[#0b7a5c] dark:text-[#22c593] tabular-nums">(+{{ $extraCount }} barang lainnya)</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-[#8e9996] mt-0.5">
                                        {{ $supplierLabel }}
                                    </div>
                                </td>
                                <td class="py-3 px-3 xl:px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-md bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/80 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] font-semibold text-[11px] tabular-nums whitespace-nowrap">
                                        {{ $totalItemsCount }} Komoditas
                                    </span>
                                </td>
                                <td class="py-3 px-3 xl:px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 font-semibold text-[11px] tabular-nums whitespace-nowrap">
                                        {{ $totalQtyText ?: 'Stok Masuk' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 xl:px-4 whitespace-nowrap">
                                    @if($pur->receipt_url)
                                        <button type="button"
                                                @click.stop="openReceiptPreview('{{ $pur->receipt_url }}', '{{ addslashes($itemTitle) }}')"
                                                class="px-2.5 py-1 rounded-lg bg-white dark:bg-[#1c2023] hover:bg-slate-50 dark:hover:bg-[#23272a] border border-[#CBD5E1] dark:border-[#23272a] text-slate-700 dark:text-[#f1f5f4] font-medium text-[11px] inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap">
                                            <span class="material-symbols-outlined text-[14px] text-[#0b7a5c] dark:text-[#22c593]">receipt_long</span>
                                            <span>Lihat Struk</span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-[11px] font-medium text-slate-600 dark:text-[#8e9996] whitespace-nowrap">
                                            Tanpa Foto
                                        </span>
                                    @endif
                                </td>
                                @if($isOwner)
                                    <td class="py-3 px-3 xl:px-4 text-right font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums whitespace-nowrap">
                                        Rp {{ number_format($pur->total_amount ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 xl:px-4 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#0b7a5c] dark:text-[#22c593] group-hover:translate-x-0.5 transition-transform whitespace-nowrap">
                                            Lihat Rincian &rarr;
                                        </span>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isOwner ? 7 : 5 }}" class="py-8 text-center text-xs text-slate-500 dark:text-[#8e9996]">
                                    Belum ada riwayat belanja pasar yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===================================================================
             4. MODAL TAMBAH BARANG BARU (DARI HALAMAN BELANJA PASAR)
             =================================================================== -->
        <div x-show="showAddModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-xs"
             x-transition.opacity>
            <div @click.away="showAddModal = false"
                 class="bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] block">
                            Master Komoditas Warung
                        </span>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-[#f1f5f4]">
                            Tambah Barang / Komoditas Baru
                        </h3>
                    </div>
                    <button type="button" @click="showAddModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('inventory.materials.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Nama Barang Warung</label>
                            <input type="text" name="name" required placeholder="Contoh: Beras Pandan Wangi 5Kg"
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Kategori Rak (A–E)</label>
                            <select name="kategori" required
                                    class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]">
                                <option value="Sayur & Buah Segar">Kategori A — Sayur &amp; Buah Segar</option>
                                <option value="Bumbu Dapur & Rempah">Kategori B — Bumbu Dapur &amp; Rempah</option>
                                <option value="Minyak, Saus & Kecap">Kategori C — Minyak, Saus &amp; Kecap</option>
                                <option value="Sembako & Bahan Pokok">Kategori D — Sembako &amp; Bahan Pokok</option>
                                <option value="Lauk, Minuman & Rumah Tangga">Kategori E — Lauk, Minuman &amp; Rumah Tangga</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Satuan Jual Eceran</label>
                            <input type="text" name="unit" value="Kg" required placeholder="Kg / Liter / Bungkus / Ikat"
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-medium text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>

                        <div class="sm:col-span-2">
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

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Stok Awal Masuk Rak</label>
                            <input type="number" step="0.01" min="0" name="current_stock" value="15" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Batas Aman Minimal</label>
                            <input type="number" step="0.01" min="0" name="min_stock" value="5" required
                                   class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                        </div>

                        @if($isOwner)
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Modal Beli / Satuan (Rp)</label>
                                <input type="number" step="100" min="0" name="cost_per_unit" value="12000" required
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">Harga Jual Warung (Rp)</label>
                                <input type="number" step="100" min="0" name="price_eceran" value="15000" required
                                       class="w-full rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] px-3 py-2 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]" />
                            </div>
                        @else
                            <input type="hidden" name="cost_per_unit" value="0">
                            <input type="hidden" name="price_eceran" value="0">
                            <div class="sm:col-span-2 p-3 rounded-xl bg-amber-50 dark:bg-[#1c2023] border border-amber-200 dark:border-amber-500/30 text-[11px] font-medium text-amber-800 dark:text-amber-200">
                                Harga modal &amp; harga jual akan diatur oleh Owner setelah barang tersimpan.
                            </div>
                        @endif

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 dark:text-[#f1f5f4] mb-1">
                                Foto Riil Komoditas (Opsional — JPG, PNG, WEBP maks 2MB)
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-xl overflow-hidden shrink-0 border border-[#d7e0df] dark:border-[#23272a] bg-slate-100 dark:bg-[#1c2023] flex items-center justify-center">
                                    <template x-if="addImagePreview">
                                        <img :src="addImagePreview" alt="Preview" width="56" height="56" style="width:56px;height:56px;object-fit:cover;" class="w-full h-full object-cover object-center">
                                    </template>
                                    <template x-if="!addImagePreview">
                                        <span class="material-symbols-outlined text-slate-400 dark:text-[#8e9996] text-[22px]">image</span>
                                    </template>
                                </div>
                                <input type="file"
                                       name="image"
                                       accept="image/*"
                                       @change="previewAddImage($event)"
                                       class="flex-1 text-xs text-slate-600 dark:text-[#8e9996] file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#0f8a6c] dark:file:bg-[#0f8a6c] file:text-white hover:file:bg-[#0c725a] cursor-pointer" />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#d7e0df] dark:border-[#23272a]">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-600 dark:text-[#8e9996] hover:text-slate-900 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Simpan Barang Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================
             5. MODAL PREVIEW BUKTI STRUK / NOTA BELANJA PASAR
             =================================================================== -->
        <div x-show="receiptModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-xs"
             x-transition.opacity>
            <div @click.away="receiptModalOpen = false"
                 class="bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] rounded-2xl max-w-md w-full p-5 shadow-2xl dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#d7e0df] dark:border-[#23272a]">
                    <div>
                        <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] block">
                            Bukti Pengeluaran Kas Warung
                        </span>
                        <h3 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="receiptModalTitle"></h3>
                    </div>
                    <button type="button" @click="receiptModalOpen = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#1c2023] border border-transparent dark:border-[#23272a] flex items-center justify-center text-slate-500 dark:text-[#8e9996] hover:text-slate-800 dark:hover:text-[#f1f5f4] cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="rounded-xl overflow-hidden border border-[#d7e0df] dark:border-[#23272a] bg-slate-50 dark:bg-[#0b0d0e] flex items-center justify-center max-h-[65vh]">
                    <img :src="receiptModalUrl" alt="Bukti Nota Belanja" class="max-h-[60vh] w-auto object-contain mx-auto">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <a :href="receiptModalUrl" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-xs font-semibold hover:underline">
                        Buka Ukuran Penuh
                    </a>
                    <button type="button" @click="receiptModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-xs font-medium text-slate-700 dark:text-[#f1f5f4] cursor-pointer transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- ===================================================================
             6. MODAL / BOTTOM SHEET RINCIAN NOTA KULAKAN & PROYEKSI KEUANGAN
             =================================================================== -->
        <div x-show="detailModalOpen"
             x-cloak
             @click.self="closePurchaseDetail()"
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/65 backdrop-blur-sm"
             x-transition.opacity>
            <div @click.stop
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="detail-nota-modal-title"
                 class="bg-white dark:bg-[#141719] border-t sm:border border-[#d7e0df] dark:border-[#23272a] rounded-t-3xl sm:rounded-3xl w-full sm:max-w-4xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">

                <!-- A. HEADER MODAL (STICKY EMERALD / TEAL THEME) -->
                <div class="bg-gradient-to-r from-[#0c725a] to-[#14977a] dark:from-[#0c4034] dark:to-[#082d25] text-white px-4 pt-3 pb-4 sm:px-6 sm:py-5 shrink-0 border-b border-white/15 dark:border-[#23272a]">
                    <!-- Drag Handle Indikator Bottom Sheet di Mobile -->
                    <div class="w-10 h-1 rounded-full bg-white/35 mx-auto mb-3 sm:hidden"></div>

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold uppercase tracking-wider text-white">
                                    <span class="material-symbols-outlined text-[13px]">receipt_long</span>
                                    <span>Rincian Nota Kulakan</span>
                                </span>
                                <span x-show="detailData && detailData.nota"
                                      class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-white text-[#0b7a5c] dark:bg-[#141719] dark:text-[#22c593] text-[11px] font-bold tabular-nums shadow-sm"
                                      x-text="(detailData?.nota?.total_komoditas || 0) + ' Komoditas'">
                                </span>
                                <span x-show="detailData && detailData.nota && detailData.nota.kode_nota"
                                      class="text-[11px] font-semibold text-white/85 tabular-nums"
                                      x-text="detailData?.nota?.kode_nota">
                                </span>
                            </div>

                            <h3 id="detail-nota-modal-title"
                                class="text-base sm:text-lg font-bold text-white leading-snug truncate"
                                x-text="detailData?.nota?.supplier_name || 'Memuat Rincian Nota Pasar...'">
                            </h3>

                            <div x-show="detailData && detailData.nota"
                                 class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/90 tabular-nums">
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                    <span x-text="detailData?.nota?.purchase_date || '-'"></span>
                                </span>
                                <template x-if="detailData?.nota?.purchase_time">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">schedule</span>
                                        <span x-text="detailData.nota.purchase_time"></span>
                                    </span>
                                </template>
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">payments</span>
                                    <span x-text="detailData?.nota?.payment_method || 'Tunai'"></span>
                                </span>
                            </div>
                        </div>

                        <button type="button"
                                @click="closePurchaseDetail()"
                                aria-label="Tutup Modal Rincian Nota"
                                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 flex items-center justify-center text-white shrink-0 cursor-pointer transition-colors active:scale-95">
                            <span class="material-symbols-outlined text-[20px]">close</span>
                        </button>
                    </div>
                </div>

                <!-- BODY MODAL (SCROLLABLE DI HP & DESKTOP) -->
                <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6 space-y-5 bg-[#F8FAFC] dark:bg-[#0b0d0e]">

                    <!-- State Loading -->
                    <div x-show="detailLoading" class="py-12 flex flex-col items-center justify-center gap-3 text-slate-600 dark:text-[#8e9996]">
                        <svg class="animate-spin h-8 w-8 text-[#0b7a5c]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-xs font-semibold">Mengambil rincian komoditas &amp; menghitung proyeksi laba...</p>
                    </div>

                    <!-- State Error -->
                    <div x-show="!detailLoading && detailError" class="p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-500/40 text-center space-y-3">
                        <span class="material-symbols-outlined text-3xl text-rose-600 dark:text-rose-400">error</span>
                        <p class="text-xs font-semibold text-rose-800 dark:text-rose-200" x-text="detailError"></p>
                        <button type="button"
                                @click="if (activeDetailPurchaseId) openPurchaseDetail(activeDetailPurchaseId)"
                                class="px-4 py-2 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] text-white text-xs font-semibold cursor-pointer transition-colors">
                            Coba Muat Ulang
                        </button>
                    </div>

                    <!-- Konten Utama Rincian Nota -->
                    <div x-show="!detailLoading && !detailError && detailData" class="space-y-5">

                        <!-- B. 4 KARTU RINGKASAN PROYEKSI KEUANGAN -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                            <!-- Kartu 1: Total Modal (HPP) -->
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm flex flex-col justify-between gap-1.5">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-[#8e9996]">Total Modal (HPP)</span>
                                    <span class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-[#1c2023] text-slate-600 dark:text-[#8e9996] flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[15px]">account_balance_wallet</span>
                                    </span>
                                </div>
                                <div class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-[#f1f5f4] tabular-nums leading-tight"
                                     x-text="formatRupiah(detailData?.summary?.total_modal || 0)">
                                </div>
                                <span class="text-[10px] font-medium text-slate-500 dark:text-[#8e9996]">
                                    Uang keluar aktual
                                </span>
                            </div>

                            <!-- Kartu 2: Estimasi Omzet -->
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm flex flex-col justify-between gap-1.5">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-[#8e9996]">Estimasi Omzet</span>
                                    <span class="w-6 h-6 rounded-lg bg-[#eaf7f3] dark:bg-[#22c593]/15 text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[15px]">point_of_sale</span>
                                    </span>
                                </div>
                                <div class="text-sm sm:text-base font-extrabold text-[#0b7a5c] dark:text-[#22c593] tabular-nums leading-tight"
                                     x-text="formatRupiah(detailData?.summary?.estimasi_omzet || 0)">
                                </div>
                                <span class="text-[10px] font-medium text-slate-500 dark:text-[#8e9996]">
                                    Jika habis terjual
                                </span>
                            </div>

                            <!-- Kartu 3: Estimasi Laba Kotor (+ % Margin) -->
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm flex flex-col justify-between gap-1.5">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-[#8e9996]">Estimasi Laba Kotor</span>
                                    <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[15px]">trending_up</span>
                                    </span>
                                </div>
                                <div :class="(detailData?.summary?.estimasi_laba_kotor || 0) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'"
                                     class="text-sm sm:text-base font-extrabold tabular-nums leading-tight"
                                     x-text="formatSignedRupiah(detailData?.summary?.estimasi_laba_kotor || 0)">
                                </div>
                                <div class="flex items-center gap-1">
                                    <span :class="(detailData?.summary?.estimasi_laba_kotor || 0) < 0
                                            ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-500/40'
                                            : 'bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-[#23272a]'"
                                          class="px-1.5 py-0.5 rounded-md border text-[10px] font-bold tabular-nums"
                                          x-text="formatMarginBadge(detailData?.summary?.margin_kotor_persen || 0)">
                                    </span>
                                </div>
                            </div>

                            <!-- Kartu 4: Estimasi Laba Bersih (+ % Margin, Warna Merah Jika Minus) -->
                            <div :class="liveEstimasiLabaBersih < 0
                                    ? 'bg-rose-50/90 dark:bg-rose-950/35 border-rose-300 dark:border-rose-500/50'
                                    : 'bg-emerald-50/85 dark:bg-[#22c593]/15 border-emerald-300 dark:border-[#23272a]'"
                                 class="p-3.5 sm:p-4 rounded-2xl border shadow-sm flex flex-col justify-between gap-1.5 transition-colors">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span :class="liveEstimasiLabaBersih < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-[#0b7a5c] dark:text-emerald-200'"
                                          class="text-[11px] font-bold">
                                        Estimasi Laba Bersih
                                    </span>
                                    <span :class="liveEstimasiLabaBersih < 0
                                            ? 'bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300'
                                            : 'bg-white/80 dark:bg-[#141719]/70 text-[#0b7a5c] dark:text-emerald-300'"
                                          class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[15px]" x-text="liveEstimasiLabaBersih < 0 ? 'trending_down' : 'savings'"></span>
                                    </span>
                                </div>
                                <div :class="liveEstimasiLabaBersih < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-[#0b7a5c] dark:text-emerald-300'"
                                     class="text-sm sm:text-base font-extrabold tabular-nums leading-tight"
                                     x-text="formatSignedRupiah(liveEstimasiLabaBersih)">
                                </div>
                                <div class="flex items-center gap-1">
                                    <span :class="liveEstimasiLabaBersih < 0
                                            ? 'bg-rose-100 dark:bg-rose-950/80 text-rose-800 dark:text-rose-200 border-rose-300 dark:border-rose-500/50'
                                            : 'bg-white/90 dark:bg-[#141719]/80 text-[#0b7a5c] dark:text-emerald-300 border-emerald-200 dark:border-[#23272a]'"
                                          class="px-1.5 py-0.5 rounded-md border text-[10px] font-bold tabular-nums"
                                          x-text="formatMarginBadge(liveMarginBersihPersen)">
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- C. KOTAK INPUT PENGURANG LABA BERSIH (REAL-TIME + SIMPAN BIAYA KE DB) -->
                        <div class="p-4 rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm space-y-3.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[18px]">tune</span>
                                    </div>
                                    <div>
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-[#f1f5f4]">
                                            Pengurang Laba Bersih (Biaya Pasar &amp; Susut)
                                        </h4>
                                        <p class="text-[11px] text-slate-500 dark:text-[#8e9996]">
                                            Ketik angka di bawah untuk menghitung ulang Estimasi Laba Bersih secara real-time
                                        </p>
                                    </div>
                                </div>

                                <div x-show="costSaveMessage"
                                     x-transition
                                     :class="costSaveError
                                        ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-500/40'
                                        : 'bg-[#eaf7f3] dark:bg-[#22c593]/15 text-[#0b7a5c] dark:text-[#22c593] border-[#bfe6da] dark:border-[#23272a]'"
                                     class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border text-[11px] font-semibold self-start sm:self-center">
                                    <span class="material-symbols-outlined text-[15px]" x-text="costSaveError ? 'error' : 'check_circle'"></span>
                                    <span x-text="costSaveMessage"></span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <!-- Input Biaya Pasar (Rp) -->
                                <div class="sm:col-span-5">
                                    <label for="modal_operational_cost" class="block text-[11px] font-semibold text-slate-700 dark:text-[#f1f5f4] mb-1">
                                        Biaya Pasar — Bensin, Parkir, Plastik (Rp)
                                    </label>
                                    <div class="relative flex items-center">
                                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-[11px] font-semibold text-slate-600 dark:text-[#8e9996] select-none">
                                            Rp
                                        </span>
                                        <input id="modal_operational_cost"
                                               type="number"
                                               min="0"
                                               step="1000"
                                               x-model="costForm.operational_cost"
                                               @input="costSaveMessage = ''"
                                               placeholder="0"
                                               class="w-full h-10 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#CBD5E1] dark:border-[#23272a] pl-11 pr-3 text-xs sm:text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                                    </div>
                                </div>

                                <!-- Input Estimasi Susut (%) -->
                                <div class="sm:col-span-4">
                                    <div class="flex items-center justify-between gap-1 mb-1">
                                        <label for="modal_shrinkage_percent" class="text-[11px] font-semibold text-slate-700 dark:text-[#f1f5f4]">
                                            Estimasi Susut Sayur (%)
                                        </label>
                                        <span class="text-[10px] font-semibold text-amber-700 dark:text-amber-300 tabular-nums"
                                              x-text="'-' + formatRupiah(liveNominalSusut)">
                                        </span>
                                    </div>
                                    <div class="relative flex items-center">
                                        <input id="modal_shrinkage_percent"
                                               type="number"
                                               min="0"
                                               max="100"
                                               step="0.5"
                                               x-model="costForm.shrinkage_percent"
                                               @input="costSaveMessage = ''"
                                               placeholder="0"
                                               class="w-full h-10 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#CBD5E1] dark:border-[#23272a] pl-3.5 pr-9 text-xs sm:text-sm font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] transition-colors" />
                                        <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-500 dark:text-[#8e9996] select-none">
                                            %
                                        </span>
                                    </div>
                                </div>

                                <!-- Tombol Simpan Biaya -->
                                <div class="sm:col-span-3">
                                    <button type="button"
                                            @click="savePurchaseCosts()"
                                            :disabled="isSavingCosts"
                                            class="w-full h-10 px-4 rounded-xl bg-[#0f8a6c] hover:bg-[#0c725a] dark:bg-[#0f8a6c] dark:hover:bg-[#10b981] border border-[#0f8a6c] dark:border-[#23272a] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors disabled:opacity-50 active:scale-[0.98]">
                                        <template x-if="isSavingCosts">
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                </svg>
                                                <span>Menyimpan...</span>
                                            </span>
                                        </template>
                                        <template x-if="!isSavingCosts">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="material-symbols-outlined text-[16px]">save</span>
                                                <span>Simpan Biaya</span>
                                            </span>
                                        </template>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- D. PREVIEW FOTO NOTA (OTOMATIS TAMPIL JIKA NOTA MEMILIKI ARSIP FOTO) -->
                        <div x-show="detailData && detailData.nota && detailData.nota.receipt_url"
                             class="p-4 rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm space-y-3">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-[#0b7a5c] dark:text-[#22c593]">photo_library</span>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-[#f1f5f4]">
                                        Arsip Foto Nota Belanja
                                    </h4>
                                </div>
                                <a :href="detailData?.nota?.receipt_url || '#'"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#eaf7f3] dark:bg-[#22c593]/15 hover:bg-[#d5efe7] dark:hover:bg-[#10b981] border border-[#bfe6da]/80 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-xs font-semibold transition-colors">
                                    <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                                    <span>Buka Ukuran Penuh</span>
                                </a>
                            </div>

                            <div class="rounded-xl overflow-hidden border border-[#d7e0df] dark:border-[#23272a] bg-slate-50 dark:bg-[#1c2023] flex items-center justify-center min-h-[120px] max-h-64 p-2">
                                <img x-show="!detailReceiptLoadError"
                                     :src="detailData?.nota?.receipt_url || ''"
                                     x-on:error="detailReceiptLoadError = true"
                                     alt="Preview Foto Nota Kulakan"
                                     class="max-h-56 w-auto object-contain rounded-lg mx-auto" />
                                <div x-show="detailReceiptLoadError" class="py-6 px-4 text-center text-xs text-slate-500 dark:text-[#8e9996] space-y-1">
                                    <span class="material-symbols-outlined text-2xl text-slate-400 dark:text-[#8e9996]">broken_image</span>
                                    <p>Pratinjau gambar tidak dapat dimuat langsung. Gunakan tombol <strong>Buka Ukuran Penuh</strong> di atas.</p>
                                </div>
                            </div>
                        </div>

                        <!-- E. DAFTAR LENGKAP SEMUA BARANG MASUK (TANPA DIPOTONG) -->
                        <div class="rounded-2xl bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] shadow-sm overflow-hidden">
                            <div class="px-4 py-3.5 sm:px-5 border-b border-[#d7e0df] dark:border-[#23272a] flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/70 dark:bg-[#1c2023]/60">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[19px] text-[#0b7a5c] dark:text-[#22c593]">inventory_2</span>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-[#f1f5f4]">
                                        Daftar Lengkap Barang Masuk
                                    </h4>
                                </div>
                                <span class="text-[11px] font-semibold text-[#0b7a5c] dark:text-[#22c593] tabular-nums"
                                      x-text="'Menampilkan semua ' + (detailData?.items?.length || 0) + ' komoditas'">
                                </span>
                            </div>

                            <!-- Daftar Barang Mobile (Card Stack Lengkap) -->
                            <div class="block md:hidden divide-y divide-[#d7e0df] dark:divide-[#23272a]">
                                <template x-for="item in (detailData?.items || [])" :key="item.id || item.no">
                                    <div class="p-3.5 space-y-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-start gap-2.5 min-w-0">
                                                <span class="w-6 h-6 rounded-lg bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/80 dark:border-[#23272a] text-[#0b7a5c] dark:text-[#22c593] text-[11px] font-bold flex items-center justify-center shrink-0 tabular-nums"
                                                      x-text="item.no">
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-slate-900 dark:text-[#f1f5f4] leading-snug"
                                                         x-text="item.nama_barang">
                                                    </div>
                                                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                                        <span class="text-[10px] text-slate-500 dark:text-[#8e9996]" x-text="item.kategori"></span>
                                                        <template x-if="item.pakai_harga_saran">
                                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-500/40 text-amber-800 dark:text-amber-300 text-[9px] font-semibold">
                                                                Saran +25%
                                                            </span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 text-[11px] font-bold tabular-nums whitespace-nowrap shrink-0"
                                                  x-text="'+' + item.qty_formatted + ' ' + item.satuan">
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-slate-50 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] text-[11px] tabular-nums">
                                            <div>
                                                <span class="text-slate-500 dark:text-[#8e9996] block text-[10px]">Harga Beli / <span x-text="item.satuan"></span></span>
                                                <span class="font-semibold text-slate-800 dark:text-[#f1f5f4]" x-text="formatRupiah(item.harga_beli_satuan)"></span>
                                            </div>
                                            <div>
                                                <span class="text-slate-500 dark:text-[#8e9996] block text-[10px]">Subtotal Modal</span>
                                                <span class="font-bold text-slate-900 dark:text-[#f1f5f4]" x-text="formatRupiah(item.subtotal_modal)"></span>
                                            </div>
                                            <div>
                                                <span class="text-slate-500 dark:text-[#8e9996] block text-[10px]">Harga Jual Rak / <span x-text="item.satuan"></span></span>
                                                <span class="font-semibold text-[#0b7a5c] dark:text-[#22c593]" x-text="formatRupiah(item.harga_jual_satuan)"></span>
                                            </div>
                                            <div>
                                                <span class="text-slate-500 dark:text-[#8e9996] block text-[10px]">Estimasi Omzet</span>
                                                <span class="font-bold text-[#0b7a5c] dark:text-[#22c593]" x-text="formatRupiah(item.estimasi_omzet_item)"></span>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between text-xs tabular-nums px-0.5">
                                            <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996]">Estimasi Laba Kotor Item</span>
                                            <div class="flex items-center gap-1.5">
                                                <span :class="item.estimasi_laba_kotor_item < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'"
                                                      class="font-bold"
                                                      x-text="formatSignedRupiah(item.estimasi_laba_kotor_item)">
                                                </span>
                                                <span :class="item.estimasi_laba_kotor_item < 0
                                                        ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-500/40'
                                                        : 'bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-[#23272a]'"
                                                      class="px-1.5 py-0.5 rounded border text-[10px] font-bold"
                                                      x-text="formatMarginBadge(item.margin_persen_item)">
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Daftar Barang Desktop (Tabel Penuh 8 Kolom) -->
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-[#d7e0df] dark:border-[#23272a] bg-slate-50 dark:bg-[#1c2023] text-[11px] font-semibold text-slate-600 dark:text-[#8e9996]">
                                            <th class="py-2.5 px-3 text-center w-10">No</th>
                                            <th class="py-2.5 px-3">Komoditas</th>
                                            <th class="py-2.5 px-3 whitespace-nowrap">Qty Masuk</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Harga Beli</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Subtotal Modal</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Harga Jual Rak</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Est. Omzet</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Est. Laba Kotor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#d7e0df] dark:divide-[#23272a] tabular-nums">
                                        <template x-for="item in (detailData?.items || [])" :key="item.id || item.no">
                                            <tr class="hover:bg-slate-50/80 dark:hover:bg-[#1c2023]/60 transition-colors">
                                                <td class="py-2.5 px-3 text-center font-semibold text-slate-500 dark:text-[#8e9996]" x-text="item.no"></td>
                                                <td class="py-2.5 px-3">
                                                    <div class="font-semibold text-slate-900 dark:text-[#f1f5f4]" x-text="item.nama_barang"></div>
                                                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                                        <span class="text-[10px] text-slate-500 dark:text-[#8e9996]" x-text="item.kategori"></span>
                                                        <template x-if="item.pakai_harga_saran">
                                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-500/40 text-amber-800 dark:text-amber-300 text-[9px] font-semibold">
                                                                Saran +25%
                                                            </span>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="py-2.5 px-3 whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 border border-emerald-200/80 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 font-semibold text-[11px]"
                                                          x-text="'+' + item.qty_formatted + ' ' + item.satuan">
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right text-slate-700 dark:text-[#f1f5f4] whitespace-nowrap">
                                                    <span x-text="formatRupiah(item.harga_beli_satuan)"></span>
                                                    <span class="text-[10px] text-slate-400 dark:text-[#8e9996]" x-text="'/' + item.satuan"></span>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-semibold text-slate-900 dark:text-[#f1f5f4] whitespace-nowrap"
                                                    x-text="formatRupiah(item.subtotal_modal)">
                                                </td>
                                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                                    <div class="font-semibold text-[#0b7a5c] dark:text-[#22c593]">
                                                        <span x-text="formatRupiah(item.harga_jual_satuan)"></span>
                                                        <span class="text-[10px] opacity-80" x-text="'/' + item.satuan"></span>
                                                    </div>
                                                    <template x-if="item.satuan_eceran_rak && item.satuan_eceran_rak !== item.satuan">
                                                        <div class="text-[10px] text-slate-500 dark:text-[#8e9996]"
                                                             x-text="'(' + formatRupiah(item.harga_jual_eceran_rak) + '/' + item.satuan_eceran_rak + ')'">
                                                        </div>
                                                    </template>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-semibold text-[#0b7a5c] dark:text-[#22c593] whitespace-nowrap"
                                                    x-text="formatRupiah(item.estimasi_omzet_item)">
                                                </td>
                                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                                    <div :class="item.estimasi_laba_kotor_item < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'"
                                                         class="font-bold"
                                                         x-text="formatSignedRupiah(item.estimasi_laba_kotor_item)">
                                                    </div>
                                                    <div :class="item.estimasi_laba_kotor_item < 0 ? 'text-rose-500 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                                         class="text-[10px] font-semibold"
                                                         x-text="formatMarginBadge(item.margin_persen_item)">
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t-2 border-[#CBD5E1] dark:border-[#23272a] bg-[#eaf7f3]/50 dark:bg-[#1c2023] font-bold text-xs tabular-nums">
                                            <td colspan="4" class="py-3 px-3 text-right text-slate-700 dark:text-[#f1f5f4]">
                                                Total Keseluruhan Nota (<span x-text="detailData?.items?.length || 0"></span> Komoditas)
                                            </td>
                                            <td class="py-3 px-3 text-right text-slate-900 dark:text-[#f1f5f4]"
                                                x-text="formatRupiah(detailData?.summary?.total_modal || 0)">
                                            </td>
                                            <td class="py-3 px-3"></td>
                                            <td class="py-3 px-3 text-right text-[#0b7a5c] dark:text-[#22c593]"
                                                x-text="formatRupiah(detailData?.summary?.estimasi_omzet || 0)">
                                            </td>
                                            <td class="py-3 px-3 text-right"
                                                :class="(detailData?.summary?.estimasi_laba_kotor || 0) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-300'"
                                                x-text="formatSignedRupiah(detailData?.summary?.estimasi_laba_kotor || 0)">
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- FOOTER MODAL -->
                <div class="px-4 py-3 sm:px-6 bg-white dark:bg-[#141719] border-t border-[#d7e0df] dark:border-[#23272a] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 shrink-0 pb-safe">
                    <span class="hidden lg:block text-[11px] text-slate-500 dark:text-[#8e9996] truncate flex-1 min-w-0"
                          x-text="detailData?.nota?.notes || 'Proyeksi dihitung berdasarkan harga jual rak terkini'">
                    </span>

                    <div class="w-full sm:w-auto sm:ml-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                        <div x-show="!detailLoading && !detailError && detailData"
                             class="grid grid-cols-2 sm:flex items-center gap-2">
                            <!-- Tombol 1: Cetak PDF -->
                            <a :href="livePdfUrl"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="h-10 px-3.5 rounded-xl bg-[#eaf7f3] hover:bg-[#d5efe7] dark:bg-[#22c593]/15 dark:hover:bg-[#10b981] border border-[#6ee0be] dark:border-[#23272a] text-[#0b7a5c] dark:text-[#9be8cd] text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors active:scale-[0.98] whitespace-nowrap">
                                <span class="material-symbols-outlined text-[17px]">picture_as_pdf</span>
                                <span>Cetak PDF</span>
                            </a>

                            <!-- Tombol 2: Kirim ke WhatsApp -->
                            <a :href="liveWhatsappUrl"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="h-10 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 border border-emerald-600 dark:border-emerald-500 text-white text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-sm transition-colors active:scale-[0.98] whitespace-nowrap">
                                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20.52 3.48A11.82 11.82 0 0 0 12.06 0C5.52 0 .2 5.32.2 11.86c0 2.09.55 4.13 1.59 5.93L0 24l6.38-1.67a11.84 11.84 0 0 0 5.68 1.45h.01c6.54 0 11.86-5.32 11.86-11.86 0-3.17-1.23-6.15-3.41-8.44ZM12.07 21.78h-.01a9.86 9.86 0 0 1-5.03-1.38l-.36-.21-3.79.99 1.01-3.69-.24-.38a9.85 9.85 0 0 1-1.51-5.25c0-5.45 4.44-9.88 9.9-9.88 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.89 6.99c0 5.45-4.44 9.91-9.86 9.91Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
                                </svg>
                                <span>Kirim ke WhatsApp</span>
                            </a>
                        </div>

                        <button type="button"
                                @click="closePurchaseDetail()"
                                class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-[#1c2023] dark:hover:bg-[#23272a] border border-[#d7e0df] dark:border-[#23272a] text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] inline-flex items-center justify-center cursor-pointer transition-colors shrink-0">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        window.purchaseManager = function(initialExtracted, sampleText, ingredientsList, endpoints) {
            return {
                inputTab: 'manual',
                extractedItems: initialExtracted || [],
                rawText: '',
                sampleText: sampleText || '',
                ingredients: ingredientsList || [],
                endpoints: endpoints || {},
                isParsing: false,
                parseMessage: '',
                parseSource: '',

                // State Modal Tambah Barang Baru & Preview Struk
                showAddModal: false,
                addImagePreview: null,
                manualReceiptPreview: null,
                receiptPreviewUrl: null,
                uploadedReceiptPath: '',
                receiptModalOpen: false,
                receiptModalUrl: '',
                receiptModalTitle: 'Nota Belanja Pasar',

                // State Modal Detail Riwayat Belanja Pasar & Proyeksi Keuangan
                detailModalOpen: false,
                detailLoading: false,
                detailError: '',
                activeDetailPurchaseId: null,
                detailData: null,
                detailReceiptLoadError: false,
                costForm: {
                    operational_cost: 0,
                    shrinkage_percent: 0
                },
                isSavingCosts: false,
                costSaveMessage: '',
                costSaveError: false,

                // State untuk Konversi Grosir ke Eceran
                manualIngredientId: ingredientsList && ingredientsList.length > 0 ? ingredientsList[0].id : '',
                manualUnit: ingredientsList && ingredientsList.length > 0 ? ingredientsList[0].unit : 'Kg',
                packType: 'Eceran Langsung',
                packCount: 1,
                packSize: 1,
                manualQty: 1,
                manualTotal: ingredientsList && ingredientsList.length > 0 ? Math.round(ingredientsList[0].cost * 1) : 150000,

                get unitCostPreview() {
                    const qty = parseFloat(this.manualQty) || 0;
                    const total = parseFloat(this.manualTotal) || 0;
                    return qty > 0 ? Math.round(total / qty) : 0;
                },
                get recommendedSellPreview() {
                    const rawSell = this.unitCostPreview * 1.25;
                    return Math.ceil(rawSell / 500) * 500;
                },

                // Kalkulasi Real-Time Pengurang Laba Bersih di dalam Modal Detail
                get liveNominalSusut() {
                    const omzet = Number(this.detailData?.summary?.estimasi_omzet || 0);
                    const pct = Math.max(0, Math.min(100, parseFloat(this.costForm.shrinkage_percent) || 0));
                    return Math.round(omzet * (pct / 100));
                },
                get liveEstimasiLabaBersih() {
                    const labaKotor = Number(this.detailData?.summary?.estimasi_laba_kotor || 0);
                    const opsCost = Math.max(0, parseFloat(this.costForm.operational_cost) || 0);
                    return Math.round(labaKotor - opsCost - this.liveNominalSusut);
                },
                get liveMarginBersihPersen() {
                    const omzet = Number(this.detailData?.summary?.estimasi_omzet || 0);
                    if (omzet <= 0) return 0;
                    return Number(((this.liveEstimasiLabaBersih / omzet) * 100).toFixed(1));
                },

                formatSignedRupiah(val) {
                    const num = Math.round(Number(val || 0));
                    if (num < 0) {
                        return '-Rp ' + Math.abs(num).toLocaleString('id-ID');
                    }
                    return 'Rp ' + num.toLocaleString('id-ID');
                },

                formatMarginBadge(pct) {
                    const num = Number(pct || 0);
                    const sign = num > 0 ? '+' : '';
                    return sign + num.toFixed(1).replace('.', ',') + '% margin';
                },

                buildPurchaseEndpoint(templateKey, purchaseId) {
                    const tpl = this.endpoints && this.endpoints[templateKey] ? String(this.endpoints[templateKey]) : '';
                    return tpl.replace('__PURCHASE_ID__', encodeURIComponent(String(purchaseId)));
                },

                get livePdfUrl() {
                    if (!this.activeDetailPurchaseId) return '#';
                    const base = this.buildPurchaseEndpoint('pdfUrl', this.activeDetailPurchaseId);
                    if (!base) return '#';
                    const opsCost = Math.max(0, parseFloat(this.costForm.operational_cost) || 0);
                    const shrinkPct = Math.max(0, Math.min(100, parseFloat(this.costForm.shrinkage_percent) || 0));
                    const sep = base.includes('?') ? '&' : '?';
                    return base + sep
                        + 'operational_cost=' + encodeURIComponent(String(opsCost))
                        + '&shrinkage_percent=' + encodeURIComponent(String(shrinkPct));
                },

                buildWhatsappMessage() {
                    if (!this.detailData || !this.detailData.nota || !this.detailData.summary) {
                        return '';
                    }
                    const nota = this.detailData.nota;
                    const sum = this.detailData.summary;
                    const items = Array.isArray(this.detailData.items) ? this.detailData.items : [];

                    const opsCost = Math.max(0, parseFloat(this.costForm.operational_cost) || 0);
                    const shrinkPct = Math.max(0, Math.min(100, parseFloat(this.costForm.shrinkage_percent) || 0));
                    const nominalSusut = this.liveNominalSusut;
                    const labaBersih = this.liveEstimasiLabaBersih;

                    const marginKotorNum = Number(sum.margin_kotor_persen || 0);
                    const marginKotorStr = (marginKotorNum > 0 ? '+' : '') + marginKotorNum.toFixed(1).replace('.', ',') + '%';

                    const marginBersihNum = Number(this.liveMarginBersihPersen || 0);
                    const marginBersihStr = (marginBersihNum > 0 ? '+' : '') + marginBersihNum.toFixed(1).replace('.', ',') + '%';

                    const shrinkPctStr = Number(shrinkPct.toFixed(2)).toString().replace('.', ',');

                    const lines = [
                        '*REKAP KULAKAN WARUNG ADHI JAYA*',
                        'Nota: ' + (nota.kode_nota || '-') + (nota.purchase_time ? ' • ' + nota.purchase_time : ''),
                        'Tanggal: ' + (nota.purchase_date || '-'),
                        'Pedagang/Pasar: ' + (nota.supplier_name || '-'),
                        'Total Komoditas: ' + (nota.total_komoditas || items.length) + ' Barang (' + (nota.payment_method || 'Tunai') + ')',
                        '--------------------------------',
                        '*RINGKASAN PROYEKSI KEUANGAN*',
                        '• Total Modal (HPP): ' + this.formatRupiah(sum.total_modal || 0),
                        '• Est. Omzet: ' + this.formatRupiah(sum.estimasi_omzet || 0),
                        '• Est. Laba Kotor: ' + this.formatSignedRupiah(sum.estimasi_laba_kotor || 0) + ' (' + marginKotorStr + ')',
                        '• Biaya Pasar: ' + this.formatRupiah(opsCost),
                        '• Est. Susut (' + shrinkPctStr + '%): ' + this.formatRupiah(nominalSusut),
                        '• *Est. Laba Bersih: ' + this.formatSignedRupiah(labaBersih) + ' (' + marginBersihStr + ')*',
                        '--------------------------------',
                        '*DAFTAR BARANG MASUK (' + items.length + '):*'
                    ];

                    items.forEach((it, idx) => {
                        const no = it.no || (idx + 1);
                        const qtyStr = it.qty_formatted || it.qty || 0;
                        lines.push(no + '. ' + (it.nama_barang || '-') + ' (+' + qtyStr + ' ' + (it.satuan || '') + ') — ' + this.formatRupiah(it.subtotal_modal || 0));
                    });

                    return lines.join('\n');
                },

                get liveWhatsappUrl() {
                    const pesan = this.buildWhatsappMessage();
                    if (!pesan) return '#';
                    return 'https://wa.me/?text=' + encodeURIComponent(pesan);
                },

                async openPurchaseDetail(purchaseId) {
                    if (!purchaseId) return;
                    this.activeDetailPurchaseId = purchaseId;
                    this.detailModalOpen = true;
                    this.detailLoading = true;
                    this.detailError = '';
                    this.detailReceiptLoadError = false;
                    this.costSaveMessage = '';
                    this.costSaveError = false;

                    try {
                        const url = this.buildPurchaseEndpoint('detailUrl', purchaseId);
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch(url, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        });
                        if (!res.ok) {
                            throw new Error('Gagal memuat rincian nota (HTTP ' + res.status + ').');
                        }
                        const payload = await res.json();
                        if (!payload || !payload.success || !payload.data) {
                            throw new Error(payload?.message || 'Data rincian nota tidak ditemukan.');
                        }
                        this.detailData = payload.data;
                        this.costForm.operational_cost = Number(payload.data.summary?.operational_cost || 0);
                        this.costForm.shrinkage_percent = Number(payload.data.summary?.shrinkage_percent || 0);
                    } catch (err) {
                        this.detailError = err?.message || 'Terjadi kesalahan saat mengambil rincian nota.';
                    } finally {
                        this.detailLoading = false;
                    }
                },

                closePurchaseDetail() {
                    this.detailModalOpen = false;
                    this.costSaveMessage = '';
                    this.costSaveError = false;
                },

                async savePurchaseCosts() {
                    if (!this.activeDetailPurchaseId || this.isSavingCosts) return;
                    this.isSavingCosts = true;
                    this.costSaveMessage = '';
                    this.costSaveError = false;

                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                    const opsCost = Math.max(0, parseFloat(this.costForm.operational_cost) || 0);
                    const shrinkPct = Math.max(0, Math.min(100, parseFloat(this.costForm.shrinkage_percent) || 0));

                    try {
                        const url = this.buildPurchaseEndpoint('costsUrl', this.activeDetailPurchaseId);
                        const res = await fetch(url, {
                            method: 'PATCH',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                operational_cost: opsCost,
                                shrinkage_percent: shrinkPct
                            })
                        });
                        const payload = await res.json();
                        if (!res.ok || !payload || !payload.success) {
                            throw new Error(payload?.message || 'Gagal menyimpan biaya pasar.');
                        }
                        if (payload.data) {
                            this.detailData = payload.data;
                            this.costForm.operational_cost = Number(payload.data.summary?.operational_cost ?? opsCost);
                            this.costForm.shrinkage_percent = Number(payload.data.summary?.shrinkage_percent ?? shrinkPct);
                        }
                        this.costSaveError = false;
                        this.costSaveMessage = payload.message || 'Biaya tersimpan!';
                    } catch (err) {
                        this.costSaveError = true;
                        this.costSaveMessage = err?.message || 'Gagal menyimpan biaya.';
                    } finally {
                        this.isSavingCosts = false;
                    }
                },

                previewManualReceipt(event) {
                    const file = event.target.files && event.target.files[0];
                    if (file) {
                        this.manualReceiptPreview = URL.createObjectURL(file);
                    }
                },

                previewAddImage(event) {
                    const file = event.target.files && event.target.files[0];
                    if (file) {
                        this.addImagePreview = URL.createObjectURL(file);
                    }
                },

                openReceiptPreview(url, title) {
                    this.receiptModalUrl = url;
                    this.receiptModalTitle = title || 'Bukti Nota Belanja Pasar';
                    this.receiptModalOpen = true;
                },

                isBulkBaseUnit() {
                    const unit = String(this.manualUnit || '').trim().toLowerCase();
                    return ['dus', 'karung', 'peti'].includes(unit);
                },

                onManualIngredientChange() {
                    const found = this.ingredients.find(i => String(i.id) === String(this.manualIngredientId));
                    if (found) {
                        this.manualUnit = found.unit || 'Kg';
                        if (this.isBulkBaseUnit()) {
                            this.packSize = 1;
                        }
                        this.recalcConversion();
                        if (found.cost > 0) {
                            this.manualTotal = Math.round(this.manualQty * found.cost);
                        }
                    }
                },

                applyPackPreset(type, size) {
                    this.packType = type;
                    this.packSize = this.isBulkBaseUnit() ? 1 : size;
                    if (size > 1) {
                        this.packCount = 1;
                    }
                    this.recalcConversion();
                },

                recalcConversion() {
                    if (this.isBulkBaseUnit()) {
                        this.packSize = 1;
                    }
                    const count = parseFloat(this.packCount) || 0;
                    const size = parseFloat(this.packSize) || 1;
                    this.manualQty = +(count * size).toFixed(2);
                    const found = this.ingredients.find(i => String(i.id) === String(this.manualIngredientId));
                    if (found && found.cost > 0) {
                        this.manualTotal = Math.round(this.manualQty * found.cost);
                    }
                },

                formatRupiah(val) {
                    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                },

                fillSampleText() {
                    this.rawText = this.sampleText;
                },

                addEmptyRow() {
                    const defaultId = this.ingredients.length > 0 ? this.ingredients[0].id : 1;
                    this.extractedItems.push({
                        ingredient_id: defaultId,
                        quantity: 5,
                        subtotal: 75000
                    });
                },

                removeRow(idx) {
                    this.extractedItems.splice(idx, 1);
                },

                async parseTextNote() {
                    if (!this.rawText || this.rawText.trim().length < 3) return;
                    this.isParsing = true;
                    try {
                        const res = await fetch(@js(route('purchases.parse')), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                            },
                            body: JSON.stringify({ note_text: this.rawText })
                        });
                        const data = await res.json();
                        if (data && Array.isArray(data.items)) {
                            this.extractedItems = data.items;
                        }
                        if (data && data.message) {
                            this.parseMessage = data.message;
                        }
                        if (data && data.source) {
                            this.parseSource = data.source;
                        }
                    } catch (e) {
                        this.parseMessage = 'Gagal memproses catatan. Menggunakan data lokal.';
                    } finally {
                        this.isParsing = false;
                    }
                },

                async uploadReceiptImage(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    this.receiptPreviewUrl = URL.createObjectURL(file);
                    this.isParsing = true;
                    this.parseMessage = 'Sedang memindai foto struk pasar dengan AI...';
                    const formData = new FormData();
                    formData.append('receipt', file);
                    try {
                        const res = await fetch(@js(route('purchases.parse')), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                            },
                            body: formData
                        });
                        const data = await res.json();
                        if (data && Array.isArray(data.items)) {
                            this.extractedItems = data.items;
                        }
                        if (data && data.receipt_path) {
                            this.uploadedReceiptPath = data.receipt_path;
                        }
                        if (data && data.receipt_url) {
                            this.receiptPreviewUrl = data.receipt_url;
                        }
                        if (data && data.message) {
                            this.parseMessage = data.message;
                        }
                        if (data && data.source) {
                            this.parseSource = data.source;
                        }
                    } catch (e) {
                        this.parseMessage = 'Gagal memindai foto struk pasar.';
                    } finally {
                        this.isParsing = false;
                    }
                }
            };
        };

        document.addEventListener('alpine:init', () => {
            Alpine.data('purchaseManager', window.purchaseManager);
        });
    </script>
</x-app-layout>
