@extends('layouts.public')

@section('title', 'Tentang ArahKarier')
@section('meta_description', 'Kenali cerita, visi, nilai, dan tim ArahKarier yang membangun pengalaman belajar karier terarah.')
@section('canonical', url('/tentang-kami'))
@section('og_title', 'Tentang ArahKarier')

@section('content')
    <x-public-page-hero eyebrow="Tentang Kami" title="Membuat proses belajar terasa lebih jelas" description="ArahKarier membantu pembelajar memahami posisi hari ini, menentukan fokus, dan melangkah dengan ritme yang masuk akal." image="images/homepage/hero-team.webp" image-alt="Tim ArahKarier mendampingi perjalanan belajar" />

    <section class="py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="grid items-center gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
                <div class="relative mx-auto aspect-square w-full max-w-xl overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-100 via-white to-amber-50 shadow-xl">
                    <img src="{{ asset('images/homepage/hero-team.webp') }}" width="1024" height="1024" loading="lazy" alt="Tim ArahKarier berdiri bersama" class="size-full object-contain object-bottom">
                </div>
                <div>
                    <x-ui.status-badge tone="info">Cerita dan arah kami</x-ui.status-badge>
                    <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Teknologi mendukung keputusan, bukan menggantikan usaha</h2>
                    <p class="mt-5 text-base leading-8 text-slate-600">Kami menyatukan katalog, latihan, kelas, dan evaluasi dalam alur yang mudah dipahami. Setiap progres yang ditampilkan bersumber dari aktivitas nyata, tanpa janji hasil instan.</p>
                    <div class="mt-7 grid gap-4 sm:grid-cols-2">
                        <x-ui.card><p class="text-sm font-bold text-brand-800">Visi</p><p class="mt-2 text-sm leading-6 text-slate-600">Menjadi ruang belajar karier yang membuat setiap langkah terasa terarah dan dapat dipertanggungjawabkan.</p></x-ui.card>
                        <x-ui.card><p class="text-sm font-bold text-brand-800">Misi</p><p class="mt-2 text-sm leading-6 text-slate-600">Menyediakan pengalaman belajar responsif, aman, dan berbasis progres yang benar-benar tersimpan.</p></x-ui.card>
                    </div>
                </div>
            </div>
        </x-ui.page-container>
    </section>

    <section class="border-y border-brand-100 bg-brand-50/60 py-14 sm:py-20">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center"><x-ui.status-badge tone="success">Nilai inti</x-ui.status-badge><h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Prinsip yang memandu setiap keputusan</h2></div>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['users', 'Berpihak pada pengguna', 'Bahasa, state, dan alur dibuat mudah dipahami tanpa menyembunyikan konsekuensi.'], ['shield-check', 'Aman dari fondasi', 'Akses dan data sensitif selalu diperiksa di server.'], ['bar-chart-3', 'Jujur pada data', 'Tidak membuat angka, testimoni, atau klaim hasil tanpa sumber.'], ['sparkles', 'Terus bertumbuh', 'Keputusan produk diuji, diukur, dan diperbaiki dengan konteks.']] as [$icon, $title, $description])
                    <article class="ui-card group h-full p-5 sm:p-6"><x-ui.icon-tile :icon="$icon" /><h3 class="mt-5 font-bold text-slate-950">{{ $title }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p></article>
                @endforeach
            </div>
        </x-ui.page-container>
    </section>

    <section class="py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center"><x-ui.status-badge tone="warning">Co-Founder</x-ui.status-badge><h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Tim di balik ArahKarier</h2><p class="mt-4 text-base leading-7 text-slate-600">Beragam pengalaman disatukan untuk membangun pembelajaran, operasional, produk, dan teknologi yang saling terhubung.</p></div>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
                @foreach (config('site.homepage.founders') as $founder)
                    <article class="group relative aspect-[3/4] overflow-hidden rounded-3xl bg-brand-50 shadow-lg">
                        <img src="{{ asset($founder['image']) }}" width="300" height="400" loading="lazy" alt="{{ $founder['name'] }}" class="size-full object-cover object-top transition duration-500 motion-safe:group-hover:scale-[1.03] motion-reduce:transition-none">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950 via-slate-950/85 to-transparent px-5 pb-5 pt-20 text-white">
                            <h3 class="font-black leading-tight">{{ $founder['name'] }}</h3>
                            <p class="mt-1 text-xs leading-5 text-slate-200">{{ $founder['role'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </x-ui.page-container>
    </section>

    <section class="pb-14 sm:pb-20"><x-ui.page-container><div class="rounded-3xl bg-brand-900 p-7 text-white sm:p-10 lg:flex lg:items-center lg:justify-between lg:gap-10"><div><h2 class="text-3xl font-bold">Susun ritme belajar pertamamu</h2><p class="mt-3 max-w-2xl text-sm leading-7 text-brand-100">Mulai dari akun Free dan kenali katalog yang sesuai dengan targetmu.</p></div><x-ui.button href="{{ route('register') }}" variant="inverse" class="mt-6 lg:mt-0">Mulai belajar</x-ui.button></div></x-ui.page-container></section>
@endsection
