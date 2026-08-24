@props([
    'eyebrow',
    'title',
    'description',
    'image' => 'images/homepage/hero-student.webp',
    'imageAlt' => 'Peserta ArahKarier mempersiapkan langkah belajar',
])

<section class="relative overflow-hidden border-b border-brand-100 bg-gradient-to-br from-brand-50 via-white to-amber-50 py-12 sm:py-16 lg:py-20">
    <div class="pointer-events-none absolute -right-20 -top-28 size-80 rounded-full bg-brand-200/60 blur-3xl" aria-hidden="true"></div>
    <x-ui.page-container class="relative grid items-center gap-8 md:grid-cols-[minmax(0,1fr)_18rem] lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div>
            <x-ui.status-badge tone="success">{{ $eyebrow }}</x-ui.status-badge>
            <h1 class="mt-5 max-w-4xl text-4xl font-bold tracking-tight text-slate-950 sm:text-5xl">{{ $title }}</h1>
            <p class="mt-4 max-w-3xl text-base leading-7 text-slate-600 sm:text-lg">{{ $description }}</p>
        </div>
        <div class="relative mx-auto min-h-56 w-full max-w-sm self-end overflow-hidden md:min-h-64" aria-label="{{ $imageAlt }}" data-public-page-hero-image>
            <div class="absolute inset-x-6 bottom-0 h-[78%] rounded-t-[7rem] bg-brand-800/95"></div>
            <img src="{{ asset($image) }}" width="640" height="640" alt="{{ $imageAlt }}" class="absolute inset-0 size-full object-contain object-bottom" fetchpriority="high">
        </div>
    </x-ui.page-container>
</section>
