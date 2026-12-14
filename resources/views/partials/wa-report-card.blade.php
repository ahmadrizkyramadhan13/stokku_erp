@php
    $user = Auth::user();
    $isOwner = $user ? $user->isOwner() : false;
    $waCardData = $waCard ?? [];
    $waPhone = (string) ($waCardData['phone'] ?? \App\Models\Setting::ownerWhatsapp());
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
        savedPhone: @js($waPhone),
        canEdit: @js($isOwner),
        saving: false,
        notice: '',
        noticeType: 'success',
        messageText: @js($waDefaultText),
        copied: false,
        showPreview: false,
        get waLink() {
            if (!this.savedPhone) return '#';
            return 'https://wa.me/' + this.savedPhone + '?text=' + encodeURIComponent(this.messageText);
        },
        flash(msg, type) {
            this.notice = msg; this.noticeType = type;
            clearTimeout(this._t); this._t = setTimeout(() => this.notice = '', 4500);
        },
        async savePhone() {
            if (this.saving) return;
            this.saving = true;
            try {
                const res = await fetch(@js(route('settings.owner_whatsapp')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                    body: JSON.stringify({ whatsapp_number: this.phone })
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    this.savedPhone = data.phone; this.phone = data.phone;
                    this.flash(data.message, 'success');
                } else {
                    const errs = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                    this.flash(data.message || errs || 'Gagal menyimpan nomor WhatsApp.', 'error');
                }
            } catch (e) {
                this.flash('Gagal terhubung ke server. Coba lagi.', 'error');
            } finally { this.saving = false; }
        },
        guardSend(ev) {
            if (!this.savedPhone) {
                ev.preventDefault();
                this.flash('Nomor WhatsApp Owner belum diatur. Isi lalu klik Simpan terlebih dahulu.', 'warn');
            }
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
    class="bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:shadow-none flex flex-col gap-4">

    <!-- Top Header & Nomor Tujuan WA -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-[#eaf7f3] dark:bg-[#22c593]/15 border border-[#bfe6da]/70 dark:border-[#23272a] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px] text-[#0b7a5c] dark:text-[#22c593]">chat</span>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                    <span class="px-2 py-0.5 rounded-md bg-[#eaf7f3] dark:bg-[#22c593]/15 text-[#0b7a5c] dark:text-[#22c593] border border-[#bfe6da]/80 dark:border-[#23272a] text-[11px] font-semibold inline-flex items-center gap-1.5 tabular-nums">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0f8a6c] dark:bg-[#22c593]"></span>
                        <span>Rekap Tutup Warung 23:00 WIB</span>
                    </span>
                    <span class="text-xs text-slate-500 dark:text-[#8e9996] tabular-nums">
                        {{ $waDateLabel }} &bull; {{ $waTimeLabel }} WIB
                    </span>
                </div>
                <h2 class="text-sm sm:text-base font-semibold tracking-tight text-slate-900 dark:text-[#f1f5f4]">
                    Laporan Tutup Warung &amp; Daftar Belanja ke WhatsApp Owner
                </h2>
                <p class="text-xs text-slate-600 dark:text-[#8e9996] leading-relaxed max-w-2xl mt-0.5">
                    Rekap otomatis kondisi rak malam ini, barang prioritas belanja esok pagi, pengingat <strong class="font-semibold text-slate-800 dark:text-[#f1f5f4]">Sisa Kemarin (Jual Duluan)</strong>, serta ringkasan kas warung
                </p>
            </div>
        </div>

        <!-- Nomor Tujuan WA -->
        <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-xl p-3 flex flex-col gap-1.5 sm:min-w-[260px]">
            <label class="text-[11px] font-semibold text-slate-700 dark:text-[#f1f5f4] flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px] text-[#0b7a5c] dark:text-[#22c593]">call</span>
                    <span>Nomor WhatsApp Owner</span>
                </span>
                <span x-show="savedPhone" style="display:none" class="px-1.5 py-0.5 rounded-md bg-emerald-50 dark:bg-[#22c593]/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-[#23272a] text-[10px] font-semibold tabular-nums" x-text="'+' + savedPhone"></span>
                <span x-show="!savedPhone" class="px-1.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-700/40 text-[10px] font-semibold">Belum diatur</span>
            </label>
            <div class="flex items-center gap-2">
                <input type="text"
                       inputmode="tel"
                       x-model="phone"
                       :readonly="!canEdit"
                       @keydown.enter.prevent="canEdit && savePhone()"
                       class="flex-1 min-w-0 w-full h-9 bg-white dark:bg-[#141719] border border-[#CBD5E1] dark:border-[#23272a] rounded-lg px-3 text-xs font-semibold text-slate-900 dark:text-[#f1f5f4] placeholder:text-slate-400 dark:placeholder:text-[#8e9996] focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c] tabular-nums transition-colors"
                       placeholder="Contoh: 081234567890 atau 6281234567890" />
                <button type="button" x-show="canEdit" @click="savePhone()" :disabled="saving"
                        class="h-9 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors disabled:opacity-60 cursor-pointer">
                    <span x-show="!saving" class="material-symbols-outlined text-[16px]">check</span>
                    <svg x-show="saving" style="display:none" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span x-text="saving ? 'Menyimpan' : 'Simpan'">Simpan</span>
                </button>
            </div>
            <p x-show="notice" x-transition style="display:none" x-text="notice"
               :class="noticeType === 'success' ? 'text-emerald-700 dark:text-emerald-300' : (noticeType === 'warn' ? 'text-amber-700 dark:text-amber-300' : 'text-rose-600 dark:text-rose-400')"
               class="text-[11px] font-medium leading-snug"></p>
        </div>
    </div>

    <!-- 4 Kotak Ringkasan Ringan & Berkontras Jelas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @if($isOwner)
            <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Omzet Hari Ini</span>
                <span class="text-sm sm:text-base font-semibold text-slate-900 dark:text-[#f1f5f4] tabular-nums mt-0.5 block">
                    Rp {{ number_format($waRevenue, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8e9996] tabular-nums">Belanja: Rp {{ number_format($waPurchases, 0, ',', '.') }}</span>
            </div>

            <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Untung Bersih</span>
                <span class="text-sm sm:text-base font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums mt-0.5 block">
                    Rp {{ number_format($waProfit, 0, ',', '.') }}
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8e9996] tabular-nums">Beban ops: Rp {{ number_format($waExpenses, 0, ',', '.') }}</span>
            </div>
        @else
            <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Stok Habis</span>
                <span class="text-sm sm:text-base font-semibold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5 block">
                    {{ $waCardData['habis_count'] ?? 0 }} Barang
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">Wajib dibeli subuh</span>
            </div>

            <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
                <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Stok Menipis</span>
                <span class="text-sm sm:text-base font-semibold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5 block">
                    {{ $waCardData['menipis_count'] ?? 0 }} Barang
                </span>
                <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">Di bawah batas aman</span>
            </div>
        @endif

        <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
            <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Wajib Kulakan</span>
            <span class="text-sm sm:text-base font-semibold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5 block">
                {{ $waCriticalCount }} Barang
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">Stok habis &amp; menipis</span>
        </div>

        <div class="bg-slate-50/80 dark:bg-[#1c2023] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3">
            <span class="text-[11px] font-medium text-slate-500 dark:text-[#8e9996] block">Sisa Kemarin (Jual Duluan)</span>
            <span class="text-sm sm:text-base font-semibold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5 block">
                {{ $waFifoCount }} Komoditas
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8e9996] tabular-nums">
                @if($isOwner)
                    Nilai aset: Rp {{ number_format($waAssetValue, 0, ',', '.') }}
                @else
                    Prioritas rak depan
                @endif
            </span>
        </div>
    </div>

    <!-- Action Bar (Tombol WA Tetap #25D366 Tanpa Colored Glow) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3.5 border-t border-[#d7e0df] dark:border-[#23272a]">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="showPreview = !showPreview"
                    class="h-10 px-3.5 rounded-xl bg-slate-50 dark:bg-[#1c2023] hover:bg-slate-100 dark:hover:bg-[#23272a] text-slate-700 dark:text-[#f1f5f4] text-xs font-semibold border border-[#CBD5E1] dark:border-[#23272a] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-slate-500 dark:text-[#8e9996]" x-text="showPreview ? 'visibility_off' : 'visibility'">visibility</span>
                <span x-text="showPreview ? 'Tutup Isi Pesan WA' : 'Lihat / Edit Isi Pesan WA'">Lihat / Edit Isi Pesan WA</span>
            </button>

            <button type="button"
                    @click="copyMessage()"
                    :class="copied ? 'border-emerald-300 dark:border-[#23272a] text-emerald-700 dark:text-emerald-300 bg-emerald-50/70 dark:bg-[#22c593]/15' : 'border-[#CBD5E1] dark:border-[#23272a] text-slate-700 dark:text-[#f1f5f4] bg-slate-50 dark:bg-[#1c2023] hover:bg-slate-100 dark:hover:bg-[#23272a]'"
                    class="h-10 px-3.5 rounded-xl text-xs font-semibold border inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]" :class="copied ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-[#8e9996]'" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                <span x-text="copied ? 'Teks Disalin' : 'Salin Teks WA'">Salin Teks WA</span>
            </button>
        </div>

        <a :href="waLink"
           @click="guardSend($event)"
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
    <div x-show="showPreview" x-transition style="display: none;" class="bg-slate-50 dark:bg-[#1c2023] rounded-lg p-3.5 border border-[#d7e0df] dark:border-[#23272a]">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-slate-700 dark:text-[#f1f5f4] flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[15px] text-slate-500 dark:text-[#8e9996]">edit_note</span>
                <span>Pratinjau Pesan WhatsApp (dapat diedit sebelum dikirim)</span>
            </span>
            <span class="text-[11px] text-slate-500 dark:text-[#8e9996]">Format tebal: *teks*</span>
        </div>
        <textarea x-model="messageText"
                  rows="10"
                  class="w-full bg-white dark:bg-[#141719] border border-[#d7e0df] dark:border-[#23272a] rounded-lg p-3 text-xs font-mono text-slate-800 dark:text-[#f1f5f4] leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#0f8a6c]/25 focus:border-[#0f8a6c]"></textarea>
    </div>
</section>
