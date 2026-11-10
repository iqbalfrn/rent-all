<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>@yield('title', 'RENT-ALL')</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="flex min-h-screen flex-col bg-background font-sans text-primary-text antialiased">
        <a href="#main-content" class="sr-only rounded-md bg-surface px-4 py-2 text-primary-text focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">
            Skip to content
        </a>

        <x-public.navbar />

        <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            @yield('content')
        </main>

        <x-public.footer />
        <x-ui.toast />
    </body>
</html>