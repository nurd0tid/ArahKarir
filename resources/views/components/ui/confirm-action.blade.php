@props([
    'title' => 'Konfirmasi tindakan',
    'description' => 'Pastikan Anda memahami dampak tindakan ini.',
    'confirmText' => 'Ya, lanjutkan',
    'tone' => 'default',
])

<x-ui.button
    {{ $attributes->merge([
        'data-confirm-action' => true,
        'data-confirm-title' => $title,
        'data-confirm-text' => $description,
        'data-confirm-button' => $confirmText,
        'data-confirm-tone' => $tone,
    ])->class(['cursor-pointer']) }}
    :variant="$tone === 'danger' ? 'danger' : 'primary'"
>
    {{ $slot }}
</x-ui.button>
