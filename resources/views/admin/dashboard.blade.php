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
            <x-ui.card>
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-600">{{ $widget['label'] }}</p>
                    <x-ui.status-badge :tone="$widget['tone']">{{ $widget['value'] }}</x-ui.status-badge>
                </div>
                <p class="mt-4 text-sm leading-6 text-slate-500">{{ $widget['description'] }}</p>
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
