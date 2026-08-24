@extends('layouts.auth')

@section('title', 'Konfirmasi Perangkat')

@section('content')
    <dialog open data-device-dialog class="fixed inset-0 z-50 m-auto h-[calc(100dvh-1.5rem)] max-h-[calc(100dvh-1.5rem)] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-3xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-950/60 sm:h-fit sm:w-[calc(100%-3rem)]" aria-labelledby="device-dialog-title" aria-describedby="device-dialog-description">
        <section class="flex min-h-full flex-col p-5 sm:block sm:min-h-0 sm:p-8">
            <div class="grid size-14 place-items-center rounded-2xl bg-amber-100 text-amber-800" aria-hidden="true"><i data-lucide="shield-check" class="size-7"></i></div>
            <p class="mt-6 text-sm font-bold uppercase tracking-[0.14em] text-amber-700">Perangkat aktif terdeteksi</p>
            <h1 id="device-dialog-title" class="mt-2 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Akun sedang digunakan</h1>
            <p id="device-dialog-description" class="mt-3 text-sm leading-6 text-slate-600">Demi keamanan, satu akun hanya dapat aktif pada jumlah perangkat yang diizinkan. Kamu dapat membatalkan login atau mengakhiri sesi lama.</p>

            @if (is_array($activeDevice ?? null))
                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Sesi yang sedang aktif</p>
                    <p class="mt-2 font-bold text-slate-900">{{ $activeDevice['device_label'] ?? 'Perangkat lain' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Terakhir aktif {{ \Carbon\CarbonImmutable::parse($activeDevice['last_seen_at'] ?? now())->diffForHumans() }}</p>
                </div>
            @endif

            <div class="mt-auto grid gap-3 pt-7 sm:mt-0 sm:grid-cols-2">
                <form method="POST" action="{{ ($preview ?? false) ? route('ui.preview.auth.device-conflict.action') : route('login.device.cancel') }}">@csrf
                    <x-ui.button type="submit" variant="secondary" class="w-full" autofocus>Batalkan Login</x-ui.button>
                </form>
                <form method="POST" action="{{ ($preview ?? false) ? route('ui.preview.auth.device-conflict.action') : route('login.device.takeover') }}" data-loading-form>@csrf
                    <x-ui.button type="submit" class="w-full" data-loading-button><span data-idle-label>Gunakan Perangkat Ini</span><span class="hidden" data-loading-label>Mengamankan sesi…</span></x-ui.button>
                </form>
            </div>
            <p class="mt-5 text-xs leading-5 text-slate-500">Jika dilanjutkan, sesi lama akan dicabut dan harus login kembali. Password maupun detail jaringan tidak ditampilkan pada halaman ini.</p>
        </section>
    </dialog>
@endsection
