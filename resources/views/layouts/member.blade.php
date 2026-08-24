<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#047857">
    <title>@yield('title', 'Portal Member') · ArahKarier</title>
    <x-app-favicon />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="antialiased">
    <a href="#main-content" class="sr-only z-[120] rounded-lg bg-white px-4 py-2 font-semibold text-brand-800 focus:not-sr-only focus:fixed focus:left-3 focus:top-3">Lewati ke konten</a>

    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 border-r border-slate-200 bg-white xl:block">
        <x-member-navigation :active-member-season="$activeMemberSeason ?? null" />
    </aside>

    <dialog id="member-navigation" class="m-0 h-dvh max-h-none w-[min(19rem,calc(100vw-2rem))] max-w-none border-0 bg-white p-0 shadow-2xl xl:hidden" onkeydown="if (event.key === 'Escape') { event.preventDefault(); this.close(); }">
        <button type="button" class="absolute right-3 top-3 z-10 grid size-11 place-items-center rounded-xl bg-white text-slate-600 shadow-sm" aria-label="Tutup navigasi" onclick="document.getElementById('member-navigation').close()">
            <i data-lucide="x" class="size-5"></i>
        </button>
        <x-member-navigation :active-member-season="$activeMemberSeason ?? null" />
    </dialog>

    <x-member-season-selector :seasons="$memberSeasonOptions ?? []" :active-season="$activeMemberSeason ?? null" :loading="$seasonSelectorLoading ?? false" />
    <x-member-learning-group-modal />

    <div class="flex min-h-dvh flex-col xl:pl-72">
        <x-dashboard-topbar :title="$title ?? 'Portal Member'" navigation-id="member-navigation" context="Portal member" />
        <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-[100rem]">@yield('content')</div>
        </main>
        <footer class="border-t border-slate-200 bg-white px-4 py-6 text-sm text-slate-500 sm:px-6 lg:px-8">
            <div class="mx-auto flex max-w-[100rem] flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><p>© {{ now()->year }} {{ config('site.brand') }}. Progresmu tersimpan di akun.</p><nav class="flex gap-5" aria-label="Legal member"><a href="{{ route('public.terms') }}" class="min-h-11 content-center hover:text-brand-800">Syarat</a><a href="{{ route('public.privacy') }}" class="min-h-11 content-center hover:text-brand-800">Privasi</a></nav></div>
        </footer>
    </div>

    <x-ui.validation-data :bag="$errors ?? new \Illuminate\Support\ViewErrorBag()" />
    <x-ui.toast-region />
    @livewireScripts
    @stack('scripts')
</body>
</html>
