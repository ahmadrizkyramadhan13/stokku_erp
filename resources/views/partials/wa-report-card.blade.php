@php
    $user = Auth::user();
    $isOwner = $user ? $user->isOwner() : false;
    $waCardData = $waCard ?? [];
    $waPhone = $waCardData['phone'] ?? '6281234567890';
    $waDisplayPhone = $waCardData['display_phone'] ?? '0812-3456-7890';
    $waDateLabel = $waCardData['date_label'] ?? now()->translatedFormat('d F Y');
    $waTimeLabel = $waCardData['time_label'] ?? now()->format('H:i');
    $waRevenue = (float) ($waCardData['today_revenue'] ?? 0);
    $waExpenses = (float) ($waCardData['today_expenses'] ?? 0);
    $waPurchases = (float) ($waCardData['today_purchases'] ?? 0);
    $waProfit = (float) ($waCardData['today_net_profit'] ?? 0);
    $waAssetValue = (float) ($fifoAssetValue ?? $waCardData['fifo_asset_value'] ?? $waCardData['total_asset_value'] ?? 0);
    $waCriticalCount = (int) ($waCardData['critical_count'] ?? (($waCardData['habis_count'] ?? 0) + ($waCardData['menipis_count'] ?? 0)));
    $waFifoCount = (int) ($waCardData['fifo_count'] ?? 0);
    $waTopSaw = $waCardData['top_saw'] ?? collect();
    $waFifoItems = $waCardData['fifo_items'] ?? collect();
    $waDefaultText = $waCardData['message'] ?? $waCardData['wa_text'] ?? "*LAPORAN TUTUP WARUNG - ADHI JAYA*\nWarung Sembako & Sayur Adhi Jaya";
    $cardId = 'wa_card_' . ($variant ?? 'default');
@endphp

<section x-data="{
        phone: @js($waPhone),
        messageText: @js($waDefaultText),
        copied: false,
        showPreview: false,
        get waLink() {
            const cleaned = String(this.phone || '6281234567890').replace(/[^0-9]/g, '');
            const normalized = cleaned.startsWith('0') ? ('62' + cleaned.slice(1)) : cleaned;
            return 'https://wa.me/' + normalized + '?text=' + encodeURIComponent(this.messageText);
        },
        copyMessage() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(this.messageText);
                this.copied = true;
                setTimeout(() => this.copied = false, 2200);
            }
        }
    }"
    id="{{ $cardId }}"
    class="bg-white dark:bg-[#121617] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col gap-4">

    <!-- Top Header & Nomor Tujuan WA -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-[#0B3B35] border border-teal-200/70 dark:border-[#165E54] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px] text-[#0F766E] dark:text-teal-300">chat</span>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                    <span class="px-2 py-0.5 rounded-md bg-teal-50 dark:bg-[#0B3B35] text-[#0F766E] dark:text-teal-300 border border-teal-200/80 dark:border-[#165E54] text-[11px] font-semibold inline-flex items-center gap-1.5 tabular-nums">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0F766E] dark:bg-teal-400"></span>
                        <span>Rekap Tutup Warung 23:00 WIB</span>
                    </span>
                    <span class="text-xs text-slate-500 dark:text-[#8E989E] tabular-nums">
                        {{ $waDateLabel }} &bull; {{ $waTimeLabel }} WIB
                    </span>
                </div>
                <h2 class="text-sm sm:text-base font-semibold tracking-tight text-slate-900 dark:text-[#ECEEEF]">
                    Laporan Tutup Warung &amp; Daftar Belanja ke WhatsApp Owner
                </h2>
                <p class="text-xs text-slate-600 dark:text-[#8E989E] leading-relaxed max-w-2xl mt-0.5">
                    Rekap otomatis kondisi rak malam ini, barang prioritas belanja esok pagi, pengingat <strong class="font-semibold text-slate-800 dark:text-[#ECEEEF]">Sisa Kemarin (Jual Duluan)</strong>, serta ringkasan kas warung
                </p>
            </div>
        </div>

        <!-- Nomor Tujuan WA -->
        <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-xl p-3 flex flex-col gap-1.5 sm:min-w-[260px]">
            <label class="text-[11px] font-semibold text-slate-700 dark:text-[#ECEEEF] flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px] text-[#0F766E] dark:text-teal-400">call</span>
                    <span>Nomor WhatsApp Owner</span>
                </span>
                <span class="text-[10px] font-medium text-slate-500 dark:text-[#8E989E] tabular-nums">{{ $waDisplayPhone }}</span>
            </label>
            <input type="text"
                   x-model="phone"
                   class="w-full h-9 bg-white dark:bg-[#121617] border border-[#CBD5E1] dark:border-[#262D30] rounded-lg px-3 text-xs font-semibold text-slate-900 dark:text-[#ECEEEF] placeholder:text-slate-400 dark:placeholder:text-[#8E989E] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E] tabular-nums transition-colors"
                   placeholder="6281234567890" />
        </div>
    </div>

    <!-- 4 Kotak Ringkasan Ringan & Berkontras Jelas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @if($isOwner)
            <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Omzet Hari Ini</span>
                <span class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#ECEEEF] tabular-nums mt-0.5 block">
                    Rp {{ number_format($waRevenue, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8E989E] tabular-nums">Belanja: Rp {{ number_format($waPurchases, 0, ',', '.') }}</span>
            </div>

            <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Untung Bersih</span>
                <span class="text-sm sm:text-base font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums mt-0.5 block">
                    Rp {{ number_format($waProfit, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8E989E] tabular-nums">Beban ops: Rp {{ number_format($waExpenses, 0, ',', '.') }}</span>
            </div>
        @else
            <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Stok Habis</span>
                <span class="text-sm sm:text-base font-semibold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5 block">
                    {{ $waCardData['habis_count'] ?? 0 }} Barang
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8E989E]">Wajib dibeli subuh</span>
            </div>

            <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Stok Menipis</span>
                <span class="text-sm sm:text-base font-semibold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5 block">
                    {{ $waCardData['menipis_count'] ?? 0 }} Barang
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8E989E]">Di bawah batas aman</span>
            </div>
        @endif

        <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
            <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Wajib Kulakan</span>
            <span class="text-sm sm:text-base font-semibold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5 block">
                {{ $waCriticalCount }} Barang
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8E989E]">Stok habis &amp; menipis</span>
        </div>

        <div class="bg-slate-50/80 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3">
            <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E] block">Sisa Kemarin (Jual Duluan)</span>
            <span class="text-sm sm:text-base font-semibold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5 block">
                {{ $waFifoCount }} Komoditas
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8E989E] tabular-nums">
                @if($isOwner)
                    Nilai aset: Rp {{ number_format($waAssetValue, 0, ',', '.') }}
                @else
                    Prioritas rak depan
                @endif
            </span>
        </div>
    </div>

    <!-- Action Bar (Tombol WA Tetap #25D366 Tanpa Colored Glow) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3.5 border-t border-[#E2E8F0] dark:border-[#262D30]">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="showPreview = !showPreview"
                    class="h-10 px-3.5 rounded-xl bg-slate-50 dark:bg-[#1A1F21] hover:bg-slate-100 dark:hover:bg-[#22282B] text-slate-700 dark:text-[#ECEEEF] text-xs font-semibold border border-[#CBD5E1] dark:border-[#262D30] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-[#8E989E]" x-text="showPreview ? 'visibility_off' : 'visibility'">visibility</span>
                <span x-text="showPreview ? 'Tutup Isi Pesan WA' : 'Lihat / Edit Isi Pesan WA'">Lihat / Edit Isi Pesan WA</span>
            </button>

            <button type="button"
                    @click="copyMessage()"
                    :class="copied ? 'border-emerald-300 dark:border-[#165E54] text-emerald-700 dark:text-emerald-300 bg-emerald-50/70 dark:bg-[#0B3B35]/50' : 'border-[#CBD5E1] dark:border-[#262D30] text-slate-700 dark:text-[#ECEEEF] bg-slate-50 dark:bg-[#1A1F21] hover:bg-slate-100 dark:hover:bg-[#22282B]'"
                    class="h-10 px-3.5 rounded-xl text-xs font-semibold border inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]" :class="copied ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-[#8E989E]'" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                <span x-text="copied ? 'Teks Disalin' : 'Salin Teks WA'">Salin Teks WA</span>
            </button>
        </div>

        <a :href="waLink"
           target="_blank"
           rel="noopener"
           class="h-10 px-5 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition-colors active:scale-[0.98]">
            <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.76.459 3.477 1.332 4.992L2 22l5.188-1.361a9.932 9.932 0 0 0 4.843 1.258h.004c5.515 0 9.965-4.452 9.965-9.968A9.908 9.908 0 0 0 19.08 4.92 9.905 9.905 0 0 0 12.031 2Zm5.82 14.127c-.246.693-1.432 1.326-1.988 1.41-.508.076-1.152.108-1.858-.116-.428-.136-.978-.317-1.682-.621-2.96-1.278-4.893-4.259-5.041-4.456-.147-.197-1.203-1.601-1.203-3.054 0-1.453.762-2.167 1.032-2.463.271-.296.59-.37.787-.37.197 0 .394.002.566.01.182.009.425-.069.665.508.246.591.836 2.044.91 2.192.074.148.123.32.025.517-.099.197-.148.32-.296.493-.147.172-.31.385-.443.517-.148.148-.302.308-.13.604.173.295.765 1.262 1.643 2.045 1.129 1.007 2.081 1.319 2.376 1.467.296.148.468.123.641-.074.172-.197.739-.862.936-1.158.197-.295.394-.246.665-.148.271.099 1.724.813 2.02.961.295.148.492.222.566.345.074.123.074.714-.171 1.407Z"/>
            </svg>
            <span>Kirim Rincian Stok &amp; Daftar Belanja ke WA Owner</span>
        </a>
    </div>

    <!-- Editable Message Preview Box -->
    <div x-show="showPreview" x-transition style="display: none;" class="bg-slate-50 dark:bg-[#1A1F21] rounded-lg p-3.5 border border-[#E2E8F0] dark:border-[#262D30]">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-700 dark:text-[#ECEEEF] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[15px] text-slate-500 dark:text-[#8E989E]">edit_note</span>
                <span>Pratinjau Pesan WhatsApp (dapat diedit sebelum dikirim)</span>
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8E989E]">Format tebal: *teks*</span>
        </div>
        <textarea x-model="messageText"
                  rows="10"
                  class="w-full bg-white dark:bg-[#121617] border border-[#E2E8F0] dark:border-[#262D30] rounded-lg p-3 text-xs font-mono text-slate-800 dark:text-[#ECEEEF] leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#0F766E]/30 focus:border-[#0F766E]"></textarea>
    </div>
</section>
