@props(['icon' => 'sparkles'])

<span {{ $attributes->class(['group grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-brand-800']) }} aria-hidden="true">
    <i data-lucide="{{ $icon }}" class="size-6 transition-transform duration-200 motion-safe:group-hover:-translate-y-0.5 motion-safe:group-hover:scale-105 motion-reduce:transition-none"></i>
</span>
