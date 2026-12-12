<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title inertia>GeoScrapr</title>

    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Apply the saved theme before first paint to avoid a light-mode flash --}}
    <script>
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="antialiased page-wrapper">
@inertia
</body>
</html>

<style>
    ::-webkit-scrollbar {
        display: none;
    }
    html, body {
        -ms-overflow-style: none; /* IE/Edge */
        scrollbar-width: none; /* Firefox */
        overflow-y: scroll;
    }
</style>
