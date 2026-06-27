{{-- Chrome-less layout for in-client (iframe) panels — no nav/sidebar, just the widget. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Solana Hotel</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/themes/' . setting('theme', 'dusk') . '/css/app.css'], 'build')
    <style>
        /* Solana Hotel: self-host the exact font the Nitro client UI uses (Ubuntu-C.ttf, registered
           as "Ubuntu" in the client). Iframe embeds are a separate document and don't inherit the
           client's fonts, so embeds that want to match the Inventory/Shop look declare it here. */
        @font-face {
            font-family: 'Ubuntu';
            src: url('{{ asset('assets/fonts/Ubuntu-C.ttf') }}') format('truetype');
            font-display: swap;
        }
        /* overscroll-behavior:none stops the rubber-band/bounce so fast scrolling never reveals
           the area behind the page (which looked white), and scrolling stops cleanly at top/bottom. */
        html { background: #14151a; height: 100%; overscroll-behavior: none; }
        html, body { color: #fff; margin: 0; padding: 0; }
        body { background: #14151a; min-height: 100%; display: flex; flex-direction: column; overscroll-behavior: none; }
        .embed-wrap { padding: 16px 16px 24px; }
    </style>
</head>
<body>
    <div class="embed-wrap">
        {{ $slot }}
    </div>
</body>
</html>
