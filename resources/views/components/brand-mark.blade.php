@props(['tone' => 'default'])

@php
    $wordmarkClass = $tone === 'inverse' ? 'text-white' : 'text-slate-950';
    $accentClass = $tone === 'inverse' ? 'text-brand-300' : 'text-brand-700';
@endphp

<a {{ $attributes->class(['inline-flex items-center gap-2.5 rounded-lg font-semibold', $wordmarkClass]) }}>
    <span class="grid size-10 place-items-center rounded-xl bg-brand-700 text-white shadow-sm" aria-hidden="true">
        <svg viewBox="0 0 40 40" class="size-7" fill="none">
            <path d="M9 27.5 19.8 8l11.1 19.5" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M13.2 22.2h13.6" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
            <path d="m27.5 9.5 3.7 1.1-1.1 3.7" stroke="#fbbf24" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </span>
    <span class="text-lg tracking-tight">Arah<span class="{{ $accentClass }}">Karier</span></span>
</a>
