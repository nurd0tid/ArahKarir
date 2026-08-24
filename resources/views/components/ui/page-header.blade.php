@props(['eyebrow' => null, 'title', 'description' => null, 'heading' => 'h1'])

<header {{ $attributes->class(['mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-brand-700">{{ $eyebrow }}</p>
        @endif
        @if ($heading === 'h2')
            <h2 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $title }}</h2>
        @else
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">{{ $title }}</h1>
        @endif
        @if ($description)
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600 sm:text-base">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</header>
