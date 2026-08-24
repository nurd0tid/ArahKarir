@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header eyebrow="System" :title="$title" description="Diagnostik aman tanpa menampilkan hostname, credential, secret, atau isi queue." />
    <div class="mb-6 rounded-2xl border p-4 {{ $readiness['ready'] ? 'border-emerald-200 bg-emerald-50 text-emerald-950' : 'border-red-200 bg-red-50 text-red-950' }}" role="status">
        <p class="font-black">{{ $readiness['ready'] ? 'Aplikasi siap menerima trafik' : 'Ada dependency yang belum siap' }}</p>
        <p class="mt-1 text-sm">Diperiksa {{ $readiness['checked_at'] }}</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($readiness['checks'] as $name => $check)
            <x-ui.card><div class="flex items-center justify-between gap-3"><p class="font-bold text-slate-950">{{ str($name)->replace('_', ' ')->title() }}</p><x-ui.status-badge :tone="$check ? 'success' : 'danger'">{{ $check ? 'Ready' : 'Not ready' }}</x-ui.status-badge></div><p class="mt-3 text-sm leading-6 text-slate-600">{{ $check ? 'Dependency merespons pemeriksaan aman.' : 'Dependency belum merespons pemeriksaan.' }}</p></x-ui.card>
        @endforeach
    </div>
@endsection
