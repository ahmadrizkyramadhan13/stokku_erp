@props(['size' => 'w-10 h-10', 'variant' => 'icon'])
{{-- Logo STOKKU ERP: transparan, menyatu dengan latar --}}
<span {{ $attributes->merge(['class' => "$size inline-flex items-center justify-center shrink-0"]) }}>
    <img src="{{ asset($variant === 'full' ? 'images/logo-stokku-full.png' : 'images/logo-stokku-icon.png') }}?v=2" alt="Logo STOKKU ERP" class="w-full h-full object-contain drop-shadow-sm" draggable="false">
</span>
