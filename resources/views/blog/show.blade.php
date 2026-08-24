@extends('layouts.public')

@section('title', ($post->meta_title ?: $post->title).' | ArahKarier')
@section('meta_description', $post->meta_description ?: $post->excerpt)
@section('canonical', $post->canonical_url ?: route('blog.show', $post->slug))
@section('robots', $post->robots)
@section('og_type', 'article')
@section('og_title', $post->og_title ?: $post->title)
@section('og_image', $post->og_image_url ?: asset('images/social-card.png'))
@section('og_image_width', (string) ($post->cover_width ?: 1200))
@section('og_image_height', (string) ($post->cover_height ?: 630))
@section('og_image_type', $post->og_image_url ? 'image/webp' : 'image/png')
@section('og_image_alt', 'Ilustrasi artikel '.$post->title)

@push('head')
    @php
        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->excerpt,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'mainEntityOfPage' => $post->canonical_url ?: route('blog.show', $post->slug),
            'publisher' => ['@type' => 'Organization', 'name' => config('site.brand'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/brand-mark.svg')]],
            'author' => ['@type' => 'Person', 'name' => $post->author?->name ?: config('site.brand')],
            'image' => [$post->og_image_url ?: asset('images/social-card.png')],
            'inLanguage' => 'id-ID',
        ];
    @endphp
    <meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ $post->updated_at?->toIso8601String() }}">
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <article>
        <header class="border-b border-brand-100 bg-gradient-to-br from-brand-50 via-white to-amber-50 py-12 sm:py-16 lg:py-20">
            <x-ui.page-container class="grid items-center gap-8 lg:grid-cols-[minmax(0,1fr)_26rem]">
                <div>
                <nav class="text-sm text-slate-600" aria-label="Breadcrumb"><ol class="flex flex-wrap items-center gap-2"><li><a href="{{ route('home') }}" class="hover:text-brand-800">Beranda</a></li><li aria-hidden="true">/</li><li><a href="{{ route('blog.index') }}" class="hover:text-brand-800">Blog</a></li><li aria-hidden="true">/</li><li class="text-slate-900">{{ $post->category->name }}</li></ol></nav>
                <x-ui.status-badge tone="info" class="mt-6">{{ $post->category->name }}</x-ui.status-badge>
                <h1 class="mt-5 max-w-5xl text-4xl font-bold tracking-tight text-slate-950 sm:text-5xl">{{ $post->title }}</h1>
                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600"><span>{{ $post->published_at?->translatedFormat('d F Y') }}</span><span>{{ $post->read_time_minutes }} menit baca</span>@if ($post->author)<span>Oleh {{ $post->author->name }}</span>@endif</div>
                </div>
                <div class="aspect-[4/3] overflow-hidden rounded-[2rem] border border-brand-100 bg-white shadow-xl"><img src="{{ $post->og_image_url ?: asset('images/homepage/feature-material.webp') }}" width="800" height="600" alt="Ilustrasi utama artikel {{ $post->title }}" class="size-full object-cover" fetchpriority="high"></div>
            </x-ui.page-container>
        </header>

        <x-ui.page-container class="py-12 sm:py-16 lg:py-20">
            <div class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_19rem]">
                <div>
                    <p class="border-l-4 border-brand-500 pl-5 text-lg leading-8 text-slate-700">{{ $post->excerpt }}</p>
                    <div class="article-copy mt-10">{!! $post->body !!}</div>
                </div>
                <aside class="space-y-6 lg:sticky lg:top-24" aria-label="Artikel terkait">
                    <x-ui.card><p class="font-bold text-slate-950">Bagikan dengan aman</p><p class="mt-2 text-sm leading-6 text-slate-600">Salin alamat halaman dari browser. Jangan membagikan data akun atau URL halaman terlindungi.</p></x-ui.card>
                    @if ($related->isNotEmpty())<x-ui.card><h2 class="font-bold text-slate-950">Artikel terkait</h2><ul class="mt-4 divide-y divide-slate-200">@foreach ($related as $item)<li class="py-3 first:pt-0"><a href="{{ route('blog.show', $item->slug) }}" class="text-sm font-semibold leading-6 text-slate-800 hover:text-brand-800">{{ $item->title }}</a></li>@endforeach</ul></x-ui.card>@endif
                </aside>
            </div>
        </x-ui.page-container>
    </article>

    <section class="border-t border-brand-100 bg-brand-50 py-12 sm:py-16"><x-ui.page-container class="text-center"><h2 class="text-3xl font-bold text-slate-950">Lanjutkan dari wawasan ke latihan</h2><p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-slate-600">Kenali katalog belajar yang tersedia dan pilih langkah sesuai kebutuhanmu.</p><x-ui.button href="{{ url('/register') }}" class="mt-6">Mulai belajar</x-ui.button></x-ui.page-container></section>
@endsection
