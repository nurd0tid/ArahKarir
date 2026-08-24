@extends('layouts.admin')

@section('title', $dashboard->title)

@section('content')
    <x-ui.page-header
        :eyebrow="$dashboard->eyebrow"
        :title="$dashboard->title"
        :description="$dashboard->description"
    />

    <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4" data-role-dashboard="{{ $dashboard->role->value }}">
        @foreach ($dashboard->widgets as $widget)
            <x-ui.card class="flex min-h-56 flex-col">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-600">{{ $widget['label'] }}</p>
                    <x-ui.status-badge :tone="$widget['tone']">{{ $widget['value'] }}</x-ui.status-badge>
                </div>
                <p class="mt-4 text-sm leading-6 text-slate-500">{{ $widget['description'] }}</p>
                @if ($widget['route'])
                    <a href="{{ route($widget['route']) }}" class="mt-auto inline-flex min-h-11 items-center gap-2 pt-5 text-sm font-black text-brand-800 hover:underline focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-100">
                        {{ $widget['action'] }}
                        <i data-lucide="arrow-up-right" class="size-4" aria-hidden="true"></i>
                    </a>
                @else
                    <p class="mt-auto pt-5 text-xs font-bold uppercase tracking-[.12em] text-slate-400">Tidak tersedia untuk role ini</p>
                @endif
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card class="mt-6">
        <div class="flex items-center gap-3">
            <x-ui.icon-tile icon="list-checks" />
            <div>
                <h2 class="font-bold text-slate-950">Fokus operasional</h2>
                <p class="mt-1 text-sm text-slate-500">Prioritas disesuaikan dengan tanggung jawab {{ $dashboard->role->label() }}.</p>
            </div>
        </div>
        <ul class="mt-5 grid gap-3 lg:grid-cols-3">
            @foreach ($dashboard->focusItems as $item)
                <li class="flex gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm font-medium leading-6 text-slate-700">
                    <i data-lucide="check" class="mt-0.5 size-5 shrink-0 text-brand-700" aria-hidden="true"></i>
                    <span>{{ $item }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>
@endsection
