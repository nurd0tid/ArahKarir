@props(['label' => 'Daftar data'])

<div {{ $attributes }}>
    <div class="hidden overflow-x-auto md:block" role="region" aria-label="{{ $label }}" tabindex="0">
        {{ $desktop }}
    </div>
    <div class="grid gap-3 p-4 md:hidden" aria-label="{{ $label }}">
        {{ $mobile }}
    </div>
</div>
