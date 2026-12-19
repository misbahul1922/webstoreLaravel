<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>
            {{ isset($title) ? "$title - " . config('app.name') : config('app.name') }}
        </title>
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="manifest" href="/site.webmanifest">
        <script>
            (function () {
                const applyTheme = () => {
                    const stored = localStorage.getItem('theme');
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    const isDark = stored ? stored === 'dark' : prefersDark;
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: isDark } }));
                };
                applyTheme();
                document.addEventListener('livewire:navigated', applyTheme);
                window.toggleMisbahTheme = function () {
                    const nextDark = !document.documentElement.classList.contains('dark');
                    document.documentElement.classList.toggle('dark', nextDark);
                    document.documentElement.style.colorScheme = nextDark ? 'dark' : 'light';
                    localStorage.setItem('theme', nextDark ? 'dark' : 'light');
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: nextDark } }));
                    return nextDark;
                };
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak] { display: none !important; }</style>
        @stack('head')
    </head>
    <body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 dark:bg-neutral-950 dark:text-neutral-100 antialiased">
        <x-navigation />
        <main class="flex-1">
            {{ $slot }}
        </main>
        <x-footer />
        <x-toast />
    </body>
</html>
