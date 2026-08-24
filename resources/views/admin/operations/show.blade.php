@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header :eyebrow="$eyebrow" :title="$title" :description="$description" />

    <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <x-ui.card>
            <div class="flex flex-col gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[.14em] text-brand-700">ID record</p><p class="mt-2 break-all font-mono text-sm font-bold text-slate-950">{{ $recordLabel }}</p></div><x-ui.status-badge tone="info">Read-only detail</x-ui.status-badge></div>
            <dl class="mt-2 divide-y divide-slate-100">
                @foreach($details as $detail)
                    <div class="grid gap-1 py-4 sm:grid-cols-[12rem_minmax(0,1fr)] sm:gap-5"><dt class="text-sm font-bold text-slate-600">{{ $detail['label'] }}</dt><dd class="break-words text-sm leading-6 text-slate-950">{{ $detail['value'] }}</dd></div>
                @endforeach
            </dl>
        </x-ui.card>
        <aside class="space-y-4"><x-ui.card><h2 class="font-black text-slate-950">Aksi berikutnya</h2><p class="mt-2 text-sm leading-6 text-slate-600">Kembali ke daftar untuk mencari record lain. Perubahan data hanya tersedia pada workflow yang memiliki permission khusus.</p><x-ui.button href="{{ $backUrl }}" variant="secondary" class="mt-5 w-full">Kembali ke daftar</x-ui.button><x-ui.button href="{{ route('admin.dashboard') }}" variant="ghost" class="mt-2 w-full">Dashboard</x-ui.button></x-ui.card></aside>
    </div>
@endsection

