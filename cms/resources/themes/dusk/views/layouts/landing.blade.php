<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Solana Hotel</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Fredoka:wght@500;600;700&family=Press+Start+2P&display=swap">

        @vite(['resources/themes/' . setting('theme', 'dusk') . '/css/app.css', 'resources/themes/' . setting('theme') . '/js/app.js'], 'build')
        @turnstileScripts()

        <script src="{{ asset('/assets/js/dusk.js') }}"></script>
    </head>
    <body class="sh-landing shc-body font-sans antialiased select-none">
        <x-messages.flash-messages />

        {{-- Reuse the existing site navigation, unchanged (omitted when :header="false") --}}
        @if($header ?? true)
            <header class="sh-topnav">
                <div class="hidden lg:block">
                    <x-navigation.navigation-menu />
                </div>
                <div class="block lg:hidden">
                    <x-navigation.mobile-navigation-menu />
                </div>
            </header>
        @endif

        <main class="sh-main">
            {{ $slot }}
        </main>

        {{-- Existing footer (carries the not-affiliated-with-Sulake notice); omitted when :footer="false" --}}
        @if($footer ?? true)
            <x-footer />
        @endif

        @stack('javascript')
        @stack('scripts')
    </body>
</html>
