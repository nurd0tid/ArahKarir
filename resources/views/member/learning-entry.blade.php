@extends('layouts.member')

@section('title', 'Katalog Belajar')

@section('content')
    <x-ui.page-header eyebrow="Katalog" title="Pilih tahap belajar" description="Tahap 1, 2, dan 3 tetap dapat ditemukan oleh semua Member. Isi premium baru diminta setelah server menyetujui profil dan entitlement." />

    @if (($stageProgression ?? null)?->graduated ?? false)
        <div class="mb-6 rounded-3xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-brand-50 p-6 sm:flex sm:items-center sm:justify-between sm:gap-6" data-graduation-banner><div><x-ui.status-badge tone="success">Program selesai</x-ui.status-badge><h2 class="mt-3 text-2xl font-black text-slate-950">Selamat, seluruh tahap telah kamu tuntaskan.</h2><p class="mt-2 text-sm leading-6 text-slate-600">Status kelulusan tersimpan di akun. Kamu tetap dapat membuka riwayat tahap sesuai entitlement yang aktif.</p></div><i data-lucide="graduation-cap" class="mt-5 size-14 text-emerald-700 sm:mt-0" aria-hidden="true"></i></div>
    @elseif ($stageProgression ?? null)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600" data-stage-progress-summary><span class="font-black text-slate-950">Perjalananmu</span><span>{{ $stageProgression->completedCount }} dari {{ $stageProgression->stageCount }} tahap selesai</span><span class="h-2 min-w-36 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-brand-700" style="width: {{ $stageProgression->stageCount > 0 ? round($stageProgression->completedCount / $stageProgression->stageCount * 100) : 0 }}%"></span></span></div>
    @endif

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
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2"><h2 class="text-xl font-bold text-slate-950">{{ $stage->name }}</h2><x-ui.status-badge :tone="$stage->progressTone">{{ $stage->progressLabel }}</x-ui.status-badge></div>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $stage->intro }}</p>
                    @if ($stage->bestScore !== null)<p class="mt-3 text-sm font-bold text-brand-800">Nilai terbaik {{ number_format($stage->bestScore, 1, ',', '.') }}</p>@endif
                    <p class="mt-4 text-xs font-bold uppercase tracking-[0.14em] text-slate-500">{{ $stage->moduleCount }} modul terlihat</p>
                    <x-ui.button href="{{ $stage->url }}" :variant="$stage->progressStatus === 'current' ? 'primary' : 'secondary'" class="mt-5 w-full">{{ $stage->progressStatus === 'current' ? 'Lanjutkan '.$stage->name : 'Lihat '.$stage->name }}</x-ui.button>
                </article>
            @endforeach
        </div>
    @endif
@endsection
