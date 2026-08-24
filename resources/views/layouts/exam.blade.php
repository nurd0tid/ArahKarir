<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#047857">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tryout') · {{ config('site.brand') }}</title>
    <x-app-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-slate-50 antialiased">
    <a href="#exam-content" class="sr-only z-[120] rounded-lg bg-white px-4 py-2 font-semibold text-brand-800 focus:not-sr-only focus:fixed focus:left-3 focus:top-3">Lewati ke soal</a>
    <header class="border-b border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-6">
        <div class="mx-auto flex max-w-[90rem] items-center justify-between gap-4">
            <a href="{{ route('member.exams.index') }}" class="inline-flex min-h-11 items-center gap-3 font-black text-slate-950" aria-label="Kembali ke katalog tryout">
                <span class="grid size-9 place-items-center rounded-xl bg-brand-700 text-white">AK</span>
                <span>{{ config('site.brand') }}</span>
            </a>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600">Mode ujian</span>
        </div>
    </header>
    <main id="exam-content" class="px-3 pb-28 pt-4 sm:px-6 sm:pt-6">
        @yield('content')
    </main>
    <x-ui.toast-region />
    @livewireScripts
</body>
</html>
