<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="theme-color-meta" content="#0f6e57">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="STOKKU ERP">

    <title>{{ config('app.name', 'STOKKU ERP') }} — Warung Sembako &amp; Sayur</title>

    <!-- Instant Dark/Light Theme & Dynamic Status Bar (theme-color) Synchronization -->
    <script>
        (function () {
            var LIGHT_HEADER_COLOR = '#0f6e57';
            var DARK_HEADER_COLOR = '#0c4034';
            var LIGHT_BG_COLOR = '#f4f8f8';
            var DARK_BG_COLOR = '#0b0d0e';

            try {
                var savedTheme = localStorage.getItem('stokku_theme');
                if (savedTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}

            var IS_DASHBOARD = @json(request()->routeIs('dashboard'));

            window.updateStokkuThemeColor = function () {
                var isDark = document.documentElement.classList.contains('dark');
                var targetColor = IS_DASHBOARD
                    ? (isDark ? DARK_HEADER_COLOR : LIGHT_HEADER_COLOR)
                    : (isDark ? DARK_BG_COLOR : LIGHT_BG_COLOR);

                var meta = document.getElementById('theme-color-meta');
                if (meta) {
                    meta.setAttribute('content', targetColor);
                }

                var statusMeta = document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]');
                if (statusMeta) {
                    statusMeta.setAttribute('content', isDark ? 'black-translucent' : 'default');
                }

                document.documentElement.style.backgroundColor = isDark ? DARK_BG_COLOR : LIGHT_BG_COLOR;
            };

            new MutationObserver(window.updateStokkuThemeColor).observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class']
            });

            window.setStokkuTheme = function (theme) {
                var isDark = theme === 'dark';
                document.documentElement.classList.toggle('dark', isDark);
                try {
                    localStorage.setItem('stokku_theme', isDark ? 'dark' : 'light');
                } catch (e) {}
                window.updateStokkuThemeColor();
                window.dispatchEvent(new CustomEvent('stokku-theme-changed', { detail: { dark: isDark } }));
                return isDark;
            };

            window.toggleStokkuTheme = function () {
                var isDark = !document.documentElement.classList.contains('dark');
                return window.setStokkuTheme(isDark ? 'dark' : 'light');
            };

            window.updateStokkuThemeColor();
            window.addEventListener('DOMContentLoaded', window.updateStokkuThemeColor);
        })();
    </script>

    <link rel="icon" type="image/png" href="{{ asset('images/logo-stokku-icon.png') }}?v=2">

    <!-- Fonts: Inter & Material Symbols Outlined -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- PWA Configuration -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-stokku-icon.png') }}?v=2">
</head>
<body class="bg-[#f4f8f8] dark:bg-[#0b0d0e] font-sans text-slate-900 dark:text-[#f1f5f4] antialiased selection:bg-[#0f8a6c] selection:text-white transition-colors duration-200">

    <!-- Dual-Mode Navigation (Desktop Sidebar + Header | Mobile Topbar + Floating Pill Bar + AI Falah Button) -->
    @include('layouts.navigation')

    <!-- Main Content Shell -->
    <div class="md:pl-64 lg:pl-72 min-h-screen flex flex-col bg-[#f4f8f8] dark:bg-[#0b0d0e] transition-colors duration-200">
        <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-5 md:px-6 lg:px-8 {{ request()->routeIs('dashboard') ? 'pt-3' : 'pt-[calc(1rem+env(safe-area-inset-top,0px))]' }} md:pt-20 pb-[calc(6.25rem+env(safe-area-inset-bottom,0px))] md:pb-32">
            @isset($header)
                <div class="mb-4">
                    {{ $header }}
                </div>
            @endisset

            {{ $slot }}
        </main>
    </div>

    <!-- Asisten AI "Falah" Modal Drawer -->
    @include('partials.chatbot')

    <!-- Register PWA Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register("{{ asset('sw.js') }}").catch(function () {});
            });
        }
    </script>
</body>
</html>
