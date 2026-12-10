{{-- Bottom Sheet / Modal Asisten AI Falah --}}
<div x-data="falahAiChat()"
     @toggle-falah-ai.window="isOpen = !isOpen"
     class="relative z-50">

    {{-- Backdrop Gelap Halus Saat Modal Falah Dibuka --}}
    <div x-show="isOpen"
         x-cloak
         style="display: none;"
         @click="isOpen = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/60 backdrop-blur-xs z-40"></div>

    {{-- BOTTOM SHEET / MODAL ASISTEN AI FALAH --}}
    <div x-show="isOpen"
         x-cloak
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-6 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-6 sm:scale-95"
         class="fixed bottom-0 sm:bottom-6 right-0 sm:right-6 left-0 sm:left-auto z-50 w-full sm:w-[430px] max-h-[90vh] bg-white dark:bg-[#121617] rounded-t-3xl sm:rounded-3xl shadow-[0_18px_48px_rgba(15,23,42,0.18)] dark:shadow-[0_24px_60px_rgba(0,0,0,0.75)] border border-[#E2E8F0] dark:border-[#262D30] flex flex-col overflow-hidden">

        {{-- HEADER HIJAU LEGA & PROPORSIONAL ASISTEN AI FALAH --}}
        <div class="bg-gradient-to-br from-[#0D9488] to-[#0F766E] dark:from-[#0D463F] dark:to-[#0B3B35] text-white px-5 pt-5 pb-5 sm:px-6 sm:py-5 relative overflow-hidden shrink-0 border-b border-[#0F766E]/30 dark:border-[#165E54]">
            {{-- Dekorasi Cahaya Halus --}}
            <div class="pointer-events-none absolute -top-12 -right-12 w-44 h-44 rounded-full bg-white/10 dark:bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-16 -left-12 w-40 h-40 rounded-full bg-white/8 dark:bg-white/5 blur-2xl"></div>

            {{-- Tombol Reset & Tutup di Kanan Atas --}}
            <div class="absolute top-3.5 right-3.5 z-20 flex items-center gap-1.5">
                <button type="button"
                        @click="resetChat()"
                        title="Ulangi Percakapan"
                        aria-label="Ulangi Percakapan"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-md border border-white/25 flex items-center justify-center text-white transition active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                </button>
                <button type="button"
                        @click="isOpen = false"
                        title="Tutup AI Falah"
                        aria-label="Tutup AI Falah"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-md border border-white/25 flex items-center justify-center text-white transition active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Layout 2 Kolom: Maskot HD Melambaikan Tangan Kanan + Balon "Halo!" (Kiri) & Identitas AI Falah (Kanan) --}}
            <div class="relative z-10 grid grid-cols-12 items-center gap-3 sm:gap-4 pt-1">
                {{-- Kolom Kiri (5 Kolom): Maskot Falah HD dengan Animasi Lambaian Tangan Kanan Saat Panel Dibuka --}}
                <div class="col-span-5 flex items-center justify-center">
                    <div class="relative w-32 h-28 sm:w-36 sm:h-32 flex items-center justify-center">
                        {{-- Bayangan Halus di Bawah Maskot --}}
                        <div :class="isOpen ? 'falah-ground-shadow' : ''"
                             class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-16 h-2.5 rounded-full bg-teal-950/40 blur-[2px]"></div>

                        {{-- Maskot Falah SVG Hybrid HD: Tangan Kiri Rileks di Bawah + Tangan Kanan Melambai Ceria dari Poros Bahu --}}
                        <svg viewBox="0 0 512 512"
                             role="img"
                             aria-label="Maskot AI Falah Melambaikan Tangan"
                             class="relative z-10 w-28 h-28 sm:w-32 sm:h-32 select-none overflow-visible drop-shadow-[0_8px_14px_rgba(4,47,46,0.30)]">
                            <defs>
                                {{-- Clip-path menjaga seluruh badan toples, tutup, wajah HD, dan lengan kiri rileks tetap utuh sambil menyembunyikan lengan kanan statis lama --}}
                                <clipPath id="falahBodyLeftArmClip">
                                    <path d="M 0 0 L 410 0 L 410 388 A 60 60 0 0 1 350 448 L 350 512 L 0 512 Z" />
                                </clipPath>
                                <linearGradient id="falahWaveArmTubeGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#10804B" />
                                    <stop offset="55%" stop-color="#1F9E5C" />
                                    <stop offset="100%" stop-color="#29AC66" />
                                </linearGradient>
                                <radialGradient id="falahWaveHandGrad" cx="38%" cy="35%" r="65%">
                                    <stop offset="0%" stop-color="#36C176" />
                                    <stop offset="65%" stop-color="#25A661" />
                                    <stop offset="100%" stop-color="#127E4A" />
                                </radialGradient>
                            </defs>

                            <g :class="isOpen ? 'falah-body-subtle' : ''">
                                {{-- Elemen Lengan Kanan Terpisah: Terangkat ke Atas & Melambai Mulus dari Poros Bahu Kanan (400, 322) --}}
                                <g :class="isOpen ? 'falah-right-arm-wave' : ''">
                                    {{-- Lapisan Bayangan Lengan --}}
                                    <path d="M 392 326 C 436 320, 466 280, 468 222"
                                          fill="none"
                                          stroke="#10804B"
                                          stroke-width="31"
                                          stroke-linecap="round" />
                                    {{-- Lapisan Highlight Lengan Hijau Segar --}}
                                    <path d="M 392 323 C 433 317, 462 278, 465 222"
                                          fill="none"
                                          stroke="url(#falahWaveArmTubeGrad)"
                                          stroke-width="23"
                                          stroke-linecap="round" />
                                    {{-- Telapak Tangan Bulat 3D Melambai --}}
                                    <circle cx="467" cy="215" r="25" fill="#127E4A" />
                                    <circle cx="464" cy="213" r="21.5" fill="url(#falahWaveHandGrad)" />
                                </g>

                                {{-- Badan Maskot Falah HD & Tangan Kiri Rileks di Bawah --}}
                                <image href="{{ asset('images/falah-mascot.png') }}"
                                       width="512"
                                       height="512"
                                       clip-path="url(#falahBodyLeftArmClip)" />
                            </g>
                        </svg>

                        {{-- Balon Sapaan "Halo!" --}}
                        <div :class="isOpen ? 'falah-hello-bubble' : ''"
                             class="absolute -top-1 -right-2 sm:-right-1 z-20 select-none pointer-events-none drop-shadow-md">
                            <div class="relative bg-white text-[#0F766E] border-2 border-teal-200 rounded-2xl px-2.5 py-0.5 text-[11px] sm:text-xs font-extrabold leading-tight">
                                Halo!
                                <svg class="absolute -bottom-[7px] left-2.5 w-3 h-2" viewBox="0 0 12 8" fill="none" aria-hidden="true">
                                    <path d="M1 0 L4 7 L9 0 Z" fill="#FFFFFF"/>
                                    <path d="M1 0 L4 7 L9 0" stroke="#99F6E4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan (7 Kolom): Badge Pill AI Falah, Judul AI Falah, Subjudul --}}
                <div class="col-span-7 flex flex-col items-start justify-center pr-2 sm:pr-4 pt-2 sm:pt-1 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-[#0F766E] text-[10px] font-extrabold tracking-wider uppercase shadow-sm mb-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        AI Falah
                    </span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-none">
                        AI Falah
                    </h3>
                    <p class="text-xs text-teal-50/95 font-medium leading-snug mt-1.5">
                        Asisten Cerdas Warung Adhi Jaya
                    </p>
                </div>
            </div>
        </div>

        {{-- AREA PESAN PERCAKAPAN (Otomatis meluas saat rekomendasi sekali pakai disembunyikan) --}}
        <div id="chatMessagesContainer"
             :class="showSuggestions ? 'min-h-[205px] max-h-[280px] sm:max-h-[310px]' : 'min-h-[285px] max-h-[54vh] sm:max-h-[430px]'"
             class="flex-1 overflow-y-auto p-4 space-y-3 bg-[#EEF2F6] dark:bg-[#0B0E0F] transition-[max-height] duration-200">
            <template x-for="(msg, index) in messages" :key="index">
                <div :class="msg.sender === 'user' ? 'flex justify-end' : 'flex justify-start items-start gap-2.5'">
                    {{-- Avatar Kecil Maskot Falah HD di Samping Balon Pesan AI --}}
                    <template x-if="msg.sender === 'bot'">
                        <div class="w-8 h-8 rounded-2xl bg-gradient-to-tr from-[#0F766E] to-[#0D9488] dark:from-[#0B3B35] dark:to-[#0D463F] flex items-center justify-center shrink-0 mt-0.5 border border-[#0F766E]/30 dark:border-[#165E54] p-1 overflow-hidden">
                            <img src="{{ asset('images/falah-mascot.png') }}"
                                 alt="AI Falah"
                                 class="w-full h-full object-contain select-none" />
                        </div>
                    </template>

                    <div :class="msg.sender === 'user'
                            ? 'bg-[#0F766E] dark:bg-[#0D463F] text-white dark:text-[#ECEEEF] border border-[#0F766E] dark:border-[#165E54] rounded-2xl rounded-tr-xs'
                            : 'bg-white dark:bg-[#1A1F21] text-slate-900 dark:text-[#ECEEEF] rounded-2xl rounded-tl-xs border border-[#E2E8F0] dark:border-[#262D30]'"
                         class="max-w-[84%] px-3.5 py-2.5 text-xs leading-relaxed">
                        <div x-html="formatText(msg.text)" class="space-y-1"></div>
                        <div :class="msg.sender === 'user' ? 'text-white/80 dark:text-[#ECEEEF]/75 text-right' : 'text-slate-400 dark:text-[#8E989E] text-right'"
                             class="text-[10px] mt-1 font-semibold tabular-nums"
                             x-text="msg.time">
                        </div>
                    </div>
                </div>
            </template>

            {{-- Indikator Loading Saat AI Falah Menyiapkan Jawaban --}}
            <div x-show="isLoading" class="flex items-center gap-2.5 text-slate-400 dark:text-[#8E989E]">
                <div class="w-8 h-8 rounded-2xl bg-gradient-to-tr from-[#0F766E] to-[#0D9488] dark:from-[#0B3B35] dark:to-[#0D463F] flex items-center justify-center shrink-0 border border-[#0F766E]/30 dark:border-[#165E54] p-1 overflow-hidden">
                    <img src="{{ asset('images/falah-mascot.png') }}"
                         alt="AI Falah"
                         class="w-full h-full object-contain select-none animate-pulse" />
                </div>
                <div class="bg-white dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl rounded-tl-xs px-3.5 py-2.5 flex items-center gap-2">
                    <div class="flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D9488] animate-bounce"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-bounce [animation-delay:0.15s]"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-teal-400 animate-bounce [animation-delay:0.3s]"></span>
                    </div>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-[#8E989E]">AI Falah sedang menyusun jawaban...</span>
                </div>
            </div>
        </div>

        {{-- 3 TOMBOL REKOMENDASI PERTANYAAN SEKALI PAKAI (Hanya tampil di awal & muncul kembali saat Reset Chat) --}}
        <div x-show="showSuggestions"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="px-4 py-2.5 bg-white dark:bg-[#121617] border-t border-slate-200/80 dark:border-[#262D30]">
            <div class="flex flex-col gap-1.5">
                <button type="button"
                        @click="sendQuick('obral_sore', 'Sayur apa yang harus diobral sore ini biar nggak busuk?')"
                        :disabled="isLoading"
                        class="group flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-amber-50/70 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] text-[11px] font-medium text-left transition-colors disabled:opacity-50 cursor-pointer">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-amber-500/12 dark:bg-[#121617] dark:border dark:border-[#262D30] text-amber-700 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                <line x1="7" y1="7" x2="7.01" y2="7"/>
                            </svg>
                        </span>
                        <span class="truncate">Sayur apa yang harus diobral sore ini biar nggak busuk?</span>
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-400 dark:text-[#8E989E] shrink-0 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>

                <button type="button"
                        @click="sendQuick('belanja_modal', 'Rekomendasi belanja besok pagi dengan modal Rp 750.000')"
                        :disabled="isLoading"
                        class="group flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-teal-50/70 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] text-[11px] font-medium text-left transition-colors disabled:opacity-50 cursor-pointer tabular-nums">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-[#0D9488]/12 dark:bg-[#121617] dark:border dark:border-[#262D30] text-[#0F766E] dark:text-teal-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="8" cy="21" r="1"/>
                                <circle cx="19" cy="21" r="1"/>
                                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
                            </svg>
                        </span>
                        <span class="truncate">Rekomendasi belanja besok pagi dengan modal Rp 750.000</span>
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-400 dark:text-[#8E989E] shrink-0 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>

                <button type="button"
                        @click="sendQuick('performa_omzet', 'Bagaimana performa omzet dan barang terlaris hari ini?')"
                        :disabled="isLoading"
                        class="group flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/70 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-slate-800 dark:text-[#ECEEEF] border border-[#E2E8F0] dark:border-[#262D30] text-[11px] font-medium text-left transition-colors disabled:opacity-50 cursor-pointer">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-emerald-500/12 dark:bg-[#121617] dark:border dark:border-[#262D30] text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3v18h18"/>
                                <path d="m19 9-5 5-4-4-3 3"/>
                            </svg>
                        </span>
                        <span class="truncate">Bagaimana performa omzet dan barang terlaris hari ini?</span>
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-400 dark:text-[#8E989E] shrink-0 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- KOLOM INPUT PESAN & TOMBOL MIKROFON / KIRIM --}}
        <div class="px-3.5 pt-3.5 pb-[max(0.875rem,calc(env(safe-area-inset-bottom,0px)+0.375rem))] sm:p-4 bg-white dark:bg-[#121617] border-t border-slate-200/80 dark:border-[#262D30]">
            <form @submit.prevent="send()" class="flex items-center gap-2">
                <input type="text"
                       x-model="userInput"
                       :disabled="isLoading"
                       placeholder="Tanya AI Falah atau ketik: stok cabai habis..."
                       class="flex-1 bg-slate-50 dark:bg-[#1A1F21] border border-[#E2E8F0] dark:border-[#262D30] rounded-2xl px-3.5 py-2.5 text-xs font-medium text-slate-900 dark:text-[#ECEEEF] placeholder:text-slate-400 dark:placeholder:text-[#8E989E] focus:outline-none focus:ring-2 focus:ring-[#0D9488]/40 focus:border-[#0D9488] transition-colors disabled:opacity-50">

                <button type="button"
                        @click="toggleVoice()"
                        :class="isListening ? 'bg-rose-600 hover:bg-rose-700 text-white border border-rose-500 animate-pulse' : 'bg-slate-50 hover:bg-slate-100 dark:bg-[#1A1F21] dark:hover:bg-[#22282B] text-[#0F766E] dark:text-teal-400 border border-[#E2E8F0] dark:border-[#262D30]'"
                        :title="isListening ? 'Sedang mendengarkan suara... Ketuk untuk berhenti' : 'Bicara dengan AI Falah'"
                        aria-label="Input Suara"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                        <line x1="12" x2="12" y1="19" y2="22"/>
                    </svg>
                </button>

                <button type="submit"
                        :disabled="isLoading || !userInput.trim()"
                        title="Kirim Pesan"
                        aria-label="Kirim Pesan"
                        class="w-10 h-10 rounded-2xl bg-[#0F766E] hover:bg-[#0D9488] dark:bg-[#0D463F] dark:hover:bg-[#11584F] border border-[#0F766E] dark:border-[#165E54] disabled:opacity-40 disabled:pointer-events-none text-white flex items-center justify-center shrink-0 transition-colors active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m22 2-7 20-4-9-9-4Z"/>
                        <path d="M22 2 11 13"/>
                    </svg>
                </button>
            </form>
        </div>

    </div>
</div>

<script>
    window.falahAiChat = function() {
        return {
            isOpen: false,
            showSuggestions: true,
            userInput: '',
            isLoading: false,
            isListening: false,
            messages: [
                {
                    sender: 'bot',
                    text: 'Assalamu\'alaikum. Saya **AI Falah**, asisten cerdas Warung Adhi Jaya. Siap bantu analisa stok kritis, rekomendasi kulakan pasar, obral sayur anti-busuk, dan pantau keuangan warung hari ini.',
                    time: '{{ now()->format('H:i') }}'
                }
            ],
            init() {
                this.$watch('messages', () => {
                    this.$nextTick(() => {
                        this.scrollToBottom();
                    });
                });
                this.$watch('isOpen', (val) => {
                    if (val) {
                        this.$nextTick(() => {
                            this.scrollToBottom();
                        });
                    }
                });
            },
            scrollToBottom() {
                const container = document.getElementById('chatMessagesContainer');
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            },
            formatMessage(text) {
                if (!text) return '';
                let formatted = text
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
                formatted = formatted.replace(/^#### (.*$)/gim, '<div class="text-[11px] font-bold text-[#0F766E] dark:text-teal-300 mt-2 mb-0.5">$1</div>');
                formatted = formatted.replace(/^### (.*$)/gim, '<div class="text-xs font-bold text-[#0F766E] dark:text-teal-300 mt-2 mb-1">$1</div>');
                formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold text-slate-900 dark:text-[#ECEEEF]">$1</strong>');
                formatted = formatted.replace(/\*(.*?)\*/g, '<strong class="font-semibold text-slate-800 dark:text-[#ECEEEF]">$1</strong>');
                formatted = formatted.replace(/^\s*-\s+(.*$)/gim, '<div class="flex items-start gap-1.5 my-0.5"><span class="text-teal-500 font-bold">&bull;</span><span class="text-xs leading-relaxed">$1</span></div>');
                formatted = formatted.replace(/\n/g, '<br>');
                return formatted;
            },
            formatText(text) {
                return this.formatMessage(text);
            },
            getCurrentTime() {
                const d = new Date();
                const h = String(d.getHours()).padStart(2, '0');
                const m = String(d.getMinutes()).padStart(2, '0');
                return `${h}:${m}`;
            },
            sendQuick(actionType, label) {
                if (this.isLoading) return;
                this.showSuggestions = false;
                this.messages.push({
                    sender: 'user',
                    text: label,
                    time: this.getCurrentTime()
                });
                this.executeRequest({ action: actionType, message: label });
            },
            send() {
                const txt = this.userInput.trim();
                if (!txt || this.isLoading) return;

                this.showSuggestions = false;
                this.messages.push({
                    sender: 'user',
                    text: txt,
                    time: this.getCurrentTime()
                });
                this.userInput = '';

                this.executeRequest({ message: txt });
            },
            async executeRequest(payload) {
                this.isLoading = true;
                try {
                    const res = await fetch(@js(route('ai.chat')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    this.messages.push({
                        sender: 'bot',
                        text: data.reply || 'Maaf, sistem belum memahami instruksi tersebut. Silakan coba kembali.',
                        time: this.getCurrentTime()
                    });
                } catch (err) {
                    this.messages.push({
                        sender: 'bot',
                        text: 'Terjadi kendala jaringan. Pastikan koneksi aktif dan coba kembali.',
                        time: this.getCurrentTime()
                    });
                } finally {
                    this.isLoading = false;
                }
            },
            toggleVoice() {
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (!SpeechRecognition) {
                    alert('Browser Anda belum mendukung input suara. Silakan ketik langsung pada kotak pesan.');
                    return;
                }

                if (this.isListening) {
                    this.isListening = false;
                    return;
                }

                const recognition = new SpeechRecognition();
                recognition.lang = 'id-ID';
                recognition.continuous = false;
                recognition.interimResults = false;

                this.isListening = true;

                recognition.onresult = (event) => {
                    const transcript = event.results[0][0].transcript;
                    if (transcript) {
                        this.userInput = transcript;
                        this.send();
                    }
                };

                recognition.onerror = () => {
                    this.isListening = false;
                };

                recognition.onend = () => {
                    this.isListening = false;
                };

                recognition.start();
            },
            resetChat() {
                this.showSuggestions = true;
                this.messages = [
                    {
                        sender: 'bot',
                        text: 'Assalamu\'alaikum. Saya **AI Falah**, asisten cerdas Warung Adhi Jaya. Siap bantu analisa stok kritis, rekomendasi kulakan pasar, obral sayur anti-busuk, dan pantau keuangan warung hari ini.',
                        time: this.getCurrentTime()
                    }
                ];
            }
        };
    };

    document.addEventListener('alpine:init', () => {
        if (typeof Alpine !== 'undefined' && typeof window.falahAiChat === 'function') {
            Alpine.data('falahAiChat', window.falahAiChat);
        }
    });
</script>
