@props(['href' => '#', 'icon' => 'home', 'active' => false, 'tone' => 'default'])

@php
    $inactiveClass = $tone === 'inverse'
        ? 'text-slate-200 hover:bg-white/10 hover:text-white'
        : 'text-slate-700 hover:bg-brand-50 hover:text-brand-800';
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition motion-reduce:transition-none',
        'bg-brand-700 text-white shadow-sm' => $active,
        $inactiveClass => ! $active,
    ]) }}
    @if ($active) aria-current="page" @endif
>
    <i data-lucide="{{ $icon }}" class="size-5 shrink-0" aria-hidden="true"></i>
    <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
    @isset($trailing)
        <span class="shrink-0">{{ $trailing }}</span>
    @endisset
</a>
