@props(['label' => 'Memuat konten'])

<div {{ $attributes->class(['space-y-4']) }} role="status" aria-label="{{ $label }}">
    <div class="ui-skeleton h-5 w-2/5 rounded-lg"></div>
    <div class="ui-skeleton h-28 w-full rounded-2xl"></div>
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="ui-skeleton h-16 rounded-xl"></div>
        <div class="ui-skeleton h-16 rounded-xl"></div>
        <div class="ui-skeleton h-16 rounded-xl"></div>
    </div>
    <span class="sr-only">{{ $label }}</span>
</div>
