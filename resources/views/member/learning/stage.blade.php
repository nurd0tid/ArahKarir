@extends('layouts.member')

@section('title', $stage->name)

@section('content')
    <x-ui.page-header eyebrow="{{ $activeMemberSeason?->name ?? 'Season aktif' }}" title="{{ $stage->name }}" description="{{ $stage->intro ?: 'Pilih modul belajar. Server memutuskan akses sebelum konten atau link terlindungi dikirim.' }}">
        <x-slot:actions><x-ui.button href="{{ route('member.learning.index') }}" variant="secondary">Semua tahap</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="grid items-start gap-6 min-[1366px]:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="space-y-4" data-module-list>
            @if ($loadingPreview ?? false)
                <x-ui.card aria-busy="true"><x-ui.skeleton label="Memuat modul {{ $stage->name }}" /></x-ui.card>
            @elseif ($errorPreview ?? false)
                <x-ui.error-state title="Modul belum dapat dimuat" description="Coba lagi. Payload terlindungi tidak disertakan pada respons error."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
            @elseif (empty($resources))
                <x-ui.empty-state title="Belum ada modul dipublikasikan" description="Struktur tahap tetap terlihat tanpa menampilkan konten contoh palsu." />
            @else
                @foreach ($resources as $resource)
                    <article class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-resource-card="{{ $resource->type }}" data-access-state="{{ $resource->accessState }}">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                            <x-ui.icon-tile :icon="$resource->icon" class="shrink-0" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2"><h2 class="text-lg font-bold text-slate-950">{{ $resource->title }}</h2><x-ui.status-badge :tone="$resource->statusTone">{{ $resource->statusLabel }}</x-ui.status-badge></div>
                                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $resource->summary }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">@foreach ($resource->badges as $badge)<x-ui.status-badge>{{ $badge }}</x-ui.status-badge>@endforeach @if ($resource->xpLabel)<x-ui.status-badge tone="warning">{{ $resource->xpLabel }}</x-ui.status-badge>@endif</div>
                                @if ($resource->scheduleLabel)<p class="mt-3 rounded-xl bg-sky-50 px-3 py-2 text-sm font-semibold text-sky-900">{{ $resource->scheduleLabel }}</p>@endif
                            </div>
                            <div class="flex shrink-0 flex-col gap-2 sm:w-40 sm:items-end">@if ($resource->countLabel)<p class="text-left text-xs font-semibold text-slate-500 sm:text-right">{{ $resource->countLabel }}</p>@endif @if ($resource->ctaUrl)<x-ui.button href="{{ $resource->ctaUrl }}" class="w-full">{{ $resource->ctaLabel }}</x-ui.button>@else<button type="button" class="min-h-11 w-full rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-500" disabled>{{ $resource->ctaLabel }}</button>@endif</div>
                        </div>
                    </article>
                @endforeach
            @endif
        </div>

        <aside class="space-y-4" aria-label="Ringkasan belajar" data-learning-rail>
            <x-ui.card><div class="flex items-center justify-between gap-3"><div><h2 class="font-bold text-slate-950">Performa</h2><p class="mt-1 text-xs text-slate-500">Ringkasan milikmu</p></div><x-ui.icon-tile icon="bar-chart-3" /></div><div class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm leading-6 text-slate-600">Belum ada aktivitas yang cukup untuk ringkasan {{ $stage->name }}.</div></x-ui.card>
            <x-ui.card class="text-center"><img src="{{ $avatarUrl }}" alt="Avatar {{ $user->name }}" class="mx-auto size-24 rounded-3xl object-cover"><p class="mt-3 font-bold text-slate-950">{{ $profile?->username ? '@'.$profile->username : $user->name }}</p><p class="mt-1 text-xs text-slate-500">Profil {{ $completion->percent }}%</p></x-ui.card>
            <x-ui.card><div class="flex items-center justify-between"><h2 class="font-bold text-slate-950">Flashcard</h2><x-ui.status-badge>Preview</x-ui.status-badge></div><p class="mt-2 text-sm leading-6 text-slate-600">Kategori dan kartu tersedia tanpa memuat kartu terkunci.</p><x-ui.button href="{{ route('member.flashcards.index') }}" variant="secondary" class="mt-4 w-full">Buka flashcard</x-ui.button></x-ui.card>
        </aside>
    </div>
@endsection
