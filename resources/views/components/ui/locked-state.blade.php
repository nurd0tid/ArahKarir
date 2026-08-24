@props(['title' => 'Akses paket diperlukan', 'description' => 'Pilih paket belajar yang sesuai untuk membuka materi ini.'])

<div {{ $attributes->class(['flex min-h-52 flex-col items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center']) }}>
    <span class="mb-4 grid size-12 place-items-center rounded-2xl bg-amber-100 text-amber-800" aria-hidden="true">
        <i data-lucide="lock-keyhole" class="size-6"></i>
    </span>
    <h2 class="font-semibold text-amber-950">{{ $title }}</h2>
    <p class="mt-1 max-w-md text-sm leading-6 text-amber-800">{{ $description }}</p>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
