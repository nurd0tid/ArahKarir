@extends('layouts.member')
@section('title', $recording->title)
@section('content')
<x-ui.page-header eyebrow="{{ $recording->stage->name }}" title="{{ $recording->title }}" description="{{ $recording->description }}"><x-slot:actions><x-ui.button href="{{ route('member.recordings.index') }}" variant="secondary">Semua rekaman</x-ui.button></x-slot:actions></x-ui.page-header>
<div class="mx-auto max-w-5xl" data-recording-player>
    <div class="aspect-video w-full overflow-hidden rounded-2xl bg-slate-950 shadow-xl">
        @if($embedUrl)<iframe class="size-full" src="{{ $embedUrl }}" title="Video {{ $recording->title }}" loading="lazy" allow="accelerometer; autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        @else<div class="grid size-full place-items-center p-6 text-center text-white"><div><i data-lucide="lock-keyhole" class="mx-auto size-8" aria-hidden="true"></i><p class="mt-3 font-bold">Video terlindungi</p><p class="mt-1 text-sm text-slate-300">URL sementara dibuat setelah pemeriksaan akses.</p><x-ui.button href="{{ route('member.recordings.access',$recording) }}" class="mt-4">Putar video</x-ui.button></div></div>@endif
    </div>
    @if($recording->progress_enabled)<div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5" data-progress-enabled><p class="font-bold text-slate-950">Progres menonton</p><p class="mt-1 text-sm text-slate-600">Posisi terakhir: {{ $progress?->last_position_seconds ?? 0 }} detik. Pembaruan dibatasi dan disimpan durable.</p></div>@endif
</div>
@endsection
