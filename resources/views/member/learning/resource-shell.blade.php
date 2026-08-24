@extends('layouts.member')

@section('title', $resource->title)

@section('content')
    <x-ui.page-header eyebrow="{{ $stage->name }} · {{ $resource->typeValue()->label() }}" title="{{ $resource->title }}" description="{{ $resource->summary }}" />
    <x-ui.card><x-ui.status-badge tone="success">Akses server terverifikasi</x-ui.status-badge><h2 class="mt-4 text-xl font-bold text-slate-950">Shell modul siap</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Detail pelaksanaan modul ini disediakan oleh task domain terkait. Halaman ini tidak memuat answer key, private media ID, atau raw meeting URL.</p><x-ui.button href="{{ route('member.learning.stages.show', $stage) }}" variant="secondary" class="mt-6">Kembali ke {{ $stage->name }}</x-ui.button></x-ui.card>
@endsection
