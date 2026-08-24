@extends('layouts.member')
@section('title', 'Tryout & Booster')
@section('content')
<x-ui.page-header eyebrow="Latihan terstruktur" title="Tryout & Booster" description="Semua paket tetap terlihat. Akses soal dan petunjuk hanya dibuka setelah otorisasi server." />

@if($loadingPreview ?? false)
    <div class="space-y-4" aria-busy="true">@foreach(range(1, 3) as $index)<x-ui.card><x-ui.skeleton label="Memuat tryout {{ $index }}" /></x-ui.card>@endforeach</div>
@elseif($errorPreview ?? false)
    <x-ui.error-state title="Katalog tryout belum dapat dimuat" description="Coba lagi. Detail soal atau entitlement tidak ditampilkan pada kondisi error."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
@elseif(empty($exams))
    <x-ui.empty-state title="Belum ada tryout" description="Tryout yang sudah dipublikasikan untuk season aktif akan tampil di sini." />
@else
    <div class="space-y-4" data-exam-catalog>
        @foreach($exams as $exam)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" data-exam-card="{{ $exam->publicId }}" data-access-state="{{ $exam->accessState }}">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-center">
                    <div class="flex min-w-0 flex-1 items-start gap-4">
                        <x-ui.icon-tile :icon="$exam->kind === 'booster' ? 'sparkles' : 'clipboard-check'" />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><p class="text-xs font-bold uppercase tracking-[0.14em] text-brand-700">{{ $exam->stageName }} · {{ $exam->kind === 'booster' ? 'Booster' : 'Tryout' }}</p><x-ui.status-badge :tone="$exam->accessState === 'locked_subscription' ? 'neutral' : 'success'">{{ $exam->accessLabel }}</x-ui.status-badge></div>
                            <h2 class="mt-1 text-lg font-bold text-slate-950 sm:text-xl">{{ $exam->title }}</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ $exam->summary }}</p>
                            <ul class="mt-3 flex flex-wrap gap-2" aria-label="Kategori subtest">@foreach($exam->categories as $category)<li class="rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800">{{ $category }}</li>@endforeach</ul>
                        </div>
                    </div>
                    <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4 lg:w-[34rem]">
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Subtest</dt><dd class="mt-1 font-bold text-slate-950">{{ $exam->subtestCount }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Durasi</dt><dd class="mt-1 font-bold text-slate-950">{{ $exam->durationMinutes }} menit</dd></div>
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Attempt</dt><dd class="mt-1 font-bold text-slate-950">{{ $exam->maxAttempts ?? 'Tak terbatas' }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Ranking</dt><dd class="mt-1 text-xs font-semibold leading-5 text-slate-800">{{ $exam->rankingLabel }}</dd></div>
                    </dl>
                    <x-ui.button href="{{ $exam->ctaUrl }}" :variant="$exam->accessState === 'locked_subscription' ? 'secondary' : 'primary'" class="w-full shrink-0 lg:w-auto">@if($exam->accessState === 'locked_subscription')<i data-lucide="lock-keyhole" class="size-4" aria-hidden="true"></i>@endif{{ $exam->ctaLabel }}</x-ui.button>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
