@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header eyebrow="Identity & Access" :title="$title" description="Role adalah bundle permission; Policy/Gate di server tetap menjadi authority pada setiap route dan action." />

    <div class="grid gap-5 lg:grid-cols-2 2xl:grid-cols-3">
        @foreach ($roles as $role)
            <x-ui.card>
                <div class="flex items-start justify-between gap-3"><h2 class="text-lg font-black text-slate-950">{{ $role['role'] }}</h2><x-ui.status-badge tone="info">{{ $role['permission_count'] }} permission</x-ui.status-badge></div>
                <details class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <summary class="cursor-pointer font-bold text-slate-800">Lihat permission granular</summary>
                    <ul class="mt-4 max-h-64 space-y-2 overflow-y-auto text-xs text-slate-600 ui-hover-scrollbar" tabindex="0">
                        @foreach ($role['permissions'] as $permission)<li class="rounded-lg bg-white px-3 py-2 font-mono">{{ $permission }}</li>@endforeach
                    </ul>
                </details>
            </x-ui.card>
        @endforeach
    </div>
@endsection
