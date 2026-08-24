@extends('layouts.member')

@section('title', 'Katalog Belajar')

@section('content')
    <x-ui.page-header eyebrow="Katalog" title="Pilih tahap belajar" description="Tahap 1, 2, dan 3 tetap dapat ditemukan oleh semua Member. Isi premium baru diminta setelah server menyetujui profil dan entitlement." />

    @if ($loadingPreview ?? false)
        <div class="grid gap-5 md:grid-cols-3" aria-busy="true">@foreach (range(1, 3) as $item)<x-ui.card><x-ui.skeleton label="Memuat Tahap {{ $item }}" /></x-ui.card>@endforeach</div>
    @elseif ($errorPreview ?? false)
        <x-ui.error-state title="Katalog belum dapat dimuat" description="Tidak ada isi terlindungi yang ditampilkan saat permintaan gagal."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
    @elseif (empty($stages))
        <x-ui.empty-state title="Belum ada tahap pada season ini" description="Pilih season lain atau kembali lagi setelah katalog dipublikasikan." />
    @else
        @if ($season)
            <div class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-600"><x-ui.status-badge tone="success">Season aktif</x-ui.status-badge><span>{{ $season->name }}</span></div>
        @endif
        <div class="grid gap-5 md:grid-cols-3" data-stage-grid>
            @foreach ($stages as $stage)
                <article id="{{ str($stage->code)->lower()->replace('_', '-') }}" class="group flex flex-col rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_18px_50px_-30px_rgb(15_23_42/0.45)] sm:p-6" data-stage-card="{{ $stage->code }}">
                    <x-ui.icon-tile icon="{{ match ($stage->code) { 'STAGE_1' => 'sparkles', 'STAGE_2' => 'bar-chart-3', default => 'shield-check' } }}" />
                    <h2 class="mt-5 text-xl font-bold text-slate-950">{{ $stage->name }}</h2>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $stage->intro }}</p>
                    <p class="mt-4 text-xs font-bold uppercase tracking-[0.14em] text-slate-500">{{ $stage->moduleCount }} modul terlihat</p>
                    <x-ui.button href="{{ $stage->url }}" variant="secondary" class="mt-5 w-full">Lihat {{ $stage->name }}</x-ui.button>
                </article>
            @endforeach
        </div>
    @endif
@endsection
