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

    <title>{{ config('app.name', 'STOKKU ERP') }} — Masuk Warung Adhi Jaya</title>

    <!-- Instant Dark/Light Theme Initialization -->
    <script>
        (function () {
            var updateGuestThemeColor = function () {
                var isDark = document.documentElement.classList.contains('dark');
                var headerColor = isDark ? '#0c4034' : '#0f6e57';
                var bgColor = isDark ? '#0b0d0e' : '#f4f8f8';
                var meta = document.getElementById('theme-color-meta');
                if (meta) meta.setAttribute('content', headerColor);
                document.documentElement.style.backgroundColor = bgColor;
            };

            try {
                var savedTheme = localStorage.getItem('stokku_theme');
                if (savedTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}

            updateGuestThemeColor();

            window.toggleStokkuTheme = function () {
                var isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('stokku_theme', isDark ? 'dark' : 'light');
                } catch (e) {}
                updateGuestThemeColor();
                return isDark;
            };
        })();
    </script>

    <!-- Fonts: Inter & Material Symbols Outlined -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

    <!-- Vite Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- PWA Configuration -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-stokku-icon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-stokku-icon.png') }}?v=2">
    <script>
      if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
          navigator.serviceWorker.register("{{ asset('sw.js') }}").catch(function () {});
        });
      }
    </script>
</head>
<body class="bg-[#f4f8f8] dark:bg-[#0b0d0e] font-sans text-slate-900 dark:text-[#f1f5f4] antialiased selection:bg-[#0f8a6c] selection:text-white min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 transition-colors duration-200">
    {{ $slot }}
</body>
</html>
