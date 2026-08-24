<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#047857">
    <title>@yield('status') — @yield('title') · {{ config('site.brand') }}</title>
    <link rel="icon" href="{{ asset('images/brand-mark.svg') }}" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body class="antialiased">
    @php
        $primaryHref = trim($__env->yieldContent('primary_href', url('/')));
        $primaryLabel = trim($__env->yieldContent('primary_label', 'Kembali ke Beranda'));
    @endphp
    <main class="grid min-h-dvh place-items-center bg-gradient-to-br from-brand-50 via-white to-amber-50 px-4 py-10">
        <section class="w-full max-w-2xl text-center">
            <x-brand-mark href="{{ url('/') }}" class="justify-center" aria-label="ArahKarier — Beranda" />
            <div class="mx-auto mt-10 grid size-28 place-items-center rounded-[2rem] bg-brand-800 text-4xl font-bold text-white shadow-2xl sm:size-36 sm:text-5xl" aria-hidden="true">@yield('status')</div>
            <h1 class="mt-8 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">@yield('title')</h1>
            <p class="mx-auto mt-4 max-w-xl text-base leading-7 text-slate-600">@yield('message')</p>

            @hasSection('request_id')
                <p class="mx-auto mt-5 w-fit rounded-xl border border-slate-200 bg-white px-4 py-2 font-mono text-xs text-slate-600">ID permintaan: @yield('request_id')</p>
            @endif

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <x-ui.button :href="$primaryHref">{{ $primaryLabel }}</x-ui.button>
                <x-ui.button href="{{ url('/layanan-konsumen') }}" variant="secondary">Layanan Konsumen</x-ui.button>
            </div>
        </section>
    </main>
</body>
</html>
