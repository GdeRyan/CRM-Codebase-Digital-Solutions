<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="dark light">
        <meta name="theme-color" content="#111111">

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo/codebase-icon-32.png') }}">
        <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/logo/codebase-icon-48.png') }}">
        <link rel="icon" type="image/png" sizes="128x128" href="{{ asset('images/logo/codebase-icon-128.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo/apple-touch-icon.png') }}">

        <title inertia>{{ config('app.name', 'Codebase') }}</title>

        <script>
            (function () {
                try {
                    var theme = localStorage.getItem('theme') || 'dark';
                    document.documentElement.classList.toggle('dark', theme === 'dark');
                } catch (error) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        @viteReactRefresh
        @vite('resources/js/app.jsx')
        @inertiaHead
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        @inertia

        <noscript>
            <div style="padding: 24px; font-family: sans-serif;">
                Aplikasi ini membutuhkan JavaScript. Aktifkan JavaScript di browser Anda.
            </div>
        </noscript>
    </body>
</html>
