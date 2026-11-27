<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        @php
            $siteName = config('app.name', 'OctoMCP');
            $description = 'Ask Claude, ChatGPT and other AI assistants about your Octopus Energy usage, costs, live readings, tariffs and bills. Free and unofficial.';
            $isPublicPage = request()->routeIs('home', 'privacy');
        @endphp
        <meta name="description" content="{{ $description }}">
        <meta name="robots" content="{{ $isPublicPage ? 'index, follow' : 'noindex, nofollow' }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <meta name="theme-color" content="#100030">

        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $siteName }}: ask Claude or ChatGPT about your Octopus Energy account">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ url('/og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $siteName }}: ask Claude or ChatGPT about your Octopus Energy account">
        <meta property="og:locale" content="en_GB">
        <meta name="twitter:card" content="summary_large_image">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
