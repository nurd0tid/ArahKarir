@extends('layouts.public')

@section('title', 'ArahKarier — Belajar Terarah untuk Persiapan Karier')
@section('meta_description', 'Bangun persiapan karier melalui materi bertahap, tryout, kelas mentor, dan evaluasi performa dalam satu portal belajar responsif.')
@section('canonical', url('/'))
@section('og_title', 'ArahKarier — Belajar Terarah, Tumbuh Percaya Diri')
@section('og_image', asset('images/social-card.png'))

@push('head')
    @php
        $structuredData = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/').'#organization',
                    'name' => config('site.brand'),
                    'url' => url('/'),
                    'logo' => asset('images/brand-mark.svg'),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/').'#website',
                    'url' => url('/'),
                    'name' => config('site.brand'),
                    'publisher' => ['@id' => url('/').'#organization'],
                    'inLanguage' => 'id-ID',
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => collect(config('site.homepage.faqs'))->map(fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                    ])->all(),
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="relative overflow-hidden border-b border-brand-100 bg-gradient-to-br from-brand-50 via-white to-amber-50 py-14 sm:py-20 lg:py-24">
        <div class="pointer-events-none absolute -right-24 -top-28 size-80 rounded-full bg-brand-200/55 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 size-72 rounded-full bg-amber-200/45 blur-3xl" aria-hidden="true"></div>

        <x-ui.page-container class="relative">
            <div class="grid items-center gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:gap-14">
                <div>
                    <x-ui.status-badge tone="success">Portal belajar lintas perangkat</x-ui.status-badge>
                    <h1 class="mt-5 max-w-3xl text-4xl font-bold tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                        Belajar terarah untuk langkah karier yang <span class="text-brand-700">lebih percaya diri.</span>
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                        Satukan materi bertahap, tryout, kelas mentor, dan evaluasi performa dalam pengalaman belajar yang jelas dari awal hingga target berikutnya.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <x-ui.button href="{{ url('/register') }}">Mulai belajar</x-ui.button>
                        <x-ui.button href="{{ url('/#keunggulan') }}" variant="secondary">Lihat keunggulan</x-ui.button>
                    </div>
                    <ul class="mt-7 grid gap-3 text-sm font-semibold text-slate-700 sm:grid-cols-3" aria-label="Ringkasan manfaat">
                        @foreach (['Tahap terstruktur', 'Akses sesuai paket', 'Progres tersimpan'] as $benefit)
                            <li class="flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full bg-brand-100 text-brand-800"><i data-lucide="check" class="size-3.5" aria-hidden="true"></i></span>{{ $benefit }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="group relative mx-auto min-h-[24rem] w-full max-w-xl sm:min-h-[32rem]" aria-label="Peserta belajar ArahKarier">
                    <div class="absolute inset-x-4 bottom-0 h-[86%] rounded-[2.5rem] bg-gradient-to-br from-brand-700 via-brand-800 to-brand-950 shadow-2xl sm:inset-x-8"></div>
                    <div class="absolute inset-x-0 bottom-0 overflow-hidden rounded-b-[2.5rem]">
                        <img src="{{ asset('images/homepage/hero-team.webp') }}" width="1024" height="1024" fetchpriority="high" alt="Dua peserta belajar mempersiapkan langkah karier" class="mx-auto h-auto w-full object-contain transition-transform duration-500 motion-safe:group-hover:scale-[1.02] motion-reduce:transition-none">
                    </div>
                    <div class="absolute left-0 top-10 rounded-2xl border border-white/70 bg-white/95 p-4 shadow-xl backdrop-blur sm:left-2 sm:top-16">
                        <p class="text-xs font-semibold text-slate-500">Ritme belajar</p><p class="mt-1 text-xl font-black text-brand-800">Terarah</p>
                    </div>
                    <div class="absolute bottom-5 right-0 rounded-2xl border border-amber-200 bg-amber-50/95 p-4 shadow-xl backdrop-blur sm:right-2">
                        <p class="text-xs font-semibold text-amber-800">Siap lintas perangkat</p><p class="mt-1 text-sm font-black text-slate-950">Belajar kapan saja</p>
                    </div>
                </div>
            </div>
        </x-ui.page-container>
    </section>

    <section id="keunggulan" class="scroll-mt-24 py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center">
                <x-ui.status-badge tone="info">Keunggulan</x-ui.status-badge>
                <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Satu alur belajar, banyak cara untuk berkembang</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">Setiap fitur mempunyai peran yang jelas—mulai dari memahami materi sampai membaca hasil latihan.</p>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('site.homepage.features') as $feature)
                    <article class="ui-card group overflow-hidden p-0">
                        <div class="aspect-[16/10] overflow-hidden bg-brand-50"><img src="{{ asset($feature['image']) }}" width="500" height="500" loading="lazy" alt="{{ $feature['title'] }}" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105 motion-reduce:transition-none"></div>
                        <div class="p-5 sm:p-6"><x-ui.icon-tile :icon="$feature['icon']" class="transition-transform motion-safe:group-hover:-translate-y-1 motion-safe:group-hover:rotate-3 motion-reduce:transition-none" /><h3 class="mt-5 text-lg font-bold text-slate-950">{{ $feature['title'] }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $feature['description'] }}</p></div>
                    </article>
                @endforeach
            </div>
        </x-ui.page-container>
    </section>

    <section id="paket-belajar" class="scroll-mt-24 border-y border-brand-100 bg-brand-50/60 py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center">
                <x-ui.status-badge tone="success">Paket Belajar</x-ui.status-badge>
                <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Paket terbaik untuk fokus belajarmu</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">Bandingkan benefit dari data paket aktif. Harga final tetap dikunci server ketika order dibuat.</p>
            </div>

            @if (empty($plans))
                <x-ui.empty-state class="mt-10" title="Paket sedang disiapkan" description="Paket aktif akan tampil setelah harga dan benefit dipublikasikan oleh pengelola." />
            @else
                <div class="mt-12 grid items-stretch gap-5 lg:grid-cols-3 lg:gap-0" data-public-plan-grid>
                    @foreach ($plans as $plan)
                        <article @class([
                            'relative flex h-full flex-col overflow-hidden rounded-3xl border bg-white p-5 shadow-[0_20px_60px_-35px_rgb(15_23_42/0.55)] sm:p-6',
                            'order-first border-brand-500 ring-2 ring-brand-200 lg:order-none lg:z-10 lg:-my-8 lg:py-10 lg:shadow-2xl' => $plan->featured,
                            'border-slate-200 lg:my-4 lg:rounded-r-none' => !$plan->featured && $loop->first,
                            'border-slate-200 lg:my-4 lg:rounded-l-none' => !$plan->featured && $loop->last,
                        ]) data-plan-card="{{ $plan->code }}">
                            @if ($plan->featured)
                                <span class="absolute right-5 top-5 rounded-full bg-amber-400 px-3 py-1 text-xs font-black text-amber-950">Best value</span>
                            @endif
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-brand-700">{{ str($plan->code)->replace('_', ' ') }}</p>
                            <h3 class="mt-2 pr-24 text-2xl font-black text-slate-950">{{ $plan->name }}</h3>
                            <p class="mt-2 min-h-12 text-sm leading-6 text-slate-600">{{ $plan->description }}</p>
                            <div @class(['mt-5 rounded-2xl p-5', 'bg-brand-800 text-white' => $plan->featured, 'border border-slate-200 bg-slate-50 text-slate-950' => !$plan->featured])>
                                @if ($plan->originalPrice)<p class="text-sm font-semibold opacity-70 line-through">{{ $plan->originalPrice }}</p>@endif
                                <p class="mt-1 text-3xl font-black tracking-tight">{{ $plan->price }}</p>
                                <p class="mt-1 text-xs font-semibold opacity-75">Akses {{ $plan->duration }}</p>
                            </div>
                            <ul class="mt-6 flex-1 space-y-3 text-sm">
                                @foreach ($plan->benefits as $benefit)
                                    <li @class(['flex items-start gap-3', 'text-slate-700' => $benefit['included'], 'text-slate-400' => !$benefit['included']])>
                                        <span @class(['mt-0.5 grid size-5 shrink-0 place-items-center rounded-full text-[.65rem] font-black text-white', 'bg-brand-700' => $benefit['included'], 'bg-red-700' => !$benefit['included']]) aria-hidden="true">{{ $benefit['included'] ? '✓' : '×' }}</span>
                                        <span>{{ $benefit['label'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <x-ui.button href="{{ route('register') }}" :variant="$plan->featured ? 'primary' : 'secondary'" class="mt-7 w-full">{{ $plan->featured ? 'Mulai belajar sekarang' : 'Pilih paket' }}</x-ui.button>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-ui.page-container>
    </section>

    <section class="py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center">
                    <x-ui.status-badge tone="warning">Pendamping belajar</x-ui.status-badge>
                    <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Belajar bersama mentor sesuai fokusmu</h2>
                    <p class="mt-4 text-base leading-7 text-slate-600">Arahkan pointer atau fokuskan kartu untuk melihat pose mentor berikutnya. Informasi mentor tetap tersedia tanpa hover.</p>
            </div>

                <div class="mx-auto mt-12 grid max-w-5xl gap-7 md:grid-cols-2">
                    @foreach (config('site.homepage.mentors') as $mentor)
                        <article class="group flex h-full flex-col overflow-hidden rounded-[2rem] border border-brand-100 bg-brand-50 shadow-xl" tabindex="0">
                            <div class="relative aspect-square overflow-hidden bg-gradient-to-b from-brand-50 via-brand-50 to-brand-800">
                                <img src="{{ asset($mentor['image']) }}" width="640" height="640" loading="lazy" alt="{{ $mentor['name'] }}" class="absolute inset-0 size-full object-contain object-bottom opacity-100 transition duration-300 motion-safe:group-hover:scale-[1.02] motion-safe:group-hover:opacity-0 motion-safe:group-focus:scale-[1.02] motion-safe:group-focus:opacity-0 motion-reduce:transition-none">
                                <img src="{{ asset($mentor['image_flip']) }}" width="640" height="640" loading="lazy" alt="" class="absolute inset-0 size-full object-contain object-bottom opacity-0 transition duration-300 motion-safe:group-hover:scale-[1.02] motion-safe:group-hover:opacity-100 motion-safe:group-focus:scale-[1.02] motion-safe:group-focus:opacity-100 motion-reduce:transition-none" aria-hidden="true">
                            </div>
                            <div class="flex flex-1 flex-col justify-center border-t-4 border-amber-400 bg-brand-800 px-6 py-5 text-center text-white">
                                <h3 class="text-xl font-black">{{ $mentor['name'] }}</h3>
                                <p class="mt-1 text-sm font-bold text-brand-100">{{ $mentor['role'] }}</p>
                                <p class="mt-3 text-sm italic leading-6 text-brand-100">“{{ $mentor['quote'] }}”</p>
                            </div>
                        </article>
                    @endforeach
                </div>
        </x-ui.page-container>
    </section>

    <section class="py-4 sm:py-8">
        <x-ui.page-container>
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-800 to-brand-950 p-6 text-white shadow-2xl sm:p-10 lg:p-12">
                <div class="absolute -right-16 -top-20 size-64 rounded-full bg-brand-400/20 blur-2xl" aria-hidden="true"></div>
                <div class="relative grid items-center gap-8 lg:grid-cols-[1fr_18rem]">
                    <div><p class="text-sm font-bold uppercase tracking-[0.16em] text-brand-300">Bangun ritme</p><h2 class="mt-3 max-w-3xl text-3xl font-bold tracking-tight sm:text-4xl">Mulai dari satu materi, lanjutkan dengan langkah yang terukur.</h2><p class="mt-4 max-w-2xl text-sm leading-7 text-brand-100 sm:text-base">Portal member menjaga fokusmu tetap terlihat tanpa menutup katalog pembelajaran yang dapat kamu eksplorasi.</p></div>
                    <div class="relative hidden self-end lg:block"><img src="{{ asset('images/homepage/cta-professionals.webp') }}" width="1024" height="1024" loading="lazy" alt="Profesional yang siap berinvestasi pada pengembangan karier" class="-mb-12 h-64 w-full object-contain object-bottom"></div>
                </div>
                <x-ui.button href="{{ url('/register') }}" variant="inverse" class="relative mt-6">Buat akun gratis</x-ui.button>
            </div>
        </x-ui.page-container>
    </section>

    <section id="faq" class="scroll-mt-24 py-14 sm:py-20 lg:py-24">
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center">
                <x-ui.status-badge tone="info">FAQ</x-ui.status-badge>
                <h2 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pertanyaan sebelum mulai belajar</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">Jawaban ringkas tentang akses, progres, dan pengalaman belajar.</p>
            </div>

            <div class="mt-10 grid items-start gap-8 lg:grid-cols-[0.72fr_1.28fr]">
                <div class="relative hidden min-h-[30rem] overflow-hidden rounded-3xl bg-gradient-to-br from-brand-100 to-amber-50 lg:block"><img src="{{ asset('images/homepage/hero-student.webp') }}" width="500" height="500" loading="lazy" alt="Peserta membuka portal belajar lewat tablet" class="absolute inset-x-0 bottom-0 mx-auto h-[92%] w-full object-contain object-bottom"></div>
                <div class="space-y-3">@foreach (config('site.homepage.faqs') as $index => $faq)
                    <details class="ui-card group p-0" ontoggle="this.querySelector('summary').setAttribute('aria-expanded', this.open ? 'true' : 'false')" @if ($index === 0) open @endif>
                        <summary aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.parentElement.open = !this.parentElement.open; }" class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-bold text-slate-900 sm:px-6">
                            <span>{{ $faq['question'] }}</span>
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-800 transition-transform group-open:rotate-90 motion-reduce:transition-none"><i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i></span>
                        </summary>
                        <div class="border-t border-slate-200 px-5 py-5 text-sm leading-7 text-slate-600 sm:px-6">{{ $faq['answer'] }}</div>
                    </details>
                @endforeach</div>
            </div>
        </x-ui.page-container>
    </section>

    <section class="border-t border-brand-100 bg-brand-50 py-14 sm:py-20">
        <x-ui.page-container>
            <div class="overflow-hidden rounded-[2rem] bg-white shadow-xl ring-1 ring-brand-100">
                <div class="grid items-center gap-8 px-6 pt-8 sm:px-10 lg:grid-cols-[1fr_22rem] lg:px-14 lg:pt-0">
                    <div class="py-4 text-center lg:py-12 lg:text-left"><x-ui.status-badge tone="success">Mulai dari akun Free</x-ui.status-badge><h2 class="mt-5 max-w-3xl text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Siap menyusun langkah belajar pertamamu?</h2><p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Kenali katalog tiap tahap, coba resource gratis, lalu pilih akses berdasarkan kebutuhanmu.</p><div class="mt-7 flex flex-col gap-3 sm:flex-row lg:justify-start"><x-ui.button href="{{ url('/register') }}">Daftar sekarang</x-ui.button><x-ui.button href="{{ url('/login') }}" variant="secondary">Saya sudah punya akun</x-ui.button></div></div>
                    <img src="{{ asset('images/homepage/cta-student.webp') }}" width="640" height="640" loading="lazy" alt="Peserta siap memulai perjalanan belajar" class="mx-auto -mb-1 h-72 w-full object-contain object-bottom lg:h-96">
                </div>
            </div>
        </x-ui.page-container>
    </section>
@endsection
