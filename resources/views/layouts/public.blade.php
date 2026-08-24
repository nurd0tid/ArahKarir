<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#047857">
    <meta name="description" content="@yield('meta_description', config('site.description'))">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ config('site.brand') }}">
    <meta property="og:title" content="@yield('og_title', config('site.brand'))">
    <meta property="og:description" content="@yield('meta_description', config('site.description'))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/social-card.png'))">
    <meta property="og:image:width" content="@yield('og_image_width', '1200')">
    <meta property="og:image:height" content="@yield('og_image_height', '630')">
    <meta property="og:image:type" content="@yield('og_image_type', 'image/png')">
    <meta property="og:image:alt" content="@yield('og_image_alt', config('site.brand').' — platform belajar dan evaluasi karier')">
    <meta name="twitter:card" content="summary_large_image">
    <title>@yield('title', config('site.brand'))</title>
    <link rel="icon" href="{{ asset('images/brand-mark.svg') }}" type="image/svg+xml">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="antialiased">
    <a href="#main-content" class="sr-only z-[120] rounded-lg bg-white px-4 py-2 font-semibold text-brand-800 focus:not-sr-only focus:fixed focus:left-3 focus:top-3">Lewati ke konten</a>
    <x-public-header />
    <main id="main-content">
        @yield('content')
    </main>
    <x-public-footer />
    <x-ui.validation-data :bag="$errors ?? new \Illuminate\Support\ViewErrorBag()" />
    <x-ui.toast-region />
    @livewireScripts
    @stack('scripts')
</body>
</html>
