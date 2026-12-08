@props(['href', 'icon', 'label', 'active' => false, 'variant' => 'sidebar'])

@php
    $iconColor = $active
        ? 'text-[#0F766E] dark:text-teal-300'
        : 'text-slate-500 dark:text-[#8E989E] group-hover:text-slate-900 dark:group-hover:text-[#ECEEEF]';

    $paths = [
        'home'     => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z"/>',
        'stock'    => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'shopping' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'report'   => '<path d="M3 3v18h18"/><path d="M7 16v-5"/><path d="M12 16V8"/><path d="M17 16v-3"/>',
        'priority' => '<path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><path d="m3 6 1 1 2-2"/><path d="m3 12 1 1 2-2"/><path d="m3 18 1 1 2-2"/>',
    ];
@endphp

@if($variant === 'bottom')
    <a href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}"
       class="group flex-1 min-w-0 h-[46px] px-1.5 rounded-full flex flex-col items-center justify-center gap-1 transition-all duration-150 {{ $active ? 'bg-teal-600/12 dark:bg-teal-400/15 shadow-[inset_0_0_0_1px_rgba(13,148,136,0.22)] dark:shadow-[inset_0_0_0_1px_rgba(45,212,191,0.22)]' : 'hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.05]' }}">
        <svg class="w-[19px] h-[19px] shrink-0 {{ $iconColor }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.05' : '1.8' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$icon] ?? '' !!}</svg>
        <span class="text-[10px] sm:text-[10.5px] leading-none tracking-tight truncate max-w-full {{ $active ? 'font-bold text-[#0F766E] dark:text-teal-300' : 'font-medium text-slate-600 dark:text-[#8E989E] group-hover:text-slate-900 dark:group-hover:text-[#ECEEEF]' }}">
            {{ $label }}
        </span>
    </a>
@else
    <a href="{{ $href }}"
       class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors {{ $active ? 'bg-teal-50/85 dark:bg-[#1A1F21] text-[#0F766E] dark:text-[#ECEEEF] border border-teal-200/70 dark:border-[#262D30] font-semibold' : 'text-slate-600 dark:text-[#8E989E] hover:bg-slate-100/80 dark:hover:bg-[#1A1F21] hover:text-slate-900 dark:hover:text-[#ECEEEF] border border-transparent font-medium' }}">
        <svg class="w-5 h-5 shrink-0 {{ $iconColor }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$icon] ?? '' !!}</svg>
        <span class="truncate">{{ $label }}</span>
    </a>
@endif
