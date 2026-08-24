@extends('layouts.member')

@section('title', 'Dashboard Member')

@section('content')
    <x-ui.page-header
        eyebrow="Season aktif · 2026"
        title="Selamat datang, Nadia"
        description="Lanjutkan target belajar dari posisi terakhir dan pantau perkembanganmu."
    >
        <x-slot:actions><x-ui.button type="button" variant="secondary" onclick="AppUI.toast('info', 'Ringkasan diperbarui.')">Perbarui ringkasan</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 2xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <x-ui.card class="overflow-hidden border-brand-200 bg-gradient-to-br from-brand-800 to-brand-950 text-white">
                <div class="grid items-center gap-6 sm:grid-cols-[1fr_auto]">
                    <div>
                        <x-ui.status-badge tone="warning">Program aktif</x-ui.status-badge>
                        <h2 class="mt-4 text-2xl font-bold sm:text-3xl">Bangun ritme untuk Tahap 1</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-brand-100">Selesaikan latihan verbal berikutnya untuk menjaga target mingguanmu.</p>
                        <x-ui.button href="{{ route('ui.preview.member.learning') }}" variant="inverse" class="mt-6">Lanjutkan belajar</x-ui.button>
                    </div>
                    <div class="grid size-28 place-items-center rounded-full bg-white/10 sm:size-36" aria-hidden="true">
                        <i data-lucide="sparkles" class="size-14 text-amber-300"></i>
                    </div>
                </div>
            </x-ui.card>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ([['Tryout', '2 tersedia', 'bar-chart-3'], ['Materi', '12 dipelajari', 'book-open'], ['Live Class', 'Sabtu, 19.00', 'users']] as [$label, $meta, $icon])
                    <x-ui.card class="group flex items-start gap-4">
                        <x-ui.icon-tile :icon="$icon" />
                        <div><p class="font-bold text-slate-950">{{ $label }}</p><p class="mt-1 text-sm text-slate-500">{{ $meta }}</p></div>
                    </x-ui.card>
                @endforeach
            </div>

            <x-ui.card>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="font-bold text-slate-950">Kelas terdekat</p><p class="mt-1 text-sm text-slate-500">Kebanksentralan · Mentor internal</p></div>
                    <x-ui.status-badge tone="warning">Upcoming</x-ui.status-badge>
                </div>
                <div class="mt-5 grid gap-4 rounded-2xl bg-slate-50 p-4 sm:grid-cols-3">
                    <div><p class="text-xs text-slate-500">Tanggal</p><p class="mt-1 font-semibold">Sabtu, 29 Agustus</p></div>
                    <div><p class="text-xs text-slate-500">Waktu</p><p class="mt-1 font-semibold">19.00 WIB</p></div>
                    <div><p class="text-xs text-slate-500">Status</p><p class="mt-1 font-semibold">Belum dimulai</p></div>
                </div>
            </x-ui.card>
        </div>

        <aside class="space-y-6" aria-label="Ringkasan performa">
            <x-ui.card>
                <p class="font-bold text-slate-950">Performa belajar</p>
                <p class="mt-1 text-sm text-slate-500">Ringkasan 7 hari terakhir</p>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-brand-50 p-4"><strong class="text-2xl text-brand-800">72%</strong><p class="mt-1 text-xs text-slate-600">Target tercapai</p></div>
                    <div class="rounded-2xl bg-amber-50 p-4"><strong class="text-2xl text-amber-800">340</strong><p class="mt-1 text-xs text-slate-600">XP terkumpul</p></div>
                </div>
            </x-ui.card>
            <x-ui.locked-state class="min-h-0" title="Flashcard premium" description="Preview aman tersedia; isi lengkap memerlukan entitlement.">
                <x-slot:action><x-ui.button href="{{ route('ui.preview.member.packages') }}" variant="secondary">Lihat paket</x-ui.button></x-slot:action>
            </x-ui.locked-state>
        </aside>
    </div>
@endsection
