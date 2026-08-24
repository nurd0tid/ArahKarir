<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#047857">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') · {{ config('site.brand') }}</title>
    <link rel="icon" href="{{ asset('images/brand-mark.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-slate-50 antialiased">
    <a href="#main-content" class="sr-only z-[120] rounded-lg bg-white px-4 py-2 font-semibold text-brand-800 focus:not-sr-only focus:fixed focus:left-3 focus:top-3">Lewati ke konten</a>
    <header class="border-b border-slate-200 bg-white/95 shadow-sm">
        <div class="mx-auto flex min-h-[4.5rem] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-3 rounded-xl font-bold text-slate-950 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-200"><img src="{{ asset('images/brand-mark.svg') }}" alt="" class="size-9"><span>{{ config('site.brand') }}</span></a>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-brand-800 hover:bg-brand-50">Kembali ke beranda</a>
        </div>
    </header>

    <main id="main-content" class="grid min-h-[calc(100dvh-4.5rem)] place-items-center px-4 py-10 sm:px-6 sm:py-14">
        <div class="w-full max-w-xl">
            @yield('content')
            <nav class="mt-7 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-slate-600" aria-label="Dokumen legal"><a href="{{ route('public.terms') }}" class="min-h-11 content-center hover:text-brand-800">Syarat & Ketentuan</a><a href="{{ route('public.privacy') }}" class="min-h-11 content-center hover:text-brand-800">Kebijakan Privasi</a></nav>
        </div>
    </main>
    <x-ui.validation-data :bag="$errors ?? new \Illuminate\Support\ViewErrorBag()" />
    <x-ui.toast-region />
    @livewireScripts
</body>
</html>
