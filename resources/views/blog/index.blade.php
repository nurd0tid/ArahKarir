@extends('layouts.public')

@php
    $currentPage = $posts->currentPage();
    $searching = filled($filters['q'] ?? null);
    $canonicalParams = array_filter([
        'category' => $filters['category'] ?? null,
        'page' => $currentPage > 1 ? $currentPage : null,
    ]);
    $canonical = url('/blog').($canonicalParams === [] ? '' : '?'.http_build_query($canonicalParams));
    $pageSuffix = $currentPage > 1 ? " — Halaman {$currentPage}" : '';
@endphp

@section('title', 'Blog Karier & Strategi Belajar'.$pageSuffix.' | ArahKarier')
@section('meta_description', 'Artikel tentang strategi belajar, persiapan karier, evaluasi performa, dan penggunaan fitur ArahKarier.')
@section('canonical', $canonical)
@section('robots', $searching ? 'noindex,follow' : 'index,follow')
@section('og_title', 'Blog Karier & Strategi Belajar'.$pageSuffix)

@section('content')
    <x-public-page-hero eyebrow="Blog" title="Wawasan untuk belajar dan melangkah" description="Baca artikel terpilih tentang strategi belajar, refleksi performa, dan persiapan karier tanpa klaim hasil instan." image="images/homepage/hero-student.webp" image-alt="Peserta membaca wawasan belajar ArahKarier" />

    <section class="py-12 sm:py-16 lg:py-20">
        <x-ui.page-container>
            <form action="{{ route('blog.index') }}" method="GET" class="ui-card mb-8 grid gap-4 p-4 sm:grid-cols-[1fr_15rem_auto] sm:items-end sm:p-5" role="search">
                <label class="block"><span class="text-sm font-bold text-slate-800">Cari artikel</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3 text-base" placeholder="Topik atau judul"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Kategori</span><select name="category" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
                <div class="flex gap-2"><x-ui.button type="submit">Terapkan</x-ui.button>@if ($searching || filled($filters['category'] ?? null))<x-ui.button href="{{ route('blog.index') }}" variant="secondary">Reset</x-ui.button>@endif</div>
            </form>

            <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div>
                    @if ($posts->isEmpty())
                        <x-ui.empty-state title="Artikel tidak ditemukan" description="Coba kata kunci lain atau hapus filter kategori."><x-slot:action><x-ui.button href="{{ route('blog.index') }}" variant="secondary">Hapus filter</x-ui.button></x-slot:action></x-ui.empty-state>
                    @else
                        <div class="grid gap-5 md:grid-cols-2">
                            @foreach ($posts as $post)
                                <article class="ui-card group flex h-full flex-col overflow-hidden p-0">
                                    <div class="aspect-[16/9] overflow-hidden bg-brand-50"><img src="{{ $post->og_image_url ?: asset('images/homepage/feature-material.webp') }}" width="640" height="360" loading="lazy" alt="Ilustrasi artikel {{ $post->title }}" class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105 motion-reduce:transition-none"></div>
                                    <div class="flex flex-1 flex-col p-5 sm:p-6">
                                        <div class="flex flex-wrap items-center gap-2 text-xs"><x-ui.status-badge tone="info">{{ $post->category->name }}</x-ui.status-badge><span class="text-slate-500">{{ $post->published_at?->translatedFormat('d M Y') }} · {{ $post->read_time_minutes }} menit</span></div>
                                        <h2 class="mt-4 text-xl font-bold leading-snug text-slate-950"><a href="{{ route('blog.show', $post->slug) }}" class="hover:text-brand-800">{{ $post->title }}</a></h2>
                                        <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ $post->excerpt }}</p>
                                        <a href="{{ route('blog.show', $post->slug) }}" class="mt-5 inline-flex min-h-11 items-center gap-2 font-bold text-brand-800">Baca artikel <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i></a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="mt-10">{{ $posts->onEachSide(1)->links() }}</div>
                    @endif
                </div>

                <aside class="space-y-6" aria-label="Navigasi blog">
                    <x-ui.card><h2 class="font-bold text-slate-950">Kategori</h2><ul class="mt-4 space-y-2 text-sm">@foreach ($categories as $category)<li><a href="{{ route('blog.index', ['category' => $category->slug]) }}" class="flex min-h-11 items-center justify-between rounded-xl px-3 hover:bg-brand-50"><span>{{ $category->name }}</span><span class="text-slate-500">{{ $category->public_posts_count }}</span></a></li>@endforeach</ul></x-ui.card>
                    <x-ui.card><h2 class="font-bold text-slate-950">Artikel terbaru</h2><ol class="mt-4 divide-y divide-slate-200">@foreach ($latest as $recent)<li class="py-3 first:pt-0"><a href="{{ route('blog.show', $recent->slug) }}" class="text-sm font-semibold leading-6 text-slate-800 hover:text-brand-800">{{ $recent->title }}</a></li>@endforeach</ol></x-ui.card>
                </aside>
            </div>
        </x-ui.page-container>
    </section>
@endsection
