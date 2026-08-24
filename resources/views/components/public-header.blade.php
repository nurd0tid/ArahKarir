<header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur">
    <x-ui.page-container class="flex min-h-18 items-center justify-between gap-4 py-3">
        <x-brand-mark href="{{ url('/') }}" aria-label="ArahKarier — Beranda" />

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            <a href="{{ url('/') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">Beranda</a>
            <a href="{{ url('/#keunggulan') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">Keunggulan</a>
            <a href="{{ url('/#paket-belajar') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">Paket Belajar</a>
            <a href="{{ url('/#faq') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">FAQ</a>
            <a href="{{ url('/blog') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">Blog</a>
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            <x-ui.button href="{{ url('/login') }}" variant="ghost">Masuk</x-ui.button>
            <x-ui.button href="{{ url('/register') }}">Daftar</x-ui.button>
        </div>

        <button
            type="button"
            class="grid size-11 place-items-center rounded-xl border border-slate-200 text-slate-700 lg:hidden"
            aria-label="Buka navigasi"
            aria-controls="public-navigation"
            onclick="document.getElementById('public-navigation').showModal()"
        >
            <i data-lucide="menu" class="size-5"></i>
        </button>
    </x-ui.page-container>

    <dialog id="public-navigation" class="m-0 ml-auto h-dvh max-h-none w-[min(22rem,calc(100vw-2rem))] max-w-none border-0 bg-white p-0 shadow-2xl lg:hidden" onkeydown="if (event.key === 'Escape') { event.preventDefault(); this.close(); }">
        <div class="flex min-h-full flex-col p-4">
            <div class="mb-6 flex items-center justify-between">
                <x-brand-mark href="{{ url('/') }}" />
                <button type="button" class="grid size-11 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Tutup navigasi" onclick="document.getElementById('public-navigation').close()">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <nav class="flex flex-1 flex-col gap-1" aria-label="Navigasi seluler">
                <x-ui.nav-link href="{{ url('/') }}" icon="home" onclick="document.getElementById('public-navigation').close()">Beranda</x-ui.nav-link>
                <x-ui.nav-link href="{{ url('/#keunggulan') }}" icon="sparkles" onclick="document.getElementById('public-navigation').close()">Keunggulan</x-ui.nav-link>
                <x-ui.nav-link href="{{ url('/#paket-belajar') }}" icon="book-open" onclick="document.getElementById('public-navigation').close()">Paket Belajar</x-ui.nav-link>
                <x-ui.nav-link href="{{ url('/#faq') }}" icon="shield-check" onclick="document.getElementById('public-navigation').close()">FAQ</x-ui.nav-link>
                <x-ui.nav-link href="{{ url('/blog') }}" icon="file-text" onclick="document.getElementById('public-navigation').close()">Blog</x-ui.nav-link>
            </nav>
            <div class="grid gap-2 border-t border-slate-200 pt-4">
                <x-ui.button href="{{ url('/login') }}" variant="secondary">Masuk</x-ui.button>
                <x-ui.button href="{{ url('/register') }}">Daftar</x-ui.button>
            </div>
        </div>
    </dialog>
</header>
