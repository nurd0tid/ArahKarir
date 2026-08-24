@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
])

@php
    $classes = match ($variant) {
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:border-brand-300 hover:bg-brand-50',
        'inverse' => 'bg-white text-brand-800 shadow-sm hover:bg-brand-50',
        'ghost' => 'text-slate-700 hover:bg-slate-100',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
        default => 'bg-brand-700 text-white shadow-sm hover:bg-brand-800',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition motion-reduce:transition-none', $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition motion-reduce:transition-none disabled:cursor-not-allowed disabled:opacity-60', $classes]) }}>
        {{ $slot }}
    </button>
@endif
