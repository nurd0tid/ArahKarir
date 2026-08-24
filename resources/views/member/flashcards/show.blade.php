@extends('layouts.member')

@section('title', $deck->title)

@section('content')
    <x-ui.page-header eyebrow="{{ $deck->category->name }}" title="{{ $deck->title }}" description="Hanya kartu yang telah dilepas oleh policy server berada di DOM halaman ini.">
        <x-slot:actions><x-ui.button href="{{ route('member.flashcards.index') }}" variant="secondary">Semua deck</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (empty($cards))
        <x-ui.empty-state title="Belum ada kartu tersedia" description="Konten yang belum diizinkan tidak diganti dengan placeholder palsu." />
    @else
        <div x-data="{ current: 0, flipped: false, total: {{ count($cards) }} }" class="mx-auto max-w-3xl" data-flashcard-player>
            <div class="mb-3 flex items-center justify-between gap-3 text-sm"><p class="font-semibold text-slate-600"><span x-text="current + 1">1</span> / {{ count($cards) }}</p><x-ui.status-badge :tone="$fullAccess ? 'success' : 'info'">{{ $fullAccess ? 'Akses penuh' : 'Preview terbatas' }}</x-ui.status-badge></div>
            @foreach ($cards as $index => $card)
                <article x-show="current === {{ $index }}" x-cloak class="min-h-72 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_24px_70px_-36px_rgb(15_23_42/0.6)] sm:p-10" data-card="{{ $card->publicId }}">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-brand-700" x-text="flipped ? 'Jawaban' : 'Pertanyaan'">Pertanyaan</p>
                    <div x-show="!flipped" class="article-copy mt-5 text-xl font-bold text-slate-950">{!! $card->frontHtml !!}</div>
                    <div x-show="flipped" x-cloak class="article-copy mt-5">{!! $card->backHtml !!}</div>
                    <button type="button" class="mt-8 min-h-11 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-800" @click="flipped = !flipped" x-text="flipped ? 'Lihat pertanyaan' : 'Balik kartu'">Balik kartu</button>
                </article>
            @endforeach
            <div class="mt-4 grid grid-cols-2 gap-3">
                <button type="button" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 disabled:opacity-40" :disabled="current === 0" @click="current--; flipped = false">Sebelumnya</button>
                <button type="button" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 disabled:opacity-40" :disabled="current === total - 1" @click="current++; flipped = false">Berikutnya</button>
            </div>
            @unless ($fullAccess)
                <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-5"><p class="font-bold text-amber-950">Preview berakhir di sini</p><p class="mt-1 text-sm leading-6 text-amber-900">Kartu lain belum pernah dimuat ke browser. Aktifkan paket untuk akses penuh.</p><x-ui.button href="{{ route('member.packages.index') }}" class="mt-4">Lihat paket</x-ui.button></div>
            @endunless
        </div>
    @endif
@endsection
