@props(['title' => 'Belum ada data', 'description' => 'Data akan tampil di sini ketika sudah tersedia.'])

<div {{ $attributes->class(['flex min-h-52 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center']) }}>
    <x-ui.icon-tile icon="file-text" class="mb-4" />
    <h2 class="font-semibold text-slate-900">{{ $title }}</h2>
    <p class="mt-1 max-w-md text-sm leading-6 text-slate-600">{{ $description }}</p>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
