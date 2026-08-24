@extends('layouts.member')

@section('title', $class->title)

@section('content')
    <x-ui.page-header eyebrow="{{ $class->stageName }}" title="{{ $class->title }}" description="{{ $class->description }}"><x-slot:actions><x-ui.button href="{{ route('member.live-classes.index') }}" variant="secondary">Semua kelas</x-ui.button></x-slot:actions></x-ui.page-header>
    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]" data-live-class-detail>
        <x-ui.card><div class="flex flex-wrap items-center gap-2"><x-ui.status-badge :tone="$class->stateTone">{{ $class->stateLabel }}</x-ui.status-badge><x-ui.status-badge>{{ $class->accessState === 'locked_subscription' ? 'Paket diperlukan' : 'Akses terverifikasi server' }}</x-ui.status-badge></div><dl class="mt-6 grid gap-4 sm:grid-cols-2"><div><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Mulai</dt><dd class="mt-1 font-semibold text-slate-950">{{ $class->startsLabel }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Selesai</dt><dd class="mt-1 font-semibold text-slate-950">{{ $class->endsLabel }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Mentor</dt><dd class="mt-1 font-semibold text-slate-950">{{ $class->mentorName ?? 'Tim Mentor ArahKarier' }}</dd></div><div><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Platform</dt><dd class="mt-1 font-semibold text-slate-950">{{ $class->providerLabel }}</dd></div></dl></x-ui.card>
        <x-ui.card><h2 class="font-bold text-slate-950">Aksi kelas</h2><p class="mt-2 text-sm leading-6 text-slate-600">Server memeriksa season, profil, paket, status, dan join window setiap kali tombol digunakan.</p>@if ($class->ctaUrl)<x-ui.button href="{{ $class->ctaUrl }}" :variant="$class->accessState === 'locked_subscription' ? 'secondary' : 'primary'" class="mt-4 w-full">{{ $class->ctaLabel }}</x-ui.button>@else<button type="button" disabled class="mt-4 min-h-11 w-full rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-500">{{ $class->ctaLabel }}</button>@endif</x-ui.card>
    </div>
@endsection
