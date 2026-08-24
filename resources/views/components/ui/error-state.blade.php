@props(['title' => 'Konten gagal dimuat', 'description' => 'Coba lagi. Jika kendala berlanjut, sertakan ID permintaan saat menghubungi dukungan.', 'requestId' => null])

<div {{ $attributes->class(['flex min-h-52 flex-col items-center justify-center rounded-2xl border border-red-200 bg-red-50 p-6 text-center']) }} role="alert">
    <span class="mb-4 grid size-12 place-items-center rounded-2xl bg-red-100 text-red-700" aria-hidden="true">
        <i data-lucide="alert-circle" class="size-6"></i>
    </span>
    <h2 class="font-semibold text-red-950">{{ $title }}</h2>
    <p class="mt-1 max-w-md text-sm leading-6 text-red-800">{{ $description }}</p>
    @if ($requestId)
        <p class="mt-3 rounded-lg bg-white/70 px-3 py-1.5 font-mono text-xs text-red-800">ID: {{ $requestId }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
